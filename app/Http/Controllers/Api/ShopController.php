<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Shop;
use App\Models\ShopLocationRequest;
use App\Support\Translation\ContentLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ShopController extends Controller
{
    /**
     * Get the authenticated vendor's shop
     */
    public function show(Request $request)
    {
        $user = $request->user();

        // Check if user is a vendor
        if (! $user->hasAnyRole(['vendeur', 'vendor'])) {
            return response()->json([
                'success' => false,
                'message' => __('shops.not_a_vendor'),
            ], 403);
        }

        // Get the user's first shop
        $shop = $user->primaryShop;

        if (! $shop) {
            return response()->json([
                'success' => false,
                'message' => __('shops.no_shop_found'),
            ], 404);
        }

        // Load relations
        $shop->load(['user', 'products', 'verifier', 'rejector']);

        // Calculate stats
        $stats = $this->calculateShopStats($shop, $user);

        // Get vendor package info
        $packageInfo = $this->getVendorPackageInfo($user);

        return response()->json([
            'success' => true,
            'shop' => $this->formatShop($shop),
            'stats' => $stats,
            'verification' => [
                'status' => $shop->status,
                'is_verified' => $shop->isVerified(),
                'is_pending' => $shop->isPending(),
                'is_rejected' => $shop->isRejected(),
                'verified_at' => $shop->verified_at?->toIso8601String(),
                'rejected_at' => $shop->rejected_at?->toIso8601String(),
                'rejection_reason' => $shop->rejection_reason,
            ],
            'certification' => [
                'is_certified' => $shop->isCertified(),
                'certified_at' => $shop->certified_at?->toIso8601String(),
                'certification_expires_at' => $shop->certification_expires_at?->toIso8601String(),
                'is_expiring_soon' => $shop->isCertificationExpiringSoon(),
                'days_until_expiry' => $shop->daysUntilCertificationExpiry(),
            ],
            'package' => $packageInfo,
        ]);
    }

    /**
     * Get public shop info by ID with products
     */
    public function showPublic(Request $request, $shopId)
    {
        $shop = Shop::find($shopId);

        if (! $shop) {
            return response()->json([
                'success' => false,
                'message' => __('shops.not_found'),
            ], 404);
        }

        if (! $shop->isPubliclyVisible()) {
            return response()->json([
                'success' => false,
                'message' => __('shops.unavailable'),
            ], 403);
        }

        $request->validate([
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1',
            'q' => 'nullable|string|max:100',
            'sort' => 'sometimes|in:recent,price_asc,price_desc,name_asc',
            'in_stock' => 'sometimes|boolean',
        ]);

        $shop->load('user');
        $catalog = \App\Models\Product::where('shop_id', $shop->id)->where('status', 'active');
        $productCount = (clone $catalog)->count();
        app(\App\Services\ProductSearchService::class)->apply($catalog, trim((string) $request->input('q')));
        if ($request->boolean('in_stock')) {
            $catalog->where(function ($query) {
                $query->whereHas('variants', fn ($variants) => $variants->where('is_active', true)->where('stock', '>', 0))
                    ->orWhere(fn ($plain) => $plain->whereDoesntHave('variants', fn ($variants) => $variants->where('is_active', true))
                        ->where('stock', '>', 0));
            });
        }
        match ($request->input('sort', 'recent')) {
            'price_asc' => $catalog->orderByRaw('COALESCE(price_xaf, price) ASC'),
            'price_desc' => $catalog->orderByRaw('COALESCE(price_xaf, price) DESC'),
            'name_asc' => $catalog->orderBy('name'),
            default => $catalog->orderByDesc('created_at'),
        };
        // Le catalogue peut compter des milliers de produits : ne charger que la page.
        $page = $catalog->orderByDesc('id')
            ->with(['images', 'primaryImage', 'video', 'category', 'variants'])
            ->paginate(min(50, $request->integer('per_page', 20)));
        $shop->setRelation('products', $page->getCollection());

        // Agréger les avis de tout le catalogue sans charger chaque avis en mémoire.
        $reviews = DB::table('product_reviews')
            ->join('products', 'products.id', '=', 'product_reviews.product_id')
            ->where('products.shop_id', $shop->id)->where('products.status', 'active')
            ->whereNull('products.deleted_at')
            ->selectRaw('COUNT(*) as reviews_count, AVG(product_reviews.rating) as average_rating')
            ->first();
        $totalReviews = (int) $reviews->reviews_count;
        $averageRating = round((float) ($reviews->average_rating ?? 0), 1);

        // Statistiques (P8) : une visite de boutique, dédoublonnée par visiteur.
        app(\App\Services\ShopStatisticsService::class)->record(
            \App\Models\ShopAnalyticsEvent::SHOP_VIEW,
            $shop,
            null,
            $request->user() ?? auth('sanctum')->user(),
            $request,
            'api',
        );

        return response()->json([
            'success' => true,
            'shop' => $this->formatShopPublicWithProducts($shop),
            'pagination' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'has_more' => $page->hasMorePages(),
            ],
            'stats' => [
                'products_count' => $productCount,
                'average_rating' => $averageRating,
                'reviews_count' => $totalReviews,
            ],
        ]);
    }

    /**
     * List all vendor's shops
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['vendeur', 'vendor'])) {
            return response()->json([
                'success' => false,
                'message' => __('shops.not_a_vendor'),
            ], 403);
        }

        $shops = $user->shops()->get();

        return response()->json([
            'success' => true,
            'shops' => $shops->map(fn ($shop) => $this->formatShopBasic($shop)),
            'count' => $shops->count(),
        ]);
    }

    /**
     * Update vendor's shop
     */
    public function update(Request $request)
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['vendeur', 'vendor'])) {
            return response()->json([
                'success' => false,
                'message' => __('shops.not_a_vendor'),
            ], 403);
        }

        $shop = $user->primaryShop;

        if (! $shop) {
            return response()->json([
                'success' => false,
                'message' => __('shops.no_shop_found'),
            ], 404);
        }

        Log::info('[VENDOR-SHOP-UPDATE] Starting vendor shop update', [
            'shop_id' => $shop->id,
            'vendor_id' => $user->id,
            'request_data' => $request->except(['shop_logo', 'shop_cover']),
            'all_request_data' => $request->all(),
        ]);

        $validated = $request->validate([
            'shop_city' => 'sometimes|nullable|string|max:120',
            'shop_country' => 'sometimes|nullable|string|max:120',
            'shop_name' => 'sometimes|string|max:255',
            'shop_description' => 'sometimes|nullable|string',
            'shop_address' => 'sometimes|nullable|string',
            'shop_phone' => 'sometimes|nullable|string|max:20',
            'shop_logo' => 'sometimes|nullable|image|max:2048',
            'shop_cover' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'remove_cover' => 'sometimes|boolean',
            'shop_latitude' => 'sometimes|numeric|between:-90,90',
            'shop_longitude' => 'sometimes|numeric|between:-180,180',
            'categories' => 'sometimes|nullable|array',
            'categories.*' => 'string',
        ] + ContentLocale::rules(Shop::TRANSLATION_RULES));

        Log::info('[VENDOR-SHOP-UPDATE] Validation completed', [
            'validated_data' => $validated,
            'categories_in_validated' => $validated['categories'] ?? 'NOT SET',
        ]);

        // Validation supplémentaire pour l'adresse
        if (isset($validated['shop_address'])) {
            $address = $validated['shop_address'];
            // Rejeter les adresses placeholder
            if (str_contains($address, 'Chargement') ||
                str_contains($address, 'Loading') ||
                empty(trim($address))) {
                return response()->json([
                    'success' => false,
                    'message' => __('shops.invalid_address'),
                ], 422);
            }
        }

        // Boutique jamais placée : la modifier impose de la placer sur la carte.
        if (! $shop->hasLocation() && ! Shop::isPlaced(
            $validated['shop_latitude'] ?? null,
            $validated['shop_longitude'] ?? null,
            $validated['shop_address'] ?? null,
        )) {
            return response()->json([
                'success' => false,
                'code' => 'location_required',
                'message' => __('shops.location_required'),
            ], 422);
        }

        // Emplacement verrouillé une fois la boutique placée : le changer passe par une
        // demande que l'admin valide (POST vendor/shop/location-requests). Les valeurs
        // renvoyées telles quelles avec le reste du formulaire sont simplement ignorées.
        if ($shop->hasLocation()) {
            if ($this->locationChanged($shop, $validated)) {
                return response()->json([
                    'success' => false,
                    'code' => 'location_change_requires_approval',
                    'message' => __('shops.location_change_requires_request'),
                ], 422);
            }
            $validated = array_diff_key($validated, array_flip(['shop_address', 'shop_city', 'shop_country', 'shop_latitude', 'shop_longitude']));
        }

        try {
            $updateData = [];

            if (isset($validated['shop_name'])) {
                $updateData['name'] = $validated['shop_name'];
                Log::info('[VENDOR-SHOP-UPDATE] Updating shop name', [
                    'old_name' => $shop->name,
                    'new_name' => $validated['shop_name'],
                ]);
            }
            // Un champ envoyé vide arrive à null (ConvertEmptyStringsToNull) : isset() le
            // prenait pour absent, et le vendeur ne pouvait ni vider sa description ni
            // retirer toutes ses catégories.
            if (array_key_exists('shop_description', $validated)) {
                $updateData['description'] = $validated['shop_description'];
            }
            if (isset($validated['shop_address'])) {
                $updateData['address'] = $validated['shop_address'];
            }
            if (array_key_exists('shop_city', $validated) || array_key_exists('shop_country', $validated)) {
                $updateData['city'] = $validated['shop_city'] ?? null;
                $updateData['country'] = $validated['shop_country'] ?? null;
            } elseif (isset($validated['shop_address'])) {
                // Ancienne version de l'app : on déduit « Ville, Pays » de l'adresse.
                [$updateData['city'], $updateData['country']] = \App\Support\LocationFormatter::parse($validated['shop_address']);
            }
            if (isset($validated['shop_phone'])) {
                $updateData['phone'] = $validated['shop_phone'];
            }
            if (isset($validated['shop_latitude'])) {
                $updateData['latitude'] = $validated['shop_latitude'];
            }
            if (isset($validated['shop_longitude'])) {
                $updateData['longitude'] = $validated['shop_longitude'];
            }
            if (array_key_exists('categories', $validated)) {
                $updateData['categories'] = Category::sourceNames($validated['categories'] ?? []);
                Log::info('[VENDOR-SHOP-UPDATE] Categories to update', [
                    'old_categories' => $shop->categories,
                    'new_categories' => $validated['categories'],
                ]);
            }

            // Handle logo upload
            if ($request->hasFile('shop_logo')) {
                $logoPath = $request->file('shop_logo')->store('shops', 'public');
                $updateData['logo'] = $logoPath;
                Log::info('[VENDOR-SHOP-UPDATE] Logo uploaded', [
                    'logo_path' => $logoPath,
                ]);
            }

            // Photo de couverture : remplacée par un nouvel envoi, ou retirée.
            $oldCover = $shop->cover;
            if ($request->hasFile('shop_cover')) {
                $updateData['cover'] = $request->file('shop_cover')->store('shops/covers', 'public');
            } elseif ($request->boolean('remove_cover')) {
                $updateData['cover'] = null;
            }

            Log::info('[VENDOR-SHOP-UPDATE] Updating shop with data', [
                'shop_id' => $shop->id,
                'update_fields' => array_keys($updateData),
                'update_data' => $updateData,
            ]);

            $shop->update($updateData);
            if (array_key_exists('cover', $updateData) && $oldCover && $oldCover !== $shop->cover) {
                Storage::disk('public')->delete($oldCover);
            }
            if (array_key_exists('translations', $validated)) {
                $shop->syncTranslations($validated['translations']);
            }
            $shop->refresh();

            Log::info('[VENDOR-SHOP-UPDATE] Shop updated, refreshed from DB', [
                'categories_after_update' => $shop->categories,
                'name_after_update' => $shop->name,
                'description_after_update' => $shop->description,
            ]);
            $shop->load(['user', 'products', 'verifier', 'rejector']);

            $stats = $this->calculateShopStats($shop, $user);

            Log::info('[VENDOR-SHOP-UPDATE] Shop updated successfully', [
                'shop_id' => $shop->id,
                'vendor_id' => $user->id,
            ]);

            $response = [
                'success' => true,
                'message' => __('shops.updated'),
                'shop' => $this->formatShop($shop),
                'stats' => $stats,
            ];

            return response()->json($response);
        } catch (\Exception $e) {
            Log::error('[VENDOR-SHOP-UPDATE] Error updating shop', [
                'shop_id' => $shop->id,
                'vendor_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => __('shops.update_error'),
                'error' => app()->environment('local') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Format shop for API response (private)
     */
    private function formatShop(Shop $shop): array
    {
        return [
            'id' => $shop->id,
            'user_id' => $shop->user_id,
            'name' => $shop->name,
            'slug' => $shop->slug,
            'description' => $shop->description,
            'translations' => $shop->translationsPayload(),
            'logo' => $shop->logo ? media_url($shop->logo) : null,
            'cover' => $shop->cover_url,
            // Photo du compte vendeur, affichée quand la boutique n'a pas de logo.
            'owner_avatar' => media_url($shop->user?->avatar),
            'address' => $shop->address,
            'city' => $shop->city,
            'country' => $shop->country,
            'location_label' => $shop->location_label,
            'latitude' => $shop->latitude,
            'longitude' => $shop->longitude,
            'categories' => Category::displayNames($shop->categories),
            'status' => $shop->status,
            'is_certified' => (bool) $shop->is_certified,
            'free_delivery' => (bool) $shop->free_delivery,
            'phone' => $shop->phone ?? $shop->user->phone,
            'email' => $shop->email ?? $shop->user->email,
            'products_count' => $shop->products()->count(),
            'created_at' => $shop->created_at->toIso8601String(),
            'updated_at' => $shop->updated_at->toIso8601String(),
        ];
    }

    /**
     * Livraison gratuite sur toute la boutique. Les produits réglés un à un gardent
     * leur choix ; les autres suivent la boutique.
     * PUT /vendor/shop/free-delivery
     */
    public function updateFreeDelivery(Request $request)
    {
        $validated = $request->validate([
            'free_delivery' => 'required|boolean',
        ]);

        $user = $request->user();
        if (! $user->hasAnyRole(['vendeur', 'vendor'])) {
            return response()->json([
                'success' => false,
                'message' => __('shops.not_a_vendor'),
            ], 403);
        }

        $shop = $user->primaryShop;
        if (! $shop) {
            return response()->json([
                'success' => false,
                'message' => __('shops.no_shop_found'),
            ], 404);
        }

        $shop->update(['free_delivery' => (bool) $validated['free_delivery']]);

        return response()->json([
            'success' => true,
            'message' => $shop->free_delivery
                ? __('shops.free_delivery_enabled')
                : __('shops.free_delivery_disabled'),
            'free_delivery' => (bool) $shop->free_delivery,
            // Produits qui ne suivent pas la boutique (réglés un à un).
            'overridden_products' => $shop->products()->whereNotNull('free_delivery')
                ->where('free_delivery', '!=', $shop->free_delivery)->count(),
        ]);
    }

    /**
     * Format shop for public response
     */
    private function formatShopPublic(Shop $shop): array
    {
        return [
            'id' => $shop->id,
            'name' => $shop->name,
            'slug' => $shop->slug,
            'description' => $shop->description,
            'logo' => $shop->logo ? media_url($shop->logo) : null,
            'cover' => $shop->cover_url,
            // Photo du compte vendeur, affichée quand la boutique n'a pas de logo.
            'owner_avatar' => media_url($shop->user?->avatar),
            'address' => $shop->address,
            'city' => $shop->city,
            'country' => $shop->country,
            'location_label' => $shop->location_label,
            'latitude' => $shop->latitude,
            'longitude' => $shop->longitude,
            'categories' => Category::displayNames($shop->categories),
            'is_certified' => (bool) $shop->is_certified,
            'free_delivery' => (bool) $shop->free_delivery,
            'phone' => $shop->phone ?? $shop->user->phone,
            'products_count' => $shop->products()->count(),
        ];
    }

    /**
     * Format shop for public response with products
     */
    private function formatShopPublicWithProducts(Shop $shop): array
    {
        $products = $shop->products->map(function ($product) use ($shop) {
            // Boutique déjà chargée : pas une requête par produit pour sa position.
            $product->setRelation('shop', $shop);
            [$latitude, $longitude] = $product->publicCoordinates();

            // Get all images
            $images = [];

            // Add primary image first
            if ($product->primaryImage) {
                $images[] = media_url($product->primaryImage->image_path);
            }

            // Add all other images
            if ($product->images && $product->images->count() > 0) {
                foreach ($product->images as $image) {
                    $imageUrl = media_url($image->image_path);
                    if (! in_array($imageUrl, $images)) {
                        $images[] = $imageUrl;
                    }
                }
            }

            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                ...\App\Services\CommissionService::buyerPriceFields($product), // prix public (devise + XAF)
                'stock' => $product->availableStock(),
                // La fiche ouverte depuis la boutique doit pouvoir y revenir.
                'shop' => [
                    'id' => $shop->id,
                    'name' => $shop->name,
                    'logo' => $shop->logo ? media_url($shop->logo) : null,
                    'is_certified' => (bool) $shop->is_certified,
                    'address' => $shop->address,
                    'city' => $shop->city,
                    'country' => $shop->country,
                    'location_label' => $shop->location_label,
                ],
                'seller' => $shop->user ? [
                    'id' => $shop->user->id,
                    'name' => $shop->user->name,
                    'avatar' => $shop->user->avatar ? media_url($shop->user->avatar) : null,
                ] : null,
                'primary_image' => $product->primaryImage ? media_url($product->primaryImage->image_path) : null,
                'images' => $images,
                'video' => $product->video?->toApi(),
                'category' => $product->category,
                'condition' => $product->condition,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'location' => $shop->location_label ?? $product->address,
                'free_delivery' => $product->hasFreeDelivery(),
                ...\App\Services\DepositOrderService::productInfo($product),
                'created_at' => $product->created_at->toIso8601String(),
            ];
        });

        return [
            'id' => $shop->id,
            'name' => $shop->name,
            'slug' => $shop->slug,
            'description' => $shop->description,
            'logo' => $shop->logo ? media_url($shop->logo) : null,
            'cover' => $shop->cover_url,
            // Photo du compte vendeur, affichée quand la boutique n'a pas de logo.
            'owner_avatar' => media_url($shop->user?->avatar),
            'address' => $shop->address,
            'city' => $shop->city,
            'country' => $shop->country,
            'location_label' => $shop->location_label,
            'latitude' => $shop->latitude,
            'longitude' => $shop->longitude,
            'categories' => Category::displayNames($shop->categories),
            'is_certified' => (bool) $shop->is_certified,
            'free_delivery' => (bool) $shop->free_delivery,
            'phone' => $shop->phone ?? $shop->user->phone,
            'email' => $shop->email ?? $shop->user->email,
            'products' => $products,
            'owner' => [
                'id' => $shop->user->id,
                'name' => $shop->user->first_name.' '.$shop->user->last_name,
                'profile_picture' => $shop->user->profile_picture ? media_url($shop->user->profile_picture) : null,
            ],
        ];
    }

    /**
     * Format shop basic info
     */
    private function formatShopBasic(Shop $shop): array
    {
        return [
            'id' => $shop->id,
            'name' => $shop->name,
            'slug' => $shop->slug,
            'logo' => $shop->logo ? media_url($shop->logo) : null,
            'status' => $shop->status,
            'is_certified' => (bool) $shop->is_certified,
            'products_count' => $shop->products()->count(),
        ];
    }

    /**
     * Calculate shop statistics
     */
    private function calculateShopStats(Shop $shop, $user): array
    {
        // Commandes / ventes / CA / audience : même source que l'écran Statistiques.
        $counters = app(\App\Services\ShopStatisticsService::class)->quickCounters($shop);
        $ordersCount = $counters['orders'];
        $totalSales = $counters['revenue'];

        // Compter les produits du vendeur, et pas tous ceux rattachés à la
        // boutique : des fiches d'autres comptes (grossistes de l'import)
        // portent le même shop_id et gonflaient le total affiché au tableau
        // de bord, qui ne correspondait plus à la liste « Mes produits ».
        $ownProducts = $shop->products()->where('user_id', $user->id);

        $totalProducts = (clone $ownProducts)->count();
        $totalStock = (clone $ownProducts)->sum('stock');

        $averageRating = 0.0;
        $totalReviews = 0;
        $productIds = (clone $ownProducts)->pluck('id');

        if ($productIds->count() > 0) {
            $reviews = DB::table('product_reviews')
                ->whereIn('product_id', $productIds)
                ->get();

            if ($reviews->count() > 0) {
                $totalReviews = $reviews->count();
                $sumRatings = $reviews->sum('rating');
                $averageRating = round($sumRatings / $totalReviews, 1);
            }
        }

        return [
            'total_products' => $totalProducts,
            'total_stock' => $totalStock,
            'total_orders' => (int) $ordersCount,
            'total_sales' => (float) $totalSales,
            'average_rating' => $averageRating,
            'total_reviews' => $totalReviews,
            'pending_orders' => $counters['pending_orders'],
            'sales_count' => $counters['sales_count'],
            'items_sold' => $counters['items_sold'],
            'total_visits' => $counters['visits'],
            'unique_visitors' => $counters['unique_visitors'],
            'total_product_views' => $counters['product_views'],
            'total_contacts' => $counters['contacts'],
            'visits_last_7_days' => $counters['visits_last_7_days'],
        ];
    }

    /** L'emplacement envoyé diffère-t-il de celui enregistré (position ou adresse) ? */
    private function locationChanged(Shop $shop, array $validated): bool
    {
        foreach (['shop_latitude' => 'latitude', 'shop_longitude' => 'longitude'] as $field => $column) {
            if (isset($validated[$field]) && abs((float) $validated[$field] - (float) $shop->{$column}) > 0.00001) {
                return true;
            }
        }

        return isset($validated['shop_address'])
            && trim((string) $validated['shop_address']) !== trim((string) $shop->address);
    }

    /**
     * Demande de changement d'emplacement : la boutique ne bouge qu'une fois la
     * demande validée par l'admin. Une seule demande en attente : la renvoyer la
     * remplace.
     *
     * POST /v1/vendor/shop/location-requests
     */
    public function storeLocationRequest(Request $request)
    {
        $user = $request->user();
        if (! $user->hasAnyRole(['vendeur', 'vendor'])) {
            return response()->json(['success' => false, 'message' => __('shops.not_a_vendor')], 403);
        }
        $shop = $user->primaryShop;
        if (! $shop) {
            return response()->json(['success' => false, 'message' => __('shops.no_shop_found')], 404);
        }

        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'address' => 'required|string|max:255',
            'city' => 'nullable|string|max:120',
            'country' => 'nullable|string|max:120',
            'reason' => 'nullable|string|max:500',
        ]);

        $locationRequest = ShopLocationRequest::updateOrCreate(
            ['shop_id' => $shop->id, 'status' => 'pending'],
            $validated + ['vendor_id' => $user->id],
        );

        Log::info('[VENDOR-LOCATION-REQUEST] Demande de changement d\'emplacement', [
            'shop_id' => $shop->id,
            'request_id' => $locationRequest->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => __('shops.location_request_sent'),
            'request' => $this->formatLocationRequest($locationRequest->load('reviewer')),
        ], 201);
    }

    private function formatLocationRequest(ShopLocationRequest $request): array
    {
        return [
            'id' => $request->id,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'address' => $request->address,
            'city' => $request->city,
            'country' => $request->country,
            'reason' => $request->reason,
            'status' => $request->status,
            'rejection_reason' => $request->rejection_reason,
            'reviewed_by' => $request->reviewer ? [
                'id' => $request->reviewer->id,
                'name' => $request->reviewer->first_name.' '.$request->reviewer->last_name,
            ] : null,
            'reviewed_at' => $request->reviewed_at?->toIso8601String(),
            'created_at' => $request->created_at->toIso8601String(),
        ];
    }

    /**
     * Get vendor's location change requests
     */
    public function getLocationRequests(Request $request)
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['vendeur', 'vendor'])) {
            return response()->json([
                'success' => false,
                'message' => __('shops.not_a_vendor'),
            ], 403);
        }

        $shop = $user->primaryShop;

        if (! $shop) {
            return response()->json([
                'success' => false,
                'message' => __('shops.no_shop_found'),
            ], 404);
        }

        // Get all location requests for this shop
        $requests = ShopLocationRequest::where('shop_id', $shop->id)
            ->with('reviewer')
            ->latest()
            ->get()
            ->map(fn (ShopLocationRequest $request) => $this->formatLocationRequest($request));

        return response()->json([
            'success' => true,
            'requests' => $requests,
            'pending_count' => ShopLocationRequest::where('shop_id', $shop->id)->pending()->count(),
        ]);
    }

    /**
     * Get vendor package information
     */
    private function getVendorPackageInfo($user): array
    {
        $vendorPackage = $user->vendorPackages()->active()->first();

        if (! $vendorPackage) {
            return [
                'has_package' => false,
                'is_unlimited_storage' => false,
                'storage_total_mb' => 0,
                'storage_used_mb' => 0,
                'storage_remaining_mb' => 0,
                'storage_total_gb' => 0.0,
                'storage_used_gb' => 0.0,
                'storage_remaining_gb' => 0.0,
                'expires_at' => null,
                'is_active' => false,
            ];
        }

        return [
            'has_package' => true,
            'is_unlimited_storage' => (bool) $vendorPackage->is_unlimited_storage,
            'storage_total_mb' => (float) $vendorPackage->storage_total_mb,
            'storage_used_mb' => (float) $vendorPackage->storage_used_mb,
            'storage_remaining_mb' => (float) $vendorPackage->storage_remaining_mb,
            'storage_total_gb' => round($vendorPackage->storage_total_mb / 1024, 2),
            'storage_used_gb' => round($vendorPackage->storage_used_mb / 1024, 2),
            'storage_remaining_gb' => round($vendorPackage->storage_remaining_mb / 1024, 2),
            'expires_at' => $vendorPackage->expires_at?->toIso8601String(),
            'is_active' => $vendorPackage->isActive(),
            'package_name' => $vendorPackage->custom_name ?? $vendorPackage->package?->name,
        ];
    }
}
