<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Currency;
use App\Models\ImportCountry;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVideo;
use App\Models\Shop;
use App\Models\Subcategory;
use App\Services\ImportFreightService;
use App\Services\ProductBookService;
use App\Services\ProductBroadcastService;
use App\Services\ProductVariantService;
use App\Services\ProductVideoUploadService;
use App\Support\ImportHub;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private const PHOTO_MESSAGES = [
        'images.required' => 'Ajoutez au moins une photo du produit.',
        'images.min' => 'Ajoutez au moins une photo du produit.',
    ];

    private array $writtenImages = [];

    public function __construct(private readonly ProductVariantService $variantService) {}

    /**
     * Display a listing of products
     */
    public function index(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:150']);
        $search = trim((string) $request->input('search', ''));
        $query = Product::with(['shop', 'category', 'subcategory', 'primaryImage', 'assoReference'])
            ->withCount('reviews');

        if ($request->filled('shop_id')) {
            $query->where('shop_id', $request->shop_id);
        }

        // Menu « Boutiques ASSO » : produits des seules boutiques ASSO.
        if ($request->boolean('asso')) {
            $query->whereIn('shop_id', Shop::where('user_id', \App\Support\AssoScope::ownerId())->select('id'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        } else {
            // Les livres se gèrent dans la section Bibliothèque.
            $query->notLibrary();
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('price_type')) {
            $query->where('price_type', $request->price_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Origine : produit importé, produit local ou pays d'un grossiste (module GROS).
        if ($request->filled('origin_country')) {
            $origin = Product::originAttributes($request->origin_country);
            $origin['origin_country']
                ? $query->where('origin_country', $origin['origin_country'])
                : $query->where(fn ($q) => $q->whereNull('origin_country')->orWhere('origin_country', ''))
                    ->where('is_local_made', $origin['is_local_made']);
        }

        // Référence ASSO : une référence précise, « any » (référencés) ou « none » (non
        // référencés). Les produits fournisseur (CJ) n'ont pas de référence : exclus des deux.
        if ($request->filled('asso_reference')) {
            match ($request->input('asso_reference')) {
                'none' => $query->whereNull('asso_product_reference_id')->notFromSupplier()
                    ->whereIn('shop_id', Shop::where('user_id', \App\Support\AssoScope::ownerId())->select('id')),
                'any' => $query->whereNotNull('asso_product_reference_id'),
                default => $query->where('asso_product_reference_id', (int) $request->input('asso_reference')),
            };
        }

        // Filter wholesale only
        // Rubriques « Produits en gros » (sale=wholesale) et « Produits au détail » (sale=retail).
        $sale = $request->query('sale');
        if ($request->boolean('wholesale_only') || $sale === 'wholesale') {
            $query->where('is_wholesale', true);
        } elseif ($sale === 'retail') {
            $query->where(fn ($q) => $q->where('is_wholesale', false)->orWhereNull('is_wholesale'));
        }

        app(\App\Services\AdminProductSearchService::class)->apply($query, $search);
        $query->latest()->orderByDesc('id');

        $products = $query->paginate(20)->withQueryString();
        $shops = Shop::when($request->boolean('asso'), fn ($q) => $q->where('user_id', \App\Support\AssoScope::ownerId()))
            ->orderBy('name')->get();
        $categories = Category::where('is_library', false)->orderBy('name')->get();

        $assoReference = $request->filled('asso_reference') && ! in_array($request->input('asso_reference'), ['none', 'any'], true)
            ? \App\Models\AssoProductReference::find((int) $request->input('asso_reference'))
            : null;

        return view('admin.products.index', compact('products', 'shops', 'categories', 'assoReference'));
    }

    /**
     * Show the form for creating a new product
     */
    public function create(Request $request)
    {
        // Mode Bibliothèque (?library=1) : seuls les rayons sont proposés.
        $libraryMode = $request->boolean('library');
        $this->guardLibrary($request, $libraryMode);
        $shops = Shop::where('status', 'active')->orderBy('name')->get();
        $categories = Category::where('is_library', $libraryMode)->orderBy('name')->get();
        $subcategories = Subcategory::with('category')->orderBy('name')->get();
        $importCountries = ImportCountry::activeOrdered()->get();
        $currencies = Currency::active()->orderBy('code')->get();

        $references = \App\Models\AssoProductReference::where('is_active', true)->orderBy('name')->get();
        return view('admin.products.create', compact('shops', 'categories', 'subcategories', 'importCountries', 'currencies', 'libraryMode', 'references'));
    }

    /**
     * Store a newly created product
     */
    public function store(Request $request)
    {
        $this->guardLibrary($request, ProductBookService::isLibraryCategory($request->integer('category_id') ?: null));

        $this->prepareWholesaleInput($request);

        $validated = $request->validate([
            'shop_id' => 'required|exists:shops,id',
            'asso_product_reference_id' => 'nullable|integer|exists:asso_product_references,id',
            'category_id' => 'bail|required|integer|exists:categories,id',
            'subcategory_id' => 'bail|nullable|integer|exists:subcategories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'characteristics' => 'nullable|string|max:10000',
            'commercial_information' => 'nullable|string|max:10000',
            // Versions dans les autres langues (facultatives).
            'translations' => 'sometimes|array',
            'translations.*.name' => 'nullable|string|max:255',
            'translations.*.description' => 'nullable|string|max:10000',
            'translations.*.characteristics' => 'nullable|string|max:10000',
            'translations.*.commercial_information' => 'nullable|string|max:10000',
            'currency' => 'nullable|string|size:3|exists:currencies,code',
            'price_type' => 'required|in:fixed,variable',
            'price' => 'required_if:price_type,fixed|nullable|numeric|min:0',
            'min_price' => 'required_if:price_type,variable|nullable|numeric|min:0',
            'max_price' => 'required_if:price_type,variable|nullable|numeric|min:0',
            'type' => 'required|in:service,article',
            // 'imported' / 'local' ou code d'un pays grossiste (cf. Product::originAttributes).
            'origin_country' => ['nullable', 'string', function ($attribute, $value, $fail) {
                if (! in_array($value, [Product::ORIGIN_IMPORTED, Product::ORIGIN_LOCAL], true)
                    && ! ImportCountry::where('code', strtoupper($value))->exists()) {
                    $fail('Origine du produit invalide.');
                }
            }],
            'weight' => [
                // P4 : le poids compte partout (livraison locale, interurbaine, import).
                // En gros, il se déduit du carton (prepareWholesaleInput).
                Rule::requiredIf(fn () => $request->input('type') === 'article' && ! $request->boolean('is_wholesale')),
                'nullable', 'numeric', 'min:0.001', 'max:999999',
            ],
            // Carton du devis fournisseur, pour un produit en gros.
            'pieces_per_carton' => [Rule::requiredIf(fn () => $this->needsCarton($request)), 'nullable', 'integer', 'min:1', 'max:100000'],
            'carton_weight_kg' => [Rule::requiredIf(fn () => $this->needsCarton($request)), 'nullable', 'numeric', 'min:0.001', 'max:100000'],
            'weight_category' => 'sometimes|in:'.implode(',', Product::WEIGHT_CATEGORIES),
            'length_cm' => 'nullable|numeric|min:0.01|max:999999.99',
            'width_cm' => 'nullable|numeric|min:0.01|max:999999.99',
            'sizes' => 'nullable|array',
            'sizes.*' => 'string|in:'.implode(',', Product::AVAILABLE_SIZES),
            'stock' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
            // Au moins une photo : un produit sans image ne se vend pas.
            'images' => 'required|array|min:1|max:15',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',

            'is_wholesale' => 'nullable|boolean',
            // Livraison gratuite : 1 = offerte, 0 = non.
            'free_delivery' => 'nullable|boolean',
            // Commande avec acompte (% du prix client).
            'deposit_enabled' => 'nullable|boolean',
            'deposit_rate' => 'required_if_accepted:deposit_enabled|nullable|numeric|min:1|max:99',
            'tiers' => 'nullable|array',
            // Facultatif : « À partir de 8 pièces » par défaut.
            'tiers.*.label' => 'nullable|string|max:255',
            'tiers.*.unit_price' => 'required_with:tiers|numeric|min:0',
            'tiers.*.min_quantity' => 'required_with:tiers|integer|min:1',
            'tiers.*.pack_size' => 'nullable|integer|min:1',
            'tiers.*.weight_kg' => 'nullable|numeric|min:0',
            'tiers.*.length_cm' => 'nullable|numeric|min:1|max:3000',
            'tiers.*.width_cm' => 'nullable|numeric|min:1|max:3000',
            'tiers.*.height_cm' => 'nullable|numeric|min:1|max:3000',
            // Volume d'un carton de `pack_size` pièces, tel que sur le devis du fournisseur.
            'tiers.*.cbm' => 'nullable|numeric|min:0.0001|max:100',
            'length_cm' => 'nullable|numeric|min:1|max:3000',
            'width_cm' => 'nullable|numeric|min:1|max:3000',
            'height_cm' => 'nullable|numeric|min:1|max:3000',
            'cbm' => 'nullable|numeric|min:0.0001|max:100',
            // Les options (couleurs, tailles) se cumulent pour atteindre un palier.
            'tier_mix_variants' => 'nullable|boolean',

            // Vidéo déjà envoyée par morceaux (ProductVideoController) : on ne reçoit que son id.
            'video_id' => 'nullable|integer|exists:product_videos,id',
            'remove_video' => 'nullable|boolean',
        ] + ProductVariantService::rules() + \App\Support\DeliveryDelay::rules()
            + ProductBookService::rules($request->integer('category_id') ?: null), self::PHOTO_MESSAGES);

        $this->assertDistinctTierThresholds($validated['tiers'] ?? []);
        $this->assertCoherentDimensions($validated, $validated['tiers'] ?? [], $this->isImportProduct($request));
        $this->assertWholesaleVolume($validated, $validated['tiers'] ?? [], $request->boolean('is_wholesale'));

        // Isole les données "gros" AVANT toute insertion — elles ne vont pas dans `products`
        $tiers = $validated['tiers'] ?? [];
        $variants = $validated['variants'] ?? [];
        $variantOptions = $validated['variant_options'] ?? null;
        $isWholesale = $request->boolean('is_wholesale');
        $book = $validated['book'] ?? null;
        unset($validated['tiers'], $validated['variants'], $validated['variant_options'], $validated['is_wholesale'], $validated['images'], $validated['video_id'], $validated['remove_video'], $validated['book']);
        $validated['currency'] = strtoupper($validated['currency'] ?? 'XAF');

        // Produit en gros : toujours la boutique « ASSO Import Douala » (entrepôt de réception).
        if ($isWholesale && ($hub = ImportHub::shop())) {
            $validated['shop_id'] = $hub->id;
        }

        // Get shop owner
        $shop = Shop::findOrFail($validated['shop_id']);
        $this->validateAssoReference($request, $shop, $validated, isset($product) ? $product : null);
        $validated['user_id'] = $shop->user_id;
        $validated['weight_category'] = $validated['weight_category'] ?? 'X-small';
        $validated['sizes'] = $this->normalizeSizes($request->input('sizes', []));

        // Origine : vide / « imported » = produit importé, « local » = fabriqué au Cameroun,
        // sinon pays du grossiste (le produit passe alors dans l'onglet Import).
        $validated = Product::originAttributes($request->input('origin_country')) + $validated;
        // P4 : le poids compte pour tout article, local ou importé ; seul un service n'en a pas.
        if ($validated['type'] === 'service') {
            $validated['weight'] = null;
        }

        // Generate slug
        $validated['slug'] = Product::uniqueSlug($validated['name']);

        // Vente en gros
        $validated['is_wholesale'] = $isWholesale;
        // Le carton (CBM, pièces, poids) ne concerne que les produits en gros.
        foreach (['cbm', 'pieces_per_carton', 'carton_weight_kg'] as $field) {
            $validated[$field] = $isWholesale && filled($validated[$field] ?? null) ? $validated[$field] : null;
        }
        $validated['tier_mix_variants'] = $request->boolean('tier_mix_variants', true);
        // Livraison gratuite : le produit ne garde un réglage propre que s'il
        // diffère de celui de sa boutique ; sinon il la suit.
        $freeDelivery = $request->boolean('free_delivery');
        $validated['free_delivery'] = $freeDelivery === (bool) $shop->free_delivery ? null : $freeDelivery;
        $validated['deposit_enabled'] = $request->boolean('deposit_enabled');

        $this->writtenImages = [];
        try {
            $product = DB::transaction(function () use ($validated, $tiers, $variants, $variantOptions, $book, $request) {
                // Create product
                $product = Product::create($validated);
                $product->syncTranslations($validated['translations'] ?? null);
                app(ProductBookService::class)->sync($product, $book);

                // Paliers de prix (module GROS)
                $this->syncPriceTiers($product, $tiers);
                $this->variantService->sync($product, $variants, $variantOptions);

                // Handle images upload
                if ($request->hasFile('images')) {
                    $this->uploadImages($product, $request->file('images'));
                }

                $this->syncVideo($product, $request);

                return $product;
            });
        } catch (\Throwable $exception) {
            foreach ($this->writtenImages as $path) {
                File::delete($path);
            }
            throw $exception;
        }

        // Publié directement par l'admin : annoncé comme une publication vendeur.
        if ($product->status === 'active') {
            app(ProductBroadcastService::class)->newProduct($product);
        }

        return $product->book()->exists()
            ? redirect()->route('admin.library.books.index')->with('success', 'Livre ajouté à la Bibliothèque.')
            : redirect()->route('admin.products.index')->with('success', 'Produit créé avec succès!');
    }

    /**
     * Display the specified product
     */
    public function show(Request $request, Product $product)
    {
        $this->guardLibrary($request, $product->isBook());
        $product->load(['shop', 'category', 'subcategory', 'images', 'user', 'priceTiers', 'variants', 'book']);

        return view('admin.products.show', compact('product'));
    }

    /**
     * Show the form for editing the specified product
     */
    public function edit(Request $request, Product $product)
    {
        $product->load(['images', 'priceTiers', 'variants', 'book', 'category']);
        $libraryMode = $product->isBook();
        $this->guardLibrary($request, $libraryMode);
        $shops = Shop::where('status', 'active')->orderBy('name')->get();
        $categories = Category::where('is_library', $libraryMode)->orderBy('name')->get();
        $subcategories = Subcategory::with('category')->orderBy('name')->get();
        // Le pays du produit reste proposé même désactivé : sinon l'enregistrer lui ferait perdre son origine.
        $importCountries = ImportCountry::where(fn ($q) => $q->where('is_active', true)->orWhere('code', $product->origin_country))
            ->orderBy('sort_order')->orderBy('name')->get();
        $currencies = Currency::active()->orderBy('code')->get();
        // Admin seulement : rattacher la fiche à un gestionnaire (seul lui la verra).
        $managers = $request->user()->isAdmin()
            ? \App\Models\User::where('role', 'product_manager')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'email'])
            : collect();

        $references = \App\Models\AssoProductReference::where('is_active', true)->orWhere('id', $product->asso_product_reference_id)->orderBy('name')->get();
        return view('admin.products.edit', compact('product', 'shops', 'categories', 'subcategories', 'importCountries', 'currencies', 'libraryMode', 'managers', 'references'));
    }

    /**
     * Update the specified product
     */
    public function update(Request $request, Product $product)
    {
        // Réattribution par l'admin : vide = fiche réservée à l'admin.
        if ($request->user()->isAdmin() && $request->has('created_by')) {
            $request->validate(['created_by' => ['nullable', 'integer',
                \Illuminate\Validation\Rule::exists('users', 'id')->where('role', 'product_manager')]]);
            $product->forceFill(['created_by' => $request->integer('created_by') ?: null]);
        }

        $this->guardLibrary($request, $product->isBook()
            || ProductBookService::isLibraryCategory($request->integer('category_id') ?: null));

        $this->prepareWholesaleInput($request);

        $validated = $request->validate([
            'shop_id' => 'required|exists:shops,id',
            'asso_product_reference_id' => 'nullable|integer|exists:asso_product_references,id',
            'category_id' => 'bail|required|integer|exists:categories,id',
            'subcategory_id' => 'bail|nullable|integer|exists:subcategories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'characteristics' => 'nullable|string|max:10000',
            'commercial_information' => 'nullable|string|max:10000',
            // Versions dans les autres langues (facultatives).
            'translations' => 'sometimes|array',
            'translations.*.name' => 'nullable|string|max:255',
            'translations.*.description' => 'nullable|string|max:10000',
            'translations.*.characteristics' => 'nullable|string|max:10000',
            'translations.*.commercial_information' => 'nullable|string|max:10000',
            'currency' => 'nullable|string|size:3|exists:currencies,code',
            'price_type' => 'required|in:fixed,variable',
            'price' => 'required_if:price_type,fixed|nullable|numeric|min:0',
            'min_price' => 'required_if:price_type,variable|nullable|numeric|min:0',
            'max_price' => 'required_if:price_type,variable|nullable|numeric|min:0',
            'type' => 'required|in:service,article',
            // 'imported' / 'local' ou code d'un pays grossiste (cf. Product::originAttributes).
            'origin_country' => ['nullable', 'string', function ($attribute, $value, $fail) {
                if (! in_array($value, [Product::ORIGIN_IMPORTED, Product::ORIGIN_LOCAL], true)
                    && ! ImportCountry::where('code', strtoupper($value))->exists()) {
                    $fail('Origine du produit invalide.');
                }
            }],
            'weight' => [
                // P4 : le poids compte partout (livraison locale, interurbaine, import).
                // En gros, il se déduit du carton (prepareWholesaleInput).
                Rule::requiredIf(fn () => $request->input('type') === 'article' && ! $request->boolean('is_wholesale')),
                'nullable', 'numeric', 'min:0.001', 'max:999999',
            ],
            // Carton du devis fournisseur, pour un produit en gros.
            'pieces_per_carton' => [Rule::requiredIf(fn () => $this->needsCarton($request)), 'nullable', 'integer', 'min:1', 'max:100000'],
            'carton_weight_kg' => [Rule::requiredIf(fn () => $this->needsCarton($request)), 'nullable', 'numeric', 'min:0.001', 'max:100000'],
            'weight_category' => 'sometimes|in:'.implode(',', Product::WEIGHT_CATEGORIES),
            'length_cm' => 'nullable|numeric|min:0.01|max:999999.99',
            'width_cm' => 'nullable|numeric|min:0.01|max:999999.99',
            'sizes' => 'nullable|array',
            'sizes.*' => 'string|in:'.implode(',', Product::AVAILABLE_SIZES),
            'stock' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
            // Au moins une photo : celles déjà enregistrées comptent.
            'images' => [Rule::requiredIf(fn () => ! $product->images()->exists()), 'nullable', 'array', 'max:15'],
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',

            'is_wholesale' => 'nullable|boolean',
            // Livraison gratuite : 1 = offerte, 0 = non.
            'free_delivery' => 'nullable|boolean',
            // Commande avec acompte (% du prix client).
            'deposit_enabled' => 'nullable|boolean',
            'deposit_rate' => 'required_if_accepted:deposit_enabled|nullable|numeric|min:1|max:99',
            'tiers' => 'nullable|array',
            // Facultatif : « À partir de 8 pièces » par défaut.
            'tiers.*.label' => 'nullable|string|max:255',
            'tiers.*.unit_price' => 'required_with:tiers|numeric|min:0',
            'tiers.*.min_quantity' => 'required_with:tiers|integer|min:1',
            'tiers.*.pack_size' => 'nullable|integer|min:1',
            'tiers.*.weight_kg' => 'nullable|numeric|min:0',
            'tiers.*.length_cm' => 'nullable|numeric|min:1|max:3000',
            'tiers.*.width_cm' => 'nullable|numeric|min:1|max:3000',
            'tiers.*.height_cm' => 'nullable|numeric|min:1|max:3000',
            // Volume d'un carton de `pack_size` pièces, tel que sur le devis du fournisseur.
            'tiers.*.cbm' => 'nullable|numeric|min:0.0001|max:100',
            'length_cm' => 'nullable|numeric|min:1|max:3000',
            'width_cm' => 'nullable|numeric|min:1|max:3000',
            'height_cm' => 'nullable|numeric|min:1|max:3000',
            'cbm' => 'nullable|numeric|min:0.0001|max:100',
            // Les options (couleurs, tailles) se cumulent pour atteindre un palier.
            'tier_mix_variants' => 'nullable|boolean',

            // Vidéo déjà envoyée par morceaux (ProductVideoController) : on ne reçoit que son id.
            'video_id' => 'nullable|integer|exists:product_videos,id',
            'remove_video' => 'nullable|boolean',
        ] + ProductVariantService::rules() + \App\Support\DeliveryDelay::rules()
            + ProductBookService::rules($request->integer('category_id') ?: null), self::PHOTO_MESSAGES);

        $this->assertDistinctTierThresholds($validated['tiers'] ?? []);
        $this->assertCoherentDimensions($validated, $validated['tiers'] ?? [], $this->isImportProduct($request));
        $this->assertWholesaleVolume($validated, $validated['tiers'] ?? [], $request->boolean('is_wholesale'));

        // Isole les données "gros" AVANT l'update — elles ne vont pas dans `products`
        $tiers = $validated['tiers'] ?? [];
        $variants = $validated['variants'] ?? [];
        $variantOptions = $validated['variant_options'] ?? null;
        $isWholesale = $request->boolean('is_wholesale');
        $book = $validated['book'] ?? null;
        unset($validated['tiers'], $validated['variants'], $validated['variant_options'], $validated['is_wholesale'], $validated['images'], $validated['video_id'], $validated['remove_video'], $validated['book']);
        $validated['currency'] = strtoupper($validated['currency'] ?? $product->currency ?? 'XAF');

        // Produit en gros : toujours la boutique « ASSO Import Douala » (entrepôt de réception).
        if ($isWholesale && ($hub = ImportHub::shop())) {
            $validated['shop_id'] = $hub->id;
        }

        // Get shop owner
        $shop = Shop::findOrFail($validated['shop_id']);
        $this->validateAssoReference($request, $shop, $validated, isset($product) ? $product : null);
        $validated['user_id'] = $shop->user_id;
        $validated['sizes'] = $this->normalizeSizes($request->input('sizes', []));

        // Origine : vide / « imported » = produit importé, « local » = fabriqué au Cameroun,
        // sinon pays du grossiste (le produit passe alors dans l'onglet Import).
        $validated = Product::originAttributes($request->input('origin_country')) + $validated;
        // P4 : le poids compte pour tout article, local ou importé ; seul un service n'en a pas.
        if ($validated['type'] === 'service') {
            $validated['weight'] = null;
        }

        // Update slug if name changed
        if ($product->name !== $validated['name']) {
            $validated['slug'] = Product::uniqueSlug($validated['name'], $product->id);
        }

        // Vente en gros
        $validated['is_wholesale'] = $isWholesale;
        // Le carton (CBM, pièces, poids) ne concerne que les produits en gros.
        foreach (['cbm', 'pieces_per_carton', 'carton_weight_kg'] as $field) {
            $validated[$field] = $isWholesale && filled($validated[$field] ?? null) ? $validated[$field] : null;
        }
        $validated['tier_mix_variants'] = $request->boolean('tier_mix_variants', true);
        // Livraison gratuite : le produit ne garde un réglage propre que s'il
        // diffère de celui de sa boutique ; sinon il la suit.
        $freeDelivery = $request->boolean('free_delivery');
        $validated['free_delivery'] = $freeDelivery === (bool) $shop->free_delivery ? null : $freeDelivery;
        $validated['deposit_enabled'] = $request->boolean('deposit_enabled');

        // Masquer / afficher est une permission distincte de la modification.
        if (! $request->user()->hasAdminPermission('products.toggle_visibility')) {
            $validated['status'] = $product->status;
        }

        $this->writtenImages = [];
        try {
            $product = DB::transaction(function () use ($product, $validated, $tiers, $variants, $variantOptions, $book, $request) {
                // Update product
                $product->update($validated);
                $product->syncTranslations($validated['translations'] ?? null);
                app(ProductBookService::class)->sync($product, $book);

                // Paliers de prix (module GROS) — remplace intégralement l'ancienne liste
                $this->syncPriceTiers($product, $tiers);
                $this->variantService->sync($product, $variants, $variantOptions);

                // Handle new images upload
                if ($request->hasFile('images')) {
                    $this->uploadImages($product, $request->file('images'));
                }

                $this->syncVideo($product, $request);

                return $product;
            });
        } catch (\Throwable $exception) {
            foreach ($this->writtenImages as $path) {
                File::delete($path);
            }
            throw $exception;
        }

        return $product->book()->exists()
            ? redirect()->route('admin.library.books.index')->with('success', 'Livre mis à jour.')
            : redirect()->route('admin.products.index')->with('success', 'Produit mis à jour avec succès!');
    }

    /**
     * Remove the specified product
     */
    public function destroy(Request $request, Product $product)
    {
        $this->guardLibrary($request, $product->isBook());
        $wasBook = $product->book()->exists();

        // Déjà vendu : archivé (invisible, plus vendable), photos gardées pour
        // l'historique des commandes, des litiges et des factures.
        if ($product->hasSalesHistory()) {
            $product->update(['status' => 'inactive']);
            $product->delete();

            return $wasBook
                ? redirect()->route('admin.library.books.index')->with('success', 'Livre déjà vendu : archivé, ses commandes restent consultables.')
                : redirect()->route('admin.products.index')->with('success', 'Produit déjà vendu : archivé, ses commandes restent consultables.');
        }

        foreach ($product->images as $image) {
            if (File::exists(public_path($image->image_path))) {
                File::delete(public_path($image->image_path));
            }
        }

        // La cascade SQL supprimerait les lignes sans leurs fichiers : on passe par le modèle.
        ProductVideo::where('product_id', $product->id)->get()->each->delete();

        $product->forceDelete();

        return $wasBook
            ? redirect()->route('admin.library.books.index')->with('success', 'Livre supprimé.')
            : redirect()->route('admin.products.index')->with('success', 'Produit supprimé avec succès!');
    }

    /**
     * Masque ou réaffiche un produit sur la plateforme (statut active/inactive).
     */
    public function toggleStatus(Request $request, Product $product)
    {
        $this->guardLibrary($request, $product->isBook());
        $product->update(['status' => $product->status === 'active' ? 'inactive' : 'active']);

        return back()->with('success', $product->status === 'active'
            ? 'Produit de nouveau visible sur la plateforme.'
            : 'Produit masqué de la plateforme.');
    }

    /** Rattache la vidéo envoyée au produit, ou retire l'ancienne. */
    private function syncVideo(Product $product, Request $request): void
    {
        app(ProductVideoUploadService::class)->syncForProduct(
            $product,
            $request->integer('video_id') ?: null,
            $request->boolean('remove_video'),
        );
    }

    /**
     * Le palier appliqué se déduit de la quantité : deux paliers au même seuil
     * rendraient le prix ambigu.
     */
    /**
     * Dimensions facultatives, mais complètes et cohérentes avec le poids : au-delà de
     * 20 000 kg/m³ (plus dense que le plomb), l'unité saisie n'est pas le centimètre.
     */
    private function assertCoherentDimensions(array $product, array $tiers, bool $isImport = true): void
    {
        // Un produit local n'a que longueur et largeur (« Dimensions du produit ») ;
        // le colis complet (L × l × H) ne concerne que l'import.
        $sources = $isImport ? ['' => [$product, null]] : [];
        foreach ($tiers as $i => $tier) {
            $sources["tiers.$i."] = [$tier, $tier['weight_kg'] ?? null];
        }
        foreach ($sources as $prefix => [$values, $ownWeight]) {
            $dimensions = array_filter([$values['length_cm'] ?? null, $values['width_cm'] ?? null, $values['height_cm'] ?? null], 'filled');
            if ($dimensions === []) {
                continue;
            }
            if (count($dimensions) < 3) {
                throw ValidationException::withMessages([$prefix.'length_cm' => 'Renseignez la longueur, la largeur et la hauteur, ou laissez les trois vides.']);
            }
            $weight = (float) (filled($ownWeight) ? $ownWeight : ($product['weight'] ?? 0));
            if ($weight / (array_product(array_map('floatval', $dimensions)) / 1_000_000) > 20000) {
                throw ValidationException::withMessages([$prefix.'length_cm' => 'Dimensions incohérentes avec le poids : saisissez bien des centimètres, pas des mètres.']);
            }
        }
    }

    /**
     * Produit en gros saisi comme une ligne du devis : le poids d'une pièce se déduit
     * du carton, et le prix affiché est celui du premier palier (le bloc « Tarification »
     * est masqué pour un produit en gros).
     */
    private function prepareWholesaleInput(Request $request): void
    {
        if (! $request->boolean('is_wholesale')) {
            return;
        }
        $pieces = (int) $request->input('pieces_per_carton');
        $cartonWeight = (float) str_replace(',', '.', (string) $request->input('carton_weight_kg'));
        if ($pieces > 0 && $cartonWeight > 0) {
            $request->merge(['weight' => round($cartonWeight / $pieces, 4)]);
        }
        if (! filled($request->input('price'))) {
            $first = collect($request->input('tiers', []))
                ->filter(fn ($tier) => is_array($tier) && is_numeric($tier['unit_price'] ?? null))
                ->sortBy(fn ($tier) => (int) ($tier['min_quantity'] ?? 1))
                ->first();
            if ($first) {
                $request->merge(['price_type' => 'fixed', 'price' => $first['unit_price']]);
            }
        }
    }

    /** Un article en gros sans poids saisi doit donner son carton. */
    private function needsCarton(Request $request): bool
    {
        return $request->boolean('is_wholesale') && $request->input('type') === 'article' && ! filled($request->input('weight'));
    }

    /** Produit en gros, ou rattaché à un pays d'import (onglet Import). */
    private function isImportProduct(Request $request): bool
    {
        $origin = (string) $request->input('origin_country', '');

        return $request->boolean('is_wholesale')
            || ! in_array($origin, ['', Product::ORIGIN_IMPORTED, Product::ORIGIN_LOCAL], true);
    }

    /**
     * Au-delà du plafond avion (100 kg), un carton ne voyage qu'en bateau : son volume
     * en CBM (ou ses dimensions) devient obligatoire. Carton = poids d'une pièce × pack_size.
     */
    private function assertWholesaleVolume(array $product, array $tiers, bool $isWholesale): void
    {
        if (! $isWholesale || ($product['type'] ?? null) !== 'article') {
            return;
        }
        $limit = ImportFreightService::airMaxWeightKg();
        $hasVolume = fn (array $values) => filled($values['cbm'] ?? null)
            || (filled($values['length_cm'] ?? null) && filled($values['width_cm'] ?? null) && filled($values['height_cm'] ?? null));
        $productWeight = (float) ($product['weight'] ?? 0);
        $message = fn (float $kg) => 'Colis de '.rtrim(rtrim(number_format($kg, 2, ',', ' '), '0'), ',')
            .' kg : au-delà de '.rtrim(rtrim(number_format($limit, 2, ',', ' '), '0'), ',')
            .' kg l\'avion est refusé, il voyagera en bateau. Renseignez son volume en CBM.';

        $pieces = (int) ($product['pieces_per_carton'] ?? 0);
        $productCarton = filled($product['carton_weight_kg'] ?? null) ? (float) $product['carton_weight_kg'] : $productWeight;
        if ($productCarton > $limit && ! $hasVolume($product)) {
            throw ValidationException::withMessages(['cbm' => $message($productCarton)]);
        }
        $tiers = array_filter($tiers, fn ($tier) => isset($tier['unit_price']) && $tier['unit_price'] !== '');
        foreach ($tiers as $i => $tier) {
            $unitWeight = filled($tier['weight_kg'] ?? null) && (float) $tier['weight_kg'] > 0 ? (float) $tier['weight_kg'] : $productWeight;
            $cartonWeight = $unitWeight * max(1, (int) ($tier['pack_size'] ?? 0) ?: $pieces ?: 1);
            if ($cartonWeight > $limit && ! $hasVolume($tier) && ! $hasVolume($product)) {
                throw ValidationException::withMessages(["tiers.$i.cbm" => $message($cartonWeight)]);
            }
        }
    }

    private function assertDistinctTierThresholds(array $tiers): void
    {
        $thresholds = collect($tiers)
            ->filter(fn ($tier) => isset($tier['unit_price']) && $tier['unit_price'] !== '')
            ->map(fn ($tier) => (int) ($tier['min_quantity'] ?? 1));

        if ($thresholds->count() !== $thresholds->unique()->count()) {
            throw ValidationException::withMessages([
                'tiers' => 'Deux paliers ne peuvent pas partir de la même quantité : le prix appliqué serait ambigu.',
            ]);
        }
    }

    /**
     * Synchronise les paliers de prix (vente en gros) d'un produit.
     * Stratégie "replace all" : simple, robuste, aucun palier orphelin possible.
     */
    private function syncPriceTiers(Product $product, array $tiers): void
    {
        $product->priceTiers()->delete();

        foreach ($tiers as $i => $tier) {
            if (! isset($tier['unit_price']) || $tier['unit_price'] === '') {
                continue; // ignore les lignes vides envoyées par erreur
            }
            $minimum = (int) ($tier['min_quantity'] ?? 1);

            $product->priceTiers()->create([
                'label' => filled($tier['label'] ?? null) ? $tier['label'] : "À partir de {$minimum} pièce".($minimum > 1 ? 's' : ''),
                'unit_price' => $tier['unit_price'],
                'min_quantity' => $minimum,
                // Pièces par carton : celles du palier (ancien format), sinon de la fiche.
                'pack_size' => filled($tier['pack_size'] ?? null) ? (int) $tier['pack_size'] : ($product->pieces_per_carton ?: 1),
                // Poids d'une unité de ce palier (pack, bidon, pièce) : sert au prix au kg et à SOLEX.
                'weight_kg' => isset($tier['weight_kg']) && $tier['weight_kg'] !== '' ? (float) $tier['weight_kg'] : null,
                'length_cm' => filled($tier['length_cm'] ?? null) ? (float) $tier['length_cm'] : null,
                'width_cm' => filled($tier['width_cm'] ?? null) ? (float) $tier['width_cm'] : null,
                'height_cm' => filled($tier['height_cm'] ?? null) ? (float) $tier['height_cm'] : null,
                'cbm' => filled($tier['cbm'] ?? null) ? (float) $tier['cbm'] : null,
                'currency' => $product->currency ?? 'XAF',
                'is_active' => true,
                'sort_order' => $i + 1,
            ]);
        }
    }

    private function normalizeSizes(array $sizes): array
    {
        $selected = array_map('strval', $sizes);

        return array_values(array_filter(
            Product::AVAILABLE_SIZES,
            fn (string $size): bool => in_array($size, $selected, true),
        ));
    }

    /**
     * Upload product images
     */
    private function uploadImages(Product $product, array $images)
    {
        if ($product->images()->count() + count($images) > 15) {
            throw ValidationException::withMessages(['images' => 'Un produit peut contenir au maximum 15 photos.']);
        }
        $order = $product->images()->max('order') ?? 0;
        $isPrimary = $product->images()->count() === 0;

        foreach ($images as $image) {
            $order++;
            $imageName = Str::uuid().'.'.$image->getClientOriginalExtension();
            $image->move(public_path('storage/products'), $imageName);
            $this->writtenImages[] = public_path('storage/products/'.$imageName);

            ProductImage::create([
                'product_id' => $product->id,
                'image_path' => 'storage/products/'.$imageName,
                'is_primary' => $isPrimary,
                'order' => $order,
            ]);

            $isPrimary = false;
        }
    }

    /**
     * Delete a specific product image
     */
    public function deleteImage(Request $request, Product $product, ProductImage $image)
    {
        if ($image->product_id !== $product->id) {
            return response()->json(['error' => 'Image not found'], 404);
        }
        if ($product->images()->count() <= 1) {
            return response()->json([
                'success' => false,
                'message' => 'Un produit garde au moins une photo : ajoutez-en une autre avant de supprimer celle-ci.',
            ], 422);
        }

        if (File::exists(public_path($image->image_path))) {
            File::delete(public_path($image->image_path));
        }

        $wasPrimary = $image->is_primary;
        $image->delete();

        if ($wasPrimary) {
            $firstImage = $product->images()->orderBy('order')->first();
            if ($firstImage) {
                $firstImage->update(['is_primary' => true]);
            }
        }

        return response()->json(['success' => true]);
    }

    /**
     * Set an image as primary
     */
    public function setPrimaryImage(Request $request, Product $product, ProductImage $image)
    {
        if ($image->product_id !== $product->id) {
            return response()->json(['error' => 'Image not found'], 404);
        }
        if ($product->images()->count() <= 1) {
            return response()->json([
                'success' => false,
                'message' => 'Un produit garde au moins une photo : ajoutez-en une autre avant de supprimer celle-ci.',
            ], 422);
        }

        $product->images()->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        return response()->json(['success' => true]);
    }

    /**
     * Réordonne les photos d'un produit ; la première devient la photo principale.
     */
    public function reorderImages(Request $request, Product $product)
    {
        $ids = $request->validate([
            'order' => 'required|array|min:1',
            'order.*' => 'integer',
        ])['order'];

        $images = $product->images()->whereIn('id', $ids)->get()->keyBy('id');
        foreach (array_values($ids) as $position => $id) {
            $images->get($id)?->update([
                'order' => $position + 1,
                'is_primary' => $position === 0,
            ]);
        }
        if ($images->has($ids[0] ?? null)) {
            $product->images()->where('id', '!=', $ids[0])->update(['is_primary' => false]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Get subcategories for a category (AJAX)
     */
    /** La Bibliothèque est réservée à l'admin, y compris par le formulaire produit. */
    private function guardLibrary(Request $request, bool $isBook): void
    {
        abort_if($isBook && ! $request->user()->canAccessAdminRoute('admin.library.books.index'), 403);
    }

    public function getSubcategories(Category $category)
    {
        return response()->json($category->subcategories);
    }
    private function validateAssoReference(Request $request, Shop $shop, array &$validated, ?Product $product): void
    {
        $id = $validated['asso_product_reference_id'] ?? null;
        // Même règle pour tous les produits ASSO, produits de gros compris.
        $asso = (int) $shop->user_id === \App\Support\AssoScope::ownerId() && \App\Support\AssoScope::ownerId() > 0;
        if (! $asso) {
            if ($id) {
                throw \Illuminate\Validation\ValidationException::withMessages(['asso_product_reference_id' => 'Cette référence ne peut pas être utilisée pour ce produit.']);
            }
            $validated['asso_product_reference_id'] = null;
            return;
        }
        $id = $this->absorbReferenceCode($validated, $product) ?? $id;
        if (! $id && ! $product && $request->input('type') === 'article') {
            throw \Illuminate\Validation\ValidationException::withMessages(['asso_product_reference_id' => 'Choisissez une référence pour ce produit ASSO.']);
        }
        if ($id && (int) $id !== (int) $product?->asso_product_reference_id && ! \App\Models\AssoProductReference::whereKey($id)->where('is_active', true)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['asso_product_reference_id' => 'Cette référence est désactivée.']);
        }
    }

    /**
     * Code saisi dans les informations commerciales (FR ou EN) : il devient la
     * référence ASSO du produit, créée si besoin, puis il est retiré du texte
     * présenté aux clients. Renvoie l'identifiant de la référence retenue.
     */
    private function absorbReferenceCode(array &$validated, ?Product $product): ?int
    {
        $texts = [$validated['commercial_information'] ?? null];
        foreach ($validated['translations'] ?? [] as $values) {
            $texts[] = is_array($values) ? ($values['commercial_information'] ?? null) : null;
        }
        $codes = \App\Support\AssoReferenceCode::extract(implode("\n", array_filter($texts)));
        if ($codes === []) {
            return null;
        }
        if (count($codes) > 1) {
            throw \Illuminate\Validation\ValidationException::withMessages(['commercial_information' => 'Les informations commerciales contiennent plusieurs références ('.implode(', ', $codes).') : gardez-en une seule.']);
        }
        $reference = \App\Models\AssoProductReference::named($codes[0])->first();
        $chosen = $validated['asso_product_reference_id'] ?? null;
        // Une référence choisie dans la liste et différente du code saisi : on laisse trancher.
        if ($chosen && (int) $chosen !== (int) $reference?->id && (int) $chosen !== (int) $product?->asso_product_reference_id) {
            throw \Illuminate\Validation\ValidationException::withMessages(['asso_product_reference_id' => "Les informations commerciales indiquent {$codes[0]} : choisissez cette référence ou retirez le code du texte."]);
        }
        $reference ??= \App\Models\AssoProductReference::create(['name' => $codes[0], 'is_active' => true]);

        $validated['asso_product_reference_id'] = $reference->id;
        if (array_key_exists('commercial_information', $validated) && $validated['commercial_information'] !== null) {
            $validated['commercial_information'] = \App\Support\AssoReferenceCode::strip($validated['commercial_information']) ?: null;
        }
        foreach ($validated['translations'] ?? [] as $locale => $values) {
            if (is_array($values) && filled($values['commercial_information'] ?? null)) {
                $validated['translations'][$locale]['commercial_information'] = \App\Support\AssoReferenceCode::strip($values['commercial_information']) ?: null;
            }
        }

        return $reference->id;
    }

}
