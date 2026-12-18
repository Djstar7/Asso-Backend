<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasTranslations;

    // Un produit déjà vendu est archivé, jamais supprimé : ses lignes de commande
    // et transactions restent lisibles (voir Admin\ProductController::destroy).
    use SoftDeletes;

    /** Champs traduisibles (voir HasTranslations). */
    protected array $translatable = ['name', 'description', 'characteristics', 'commercial_information'];

    /** Règles des traductions saisies par le vendeur (voir ContentLocale::rules). */
    public const TRANSLATION_RULES = [
        'name' => 'string|max:255',
        'description' => 'string|max:10000',
        'characteristics' => 'string|max:10000',
        'commercial_information' => 'string|max:10000',
    ];

    /**
     * Weight categories matching DeliveryPricelist system
     */
    const WEIGHT_CATEGORIES = [
        'X-small',
        '30 Deep',
        '50 Deep',
        '60 Deep',
        'Rainbow XL',
        'Pallet',
    ];

    /** Sizes offered by the product configuration form. Keep this list in code. */
    const SIZE_GROUPS = [
        'Vêtements' => ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', '4XL', '5XL', '6XL'],
        'Tailles numériques' => ['28', '30', '32', '34', '36', '38', '40', '42', '44', '46', '48', '50', '52', '54', '56', '58', '60'],
        'Pointures' => ['35', '36', '37', '38', '39', '40', '41', '42', '43', '44', '45', '46', '47', '48'],
        'Tailles bébé' => ['0-3M', '3-6M', '6-9M', '9-12M', '12-18M', '18-24M', '2-3A', '3-4A', '4-5A', '5-6A'],
        'Dimensions' => ['S', 'M', 'L'],
    ];

    const AVAILABLE_SIZES = [
        'XXS',
        'XS',
        'S',
        'M',
        'L',
        'XL',
        'XXL',
        'XXXL',
        '4XL',
        '5XL',
        '6XL',
        '28',
        '30',
        '32',
        '34',
        '36',
        '38',
        '40',
        '42',
        '44',
        '46',
        '48',
        '50',
        '52',
        '54',
        '56',
        '58',
        '60',
        '35',
        '0-3M',
        '3-6M',
        '6-9M',
        '9-12M',
        '12-18M',
        '18-24M',
        '2-3A',
        '3-4A',
        '4-5A',
        '5-6A',
        '37',
        '39',
        '41',
        '43',
        '45',
        '47',
    ];

    protected $fillable = [
        'length_cm', 'width_cm', 'height_cm',
        // Carton du devis fournisseur (produits en gros) : volume, pièces, poids.
        'cbm',
        'pieces_per_carton',
        'carton_weight_kg',
        'shop_id',
        'user_id',
        'category_id',
        'subcategory_id',
        'name',
        'slug',
        'description',
        'characteristics',
        'commercial_information',
        'asso_product_reference_id',
        'price',
        'currency',
        'price_xaf',
        'min_price',
        'max_price',
        'price_type',
        'type',
        'origin_country',
        // Produit local (fabriqué au Cameroun) ; sans pays d'origine ni cette case = « Produit importé ».
        'is_local_made',
        'is_wholesale',
        'min_order_quantity',
        'stock',
        'weight',
        'length_cm',
        'width_cm',
        'weight_category',
        'sizes',
        'variant_options',
        'latitude',
        'longitude',
        'status',
        'is_wholesale',
        'free_delivery',
        // Commande avec acompte : acompte en % du prix acheteur (cf. DepositOrderService).
        'deposit_enabled',
        'deposit_rate',
        // Délai de livraison annoncé, en jours ouvrables (cf. App\Support\DeliveryDelay).
        'delivery_days_min',
        'delivery_days_max',
        'tier_mix_variants',
        // Référence de l'application pour un produit saisi hors ligne (idempotence).
        'client_reference',
        'requires_quote',
    ];

    /**
     * Quantité réellement commandable : avec des déclinaisons actives, c'est leur
     * stock qui fait foi, puisque chaque commande porte sur l'une d'elles.
     */
    public function availableStock(): ?int
    {
        $variants = $this->variants->where('is_active', true);

        return $variants->isNotEmpty() ? (int) $variants->sum('stock') : $this->stock;
    }

    protected $casts = [
        'requires_quote' => 'boolean',
        'price' => 'decimal:2',
        'length_cm' => 'decimal:2',
        'width_cm' => 'decimal:2',
        'cbm' => 'decimal:4',
        'pieces_per_carton' => 'integer',
        'carton_weight_kg' => 'decimal:3',
        'price_xaf' => 'decimal:2',
        'min_price' => 'decimal:2',
        'max_price' => 'decimal:2',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'is_wholesale' => 'boolean',
        'is_local_made' => 'boolean',
        'free_delivery' => 'boolean',
        'deposit_enabled' => 'boolean',
        'deposit_rate' => 'float',
        'tier_mix_variants' => 'boolean',
        'min_order_quantity' => 'integer',
        'delivery_days_min' => 'integer',
        'delivery_days_max' => 'integer',
        'sizes' => 'array',
        'variant_options' => 'array',
    ];

    /** Ordre du fil de l'accueil réglé en back-office (réglage home_feed_order). */
    public const HOME_FEED_ORDERS = [
        'recent' => 'Plus récents d\'abord',
        'price_asc' => 'Moins chers d\'abord',
        'price_desc' => 'Plus chers d\'abord',
    ];

    /**
     * Sens du tri par prix du fil de l'accueil : 'asc', 'desc', ou null pour garder
     * l'ordre par date. Le prix comparé est la valeur canonique XAF.
     */
    public static function homeFeedPriceOrder(): ?string
    {
        return match (Setting::get('home_feed_order', 'recent')) {
            'price_asc' => 'asc',
            'price_desc' => 'desc',
            default => null,
        };
    }

    /**
     * Slug unique dérivé du nom : « nom », puis « nom-2 », « nom-3 »… si déjà pris
     * (la colonne products.slug est unique).
     */
    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($name), 240, '') ?: 'produit';

        // Tous les produits, y compris ceux qu'un gestionnaire ne voit pas (AssoScope).
        // Produits archivés compris : la colonne reste unique en base.
        $taken = static::query()->withTrashed()->withoutGlobalScopes([\App\Support\AssoScope::NAME, \App\Support\AssoScope::OWN_PRODUCTS])
            ->where(fn ($q) => $q->where('slug', $base)->orWhere('slug', 'like', $base.'-%'))
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->pluck('slug')
            ->flip();

        $slug = $base;
        for ($i = 2; $taken->has($slug); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /**
     * Boot method to auto-generate slug
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($product) {
            // Créateur de la fiche (admin, gestionnaire ou vendeur connecté). Hors
            // $fillable : jamais fourni par un formulaire.
            if ($product->created_by === null && ($authorId = \Illuminate\Support\Facades\Auth::id())) {
                $product->created_by = $authorId;
            }
            if (empty($product->slug)) {
                $product->slug = static::uniqueSlug($product->name);
            }
        });

        static::updating(function ($product) {
            if ($product->isDirty('name') && !$product->isDirty('slug')) {
                // Valeur française saisie, pas la traduction de la requête.
                $product->slug = static::uniqueSlug($product->getAttributes()['name'], $product->id);
            }
        });

        // Maintenir price_xaf (cache canonique XAF pour tri/filtre) à chaque écriture
        // du prix ou de la devise. Best-effort : si aucun taux fiable n'est disponible,
        // on laisse price_xaf inchangé/null — le montant réellement débité est de toute
        // façon reconverti au taux du moment lors de la commande (OrderService).
        static::saving(function ($product) {
            if (empty($product->currency)) {
                $product->currency = 'XAF';
            }
            $product->currency = strtoupper($product->currency);

            $needsRecompute = $product->isDirty('price')
                || $product->isDirty('currency')
                || $product->price_xaf === null;

            if (!$needsRecompute) {
                return;
            }

            $price = (float) $product->price;
            if ($product->currency === 'XAF') {
                $product->price_xaf = $price;
                return;
            }

            $conv = \App\Services\ExchangeRateService::convert($product->currency, 'XAF', $price);
            if (!empty($conv['success']) && $conv['amount'] !== null) {
                $product->price_xaf = round((float) $conv['amount'], 2);
            }
            // sinon : on ne devine pas — price_xaf reste tel quel (éventuellement null).
        });
    }

    /**
     * Prix vendeur en XAF : le cache `price_xaf`, sinon une conversion au taux du
     * moment. Null si la devise n'a aucun taux : on ne traite jamais un prix en
     * euros comme s'il était en FCFA.
     */
    public function basePriceXaf(): ?float
    {
        if ($this->price_xaf !== null) {
            return (float) $this->price_xaf;
        }
        $currency = strtoupper($this->currency ?: 'XAF');
        if (in_array($currency, ['XAF', 'XOF'], true)) {
            return (float) $this->price;
        }

        return \App\Services\ExchangeRateService::convertAmount($currency, 'XAF', (float) $this->price);
    }

    public function book(): HasOne
    {
        return $this->hasOne(ProductBook::class);
    }

    /** Livres : produits rangés dans un rayon de la Bibliothèque. */
    public function scopeLibrary($query)
    {
        return $query->whereHas('category', fn ($c) => $c->where('is_library', true));
    }

    /** Produits saisis par ASSO, hors produits importés d'un fournisseur (CJ…), qui n'ont pas de référence ASSO. */
    public function scopeNotFromSupplier($query)
    {
        return $query->whereNotIn('products.id', SupplierProduct::whereNotNull('product_id')->select('product_id'));
    }

    /** Catalogue général, sans les livres (sans catégorie : conservé). */
    public function scopeNotLibrary($query)
    {
        return $query->whereDoesntHave('category', fn ($c) => $c->where('is_library', true));
    }

    public function isBook(): bool
    {
        return (bool) $this->category?->is_library;
    }

    /**
     * Recalcule `price_xaf` des produits hors XAF au taux du jour (appelé après la
     * synchronisation des taux) : sans cela tri, filtres et cartes gardaient le taux
     * du jour de l'enregistrement. Renvoie le nombre de produits mis à jour.
     */
    public static function refreshPriceXaf(): int
    {
        $updated = 0;
        static::query()
            ->whereNotIn('currency', ['XAF'])
            ->whereNotNull('currency')
            ->chunkById(200, function ($products) use (&$updated) {
                foreach ($products as $product) {
                    $converted = \App\Services\ExchangeRateService::convertAmount($product->currency, 'XAF', (float) $product->price);
                    if ($converted === null || abs($converted - (float) $product->price_xaf) < 0.005) {
                        continue;
                    }
                    // Requête directe : ni événements ni updated_at, ce n'est pas une modification du vendeur.
                    static::whereKey($product->id)->update(['price_xaf' => round($converted, 2)]);
                    $updated++;
                }
            });

        return $updated;
    }

    /**
     * Get the user that owns this product
     */
    /** Compte qui a créé la fiche (périmètre d'un gestionnaire produits). */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Le compte peut-il ouvrir la fiche admin du produit ? Une ligne de commande
     * montre le nom d'un produit qu'un gestionnaire n'a pas créé, sans lien.
     */
    public function isOpenableBy(?User $user): bool
    {
        if (! $user || $this->trashed() || ! $user->canAccessAdminRoute('admin.products.show')) {
            return false;
        }

        return ! \App\Support\AssoScope::restrictsToOwnProducts($user) || (int) $this->created_by === (int) $user->id;
    }

    /** Le produit a-t-il déjà été vendu ou payé ? Il est alors archivé, pas supprimé. */
    public function hasSalesHistory(): bool
    {
        return \Illuminate\Support\Facades\DB::table('order_items')->where('product_id', $this->id)->exists()
            || \Illuminate\Support\Facades\DB::table('transactions')->where('product_id', $this->id)->exists();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Origine du produit : « imported » (origine vide, ancien « Produit local » : tous les
     * produits existants), « local » (fabriqué au Cameroun) ou le code pays d'un grossiste
     * (CN, AE, TR…). Les produits importés et locaux restent dans le menu principal ;
     * un code pays fait passer le produit dans l'onglet Import.
     */
    public const ORIGIN_IMPORTED = 'imported';

    public const ORIGIN_LOCAL = 'local';

    public function origin(): string
    {
        return match (true) {
            (bool) $this->origin_country => $this->origin_country,
            (bool) $this->is_local_made => self::ORIGIN_LOCAL,
            default => self::ORIGIN_IMPORTED,
        };
    }

    /** Choix du formulaire normalisé ('imported', 'local' ou code pays). */
    public static function originChoice(?string $choice): string
    {
        return (new self(self::originAttributes($choice)))->origin();
    }

    /** Libellé traduit : « Produit importé », « Produit local » ou le nom du pays du grossiste. */
    public function originLabel(): string
    {
        return match ($origin = $this->origin()) {
            self::ORIGIN_IMPORTED, self::ORIGIN_LOCAL => __("products.origin.{$origin}"),
            default => __('products.origin.wholesale', ['country' => ImportCountry::where('code', $origin)->value('name') ?? $origin]),
        };
    }

    /**
     * Champs à enregistrer pour un choix d'origine du formulaire : '' / 'imported',
     * 'local' ou un code pays de grossiste.
     *
     * @return array{origin_country: ?string, is_local_made: bool}
     */
    public static function originAttributes(?string $choice): array
    {
        $choice = trim((string) $choice);

        return match (strtolower($choice)) {
            '', self::ORIGIN_IMPORTED => ['origin_country' => null, 'is_local_made' => false],
            self::ORIGIN_LOCAL => ['origin_country' => null, 'is_local_made' => true],
            default => ['origin_country' => strtoupper($choice), 'is_local_made' => false],
        };
    }

    /** Produit vendu « sur commande » : acompte à la commande, solde après vérification ASSO. */
    public function requiresDeposit(): bool
    {
        return $this->deposit_enabled && (float) $this->deposit_rate > 0;
    }

    /**
     * Livraison gratuite offerte par le vendeur : le choix du produit prime, sinon
     * celui de la boutique (null = suit la boutique).
     */
    public function hasFreeDelivery(): bool
    {
        return $this->free_delivery ?? (bool) $this->shop?->free_delivery;
    }

    /**
     * Produits dont la fiche s'ouvre dans l'application : l'API sert le catalogue
     * local d'un côté, le gros de l'autre, et rien pour un importé hors gros.
     */
    public function scopeOpenableInApp($query)
    {
        return $query->where('status', 'active')
            ->whereHas('shop', fn ($shop) => $shop->publiclyVisible())
            ->where(fn ($q) => $q->where('is_wholesale', true)
                ->orWhereNull('origin_country')
                ->orWhere('origin_country', ''));
    }

    /**
     * Même règle que hasFreeDelivery(), en SQL : livraison offerte par le vendeur sur le
     * produit, ou produit qui suit sa boutique (null) quand la boutique l'offre.
     */
    public function scopeWithEffectiveFreeDelivery($query)
    {
        return $query->where(fn ($q) => $q->where('free_delivery', true)
            ->orWhere(fn ($inherit) => $inherit->whereNull('free_delivery')
                ->whereHas('shop', fn ($shop) => $shop->where('free_delivery', true))));
    }

    /**
     * Poids unitaire en kg lu depuis la fiche (colonne texte : « 1,5 », « 500 g », « 2kg »).
     * Null si absent ou illisible : la livraison ne peut alors pas être chiffrée.
     */
    /** Poids d'une unité commandée : celui du palier (pack, bidon, pièce), sinon de la fiche. */
    public function packageWeightKg(?ProductPriceTier $tier = null): ?float
    {
        return $tier?->weight_kg > 0 ? (float) $tier->weight_kg : $this->weightKg();
    }

    /**
     * Longueur, largeur et hauteur (cm) du colis d'une unité : celles du palier si elles
     * sont complètes, sinon celles du produit, sinon null.
     *
     * @return array{0: float, 1: float, 2: float}|null
     */
    public function packageDimensions(?ProductPriceTier $tier = null): ?array
    {
        foreach ([$tier, $this] as $source) {
            if ($source?->length_cm > 0 && $source->width_cm > 0 && $source->height_cm > 0) {
                return [(float) $source->length_cm, (float) $source->width_cm, (float) $source->height_cm];
            }
        }

        return null;
    }

    /**
     * Volume (CBM) de $quantity unités. Un CBM déclaré vaut pour un carton : on paie
     * les cartons entiers. Carton du palier : `pack_size` pièces ; carton de la fiche :
     * `pieces_per_carton` (à défaut `pack_size`). Sinon, les dimensions d'une unité.
     * Le palier prime sur la fiche ; null si aucun volume n'est connu.
     */
    public function packageVolumeCbm(?ProductPriceTier $tier, int $quantity): ?float
    {
        foreach ([$tier, $this] as $source) {
            if (! $source) {
                continue;
            }
            if ($source->cbm > 0) {
                $perCarton = $source === $this && $this->pieces_per_carton > 0
                    ? (int) $this->pieces_per_carton
                    : max(1, (int) ($tier?->pack_size ?: 1));

                return ceil($quantity / $perCarton) * (float) $source->cbm;
            }
            if ($source->length_cm > 0 && $source->width_cm > 0 && $source->height_cm > 0) {
                return (float) $source->length_cm * (float) $source->width_cm * (float) $source->height_cm / 1_000_000 * $quantity;
            }
        }

        return null;
    }

    /** Le volume vient-il d'un CBM de carton saisi (palier ou fiche) ? */
    public function hasDeclaredCbm(?ProductPriceTier $tier = null): bool
    {
        return $tier?->cbm > 0 || $this->cbm > 0;
    }

    public function weightKg(): ?float
    {
        // Produit en gros : poids exact d'une pièce, tiré du carton du devis.
        if ($this->pieces_per_carton > 0 && $this->carton_weight_kg > 0) {
            return (float) $this->carton_weight_kg / $this->pieces_per_carton;
        }
        $raw = strtolower(trim((string) $this->weight));
        if ($raw === '' || !preg_match('/(\d+(?:[.,]\d+)?)\s*(kg|g)?/', $raw, $m)) {
            return null;
        }

        $value = (float) str_replace(',', '.', $m[1]);
        if (($m[2] ?? '') === 'g') {
            $value /= 1000;
        }

        return $value > 0 ? round($value, 3) : null;
    }

    /**
     * Get the shop that owns this product
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function assoReference(): BelongsTo
    {
        return $this->belongsTo(AssoProductReference::class, 'asso_product_reference_id');
    }

    /**
     * Point de départ de la livraison d'un produit ASSO (gros compris) : sa référence,
     * dès qu'elle est géolocalisée. Sinon, le départ habituel (boutique ou entrepôt).
     */
    public function shippingReference(): ?AssoProductReference
    {
        if (! $this->shop || (int) $this->shop->user_id !== \App\Support\AssoScope::ownerId()) {
            return null;
        }
        $reference = $this->assoReference;

        return $reference?->isLocated() ? $reference : null;
    }

    /**
     * Position publiée du produit : celle de sa référence ASSO géolocalisée,
     * sinon celle de sa boutique.
     *
     * Les colonnes latitude/longitude du produit ne sont écrites par aucune route (seuls
     * des seeders les remplissent) et ne suivaient pas un déménagement de la boutique :
     * la carte de la fiche produit montrait l'ancien lieu. Elles ne servent plus que de
     * secours pour un produit dont la boutique n'est pas positionnée.
     *
     * @return array{0: ?float, 1: ?float} [latitude, longitude]
     */
    public function publicCoordinates(): array
    {
        if ($reference = $this->shippingReference()) {
            return [(float) $reference->latitude, (float) $reference->longitude];
        }
        $shop = $this->shop;
        if ($shop && (float) $shop->latitude && (float) $shop->longitude) {
            return [(float) $shop->latitude, (float) $shop->longitude];
        }

        return [
            $this->latitude ? (float) $this->latitude : null,
            $this->longitude ? (float) $this->longitude : null,
        ];
    }

    /**
     * Get the category of this product
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the subcategory of this product
     */
    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    /**
     * Images du produit, l'image principale TOUJOURS en premier.
     *
     * `order` n'est jamais renseigné à l'upload (0 partout) : seul, il laissait
     * la base choisir l'ordre, et la fiche produit — qui affiche `images[0]` —
     * pouvait montrer une autre photo que la carte, qui affiche `primary_image`.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)
            ->orderByDesc('is_primary')
            ->orderBy('order')
            ->orderBy('id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    /**
     * Paliers de prix « gros » (conditionnements + cota) du produit importé.
     */
    public function priceTiers()
    {
        return $this->hasMany(ProductPriceTier::class)->orderBy('sort_order');
    }

    /**
     * Get the primary image for this product
     */
    public function primaryImage()
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    /**
     * Vidéo de présentation (envoyée depuis l'admin ou l'app vendeur).
     *
     * Une seule par produit ; seule une vidéo `ready` est exposée à l'app.
     */
    public function video(): HasOne
    {
        return $this->hasOne(ProductVideo::class)->latestOfMany();
    }

    /**
     * Get all reviews for this product
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /**
     * Get the average rating for this product
     */
    public function getAverageRatingAttribute(): float
    {
        return round($this->reviews()->avg('rating') ?? 0, 1);
    }

    /**
     * Return the allowed size groups for a category/subcategory pair.
     * Categories without a size system remain empty.
     */
    public static function getAllowedSizeGroupsForCategory(?string $categoryName, ?string $subcategoryName = null): array
    {
        if (blank($categoryName) && blank($subcategoryName)) {
            return [];
        }

        $combined = trim(($categoryName ?? '') . ' ' . ($subcategoryName ?? ''));
        if ($combined === '') {
            return [];
        }

        $normalized = Str::ascii(strtolower($combined));
        $normalized = preg_replace('/[&\/]/', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace('/[^a-z0-9\s]/', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;
        $normalized = trim($normalized);

        if (str_contains($normalized, 'chauss') || str_contains($normalized, 'shoe')) {
            return ['shoes'];
        }

        if (str_contains($normalized, 'bebe') || str_contains($normalized, 'baby') || str_contains($normalized, 'enfant')) {
            return ['baby'];
        }

        if (
            str_contains($normalized, 'maison')
            || str_contains($normalized, 'meuble')
            || str_contains($normalized, 'mobilier')
            || str_contains($normalized, 'furniture')
            || str_contains($normalized, 'literie')
            || str_contains($normalized, 'linge')
        ) {
            return ['dimensions'];
        }

        if (str_contains($normalized, 'mode') || str_contains($normalized, 'vetement') || str_contains($normalized, 'fashion')) {
            if (str_contains($normalized, 'chauss')) {
                return ['shoes'];
            }

            return ['clothing', 'numeric'];
        }

        return [];
    }

    /**
     * Get the total number of reviews
     */
    public function getReviewsCountAttribute(): int
    {
        return $this->reviews()->count();
    }

    /**
     * Symbole de la devise du produit (fallback = code devise, puis 'FCFA' pour XAF).
     */
    public function getCurrencySymbolAttribute(): string
    {
        $code = strtoupper($this->currency ?? 'XAF');
        if ($code === 'XAF' || $code === 'XOF') {
            return 'FCFA';
        }
        $symbol = Currency::where('code', $code)->value('symbol');
        return $symbol ?: $code;
    }

    /**
     * Get formatted price based on price type — dans la devise SOURCE du produit.
     */
    public function getFormattedPriceAttribute(): string
    {
        $symbol = $this->currency_symbol;

        if ($this->price_type === 'variable') {
            return number_format((float) $this->min_price, 0, ',', ' ') . ' - ' . number_format((float) $this->max_price, 0, ',', ' ') . ' ' . $symbol;
        }

        return number_format((float) $this->price, 0, ',', ' ') . ' ' . $symbol;
    }
}
