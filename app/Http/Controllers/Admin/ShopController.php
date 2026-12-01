<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\ShopLocationRequest;
use App\Models\User;
use App\Services\FCMService;
use App\Services\SafeUpload;
use App\Support\AssoScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ShopController extends Controller
{
    /**
     * Display a listing of shops
     */
    public function index(Request $request)
    {
        $query = Shop::with(['user', 'products', 'locationRequests' => function ($q) {
            $q->where('status', 'pending')->latest();
        }]);

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // User filter
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Boutiques qui attendent la validation d'un changement d'emplacement.
        if ($request->input('location_request') === 'pending') {
            $query->whereHas('locationRequests', fn ($q) => $q->where('status', 'pending'));
        }

        $shops = $query->latest()->paginate(15)->withQueryString();
        $users = $this->ownerChoices();

        return view('admin.shops.index', compact('shops', 'users'));
    }

    /**
     * Show the form for creating a new shop
     */
    public function create()
    {
        $users = $this->ownerChoices();

        return view('admin.shops.create', compact('users'));
    }

    /**
     * Store a newly created shop
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id', ...$this->ownerRule()],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'shop_link' => 'nullable|url',
            'address' => 'required|string',
            'latitude' => ['required', 'numeric', 'between:-90,90', Shop::placedRule('longitude')],
            'longitude' => 'required|numeric|between:-180,180',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'cover' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'categories' => 'nullable|array',
            'categories.*' => 'string',
        ], Shop::locationMessages());

        $validated['slug'] = Str::slug($validated['name']).'-'.time();

        // Créée par l'équipe, la boutique n'a pas à attendre sa validation : sans
        // cela, ses produits resteraient masqués du catalogue.
        $validated['status'] = 'active';
        $validated['verified_at'] = now();
        $validated['verified_by'] = auth()->id();

        unset($validated['logo'], $validated['cover']);
        $shop = new Shop;
        SafeUpload::save($shop, $validated, [
            'logo' => [$request->file('logo'), 'shops', 'storage/'],
            'cover' => [$request->file('cover'), 'shops/covers', ''],
        ]);

        return redirect()->route('admin.shops.index')
            ->with('success', 'Boutique créée avec succès!');
    }

    /**
     * Display the specified shop
     */
    public function show(Shop $shop)
    {
        $shop->load(['user', 'products', 'locationRequests' => function ($q) {
            $q->latest();
        }]);
        $statistics = app(\App\Services\ShopStatisticsService::class)->quickCounters($shop);

        return view('admin.shops.show', compact('shop', 'statistics'));
    }

    /**
     * Livraison gratuite sur toute la boutique (financée par le vendeur). Les
     * produits réglés un à un gardent leur choix.
     */
    public function toggleFreeDelivery(Shop $shop)
    {
        $shop->update(['free_delivery' => ! $shop->free_delivery]);

        return back()->with('success', $shop->free_delivery
            ? 'Livraison gratuite activée sur toute la boutique.'
            : 'Livraison gratuite désactivée sur la boutique.');
    }

    /**
     * Show the form for editing the specified shop
     */
    public function edit(Shop $shop)
    {
        $shop->load('verifier', 'rejector', 'user', 'products');
        $users = $this->ownerChoices();
        // Catégories proposées : celles du catalogue, plus celles déjà sur la boutique.
        $categories = \App\Models\Category::orderBy('name')->pluck('name')
            ->merge($shop->categories ?? [])->unique()->values();

        return view('admin.shops.edit', compact('shop', 'users', 'categories'));
    }

    /**
     * Update the specified shop
     */
    public function update(Request $request, Shop $shop)
    {
        Log::info('[ADMIN-SHOP-UPDATE] Starting shop update', [
            'shop_id' => $shop->id,
            'shop_name' => $shop->name,
            'admin_id' => auth()->id(),
            'request_data' => $request->except(['logo', 'cover']),
        ]);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id', ...$this->ownerRule()],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'shop_link' => 'nullable|url',
            'address' => 'required|string',
            'city' => 'nullable|string|max:120',
            'country' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'latitude' => ['required', 'numeric', 'between:-90,90', Shop::placedRule('longitude')],
            'longitude' => 'required|numeric|between:-180,180',
            'status' => 'required|in:active,inactive',
            'free_delivery' => 'nullable|boolean',
            'verification_status' => 'required|in:pending,verified,rejected',
            'rejection_reason' => 'required_if:verification_status,rejected|nullable|string|max:500',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'cover' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'categories' => 'nullable|array',
            'categories.*' => 'string',
        ], Shop::locationMessages());

        Log::info('[ADMIN-SHOP-UPDATE] Validation passed', [
            'validated_fields' => array_keys($validated),
        ]);

        // Toutes les cases décochées : le formulaire n'envoie rien, la boutique n'a plus de catégorie.
        $validated['categories'] = array_values(array_filter($validated['categories'] ?? []));
        $validated['free_delivery'] = $request->boolean('free_delivery');

        // Ville / pays laissés vides : déduits de l'adresse, comme à l'approbation d'un emplacement.
        if (! empty($validated['address']) && (blank($validated['city'] ?? null) || blank($validated['country'] ?? null))) {
            [$city, $country] = \App\Support\LocationFormatter::parse($validated['address']);
            $validated['city'] = ($validated['city'] ?? null) ?: $city;
            $validated['country'] = ($validated['country'] ?? null) ?: $country;
        }

        // Update slug only if name changed
        if ($shop->name !== $validated['name']) {
            $validated['slug'] = Str::slug($validated['name']).'-'.time();
        }

        unset($validated['logo'], $validated['cover']);

        // Handle verification status
        $previousStatus = $shop->verified_at ? 'verified' : ($shop->rejected_at ? 'rejected' : 'pending');

        Log::info('[ADMIN-SHOP-UPDATE] Handling verification status', [
            'previous_status' => $previousStatus,
            'new_status' => $validated['verification_status'],
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        switch ($validated['verification_status']) {
            case 'verified':
                // Déjà vérifiée : on garde la date et l'auteur de la vérification d'origine.
                $validated['verified_at'] = $previousStatus === 'verified' ? $shop->verified_at : now();
                $validated['verified_by'] = $previousStatus === 'verified' ? $shop->verified_by : auth()->id();
                $validated['rejected_at'] = null;
                $validated['rejected_by'] = null;
                $validated['rejection_reason'] = null;

                Log::info('[ADMIN-SHOP-UPDATE] Shop verified', [
                    'shop_id' => $shop->id,
                    'verified_by' => auth()->id(),
                    'verified_at' => now(),
                ]);
                break;

            case 'rejected':
                $validated['rejected_at'] = $previousStatus === 'rejected' ? $shop->rejected_at : now();
                $validated['rejected_by'] = $previousStatus === 'rejected' ? $shop->rejected_by : auth()->id();
                $validated['verified_at'] = null;
                $validated['verified_by'] = null;

                Log::warning('[ADMIN-SHOP-UPDATE] Shop rejected', [
                    'shop_id' => $shop->id,
                    'rejected_by' => auth()->id(),
                    'rejected_at' => now(),
                    'reason' => $validated['rejection_reason'],
                ]);
                break;

            case 'pending':
            default:
                $validated['verified_at'] = null;
                $validated['verified_by'] = null;
                $validated['rejected_at'] = null;
                $validated['rejected_by'] = null;
                $validated['rejection_reason'] = null;

                Log::info('[ADMIN-SHOP-UPDATE] Shop status set to pending', [
                    'shop_id' => $shop->id,
                ]);
                break;
        }

        // Remove verification_status from validated array as it's not a database field
        unset($validated['verification_status']);

        // « Retirer la couverture » sans nouvel envoi : le fichier part après l'enregistrement.
        $coverToDelete = null;
        if ($request->boolean('remove_cover') && ! $request->hasFile('cover') && $shop->cover) {
            $coverToDelete = $shop->cover;
            $validated['cover'] = null;
        }

        try {
            SafeUpload::save($shop, $validated, [
                'logo' => [$request->file('logo'), 'shops', 'storage/'],
                'cover' => [$request->file('cover'), 'shops/covers', ''],
            ]);
            if ($coverToDelete) {
                SafeUpload::delete($coverToDelete);
            }

            Log::info('[ADMIN-SHOP-UPDATE] Shop updated successfully', [
                'shop_id' => $shop->id,
                'updated_fields' => array_keys($validated),
            ]);

            return redirect()->route('admin.shops.show', $shop)
                ->with('success', 'Boutique mise à jour avec succès!');
        } catch (\Exception $e) {
            Log::error('[ADMIN-SHOP-UPDATE] Failed to update shop', [
                'shop_id' => $shop->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'La boutique n’a pas pu être enregistrée. Réessayez plus tard.');
        }
    }

    /**
     * Remove the specified shop
     */
    public function destroy(Shop $shop)
    {
        // Delete logo if exists
        if ($shop->logo && file_exists(public_path($shop->logo))) {
            unlink(public_path($shop->logo));
        }

        $shop->delete();

        return redirect()->route('admin.shops.index')
            ->with('success', 'Boutique supprimée avec succès!');
    }

    /**
     * Approve a location change request
     */
    public function approveLocationRequest(Shop $shop, ShopLocationRequest $request)
    {
        try {
            Log::info('[ADMIN-LOCATION-REQUEST-APPROVE] Starting approval', [
                'shop_id' => $shop->id,
                'request_id' => $request->id,
                'old_lat' => $shop->latitude,
                'old_lng' => $shop->longitude,
                'new_lat' => $request->latitude,
                'new_lng' => $request->longitude,
            ]);

            // Update shop location
            $shop->update(array_filter([
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                // L'adresse demandée accompagne désormais le nouveau point GPS.
                'address' => $request->address ?: null,
            ], fn ($value) => $value !== null));
            if ($request->address) {
                // Ville et pays lus sur la carte par l'app, sinon déduits de l'adresse.
                [$city, $country] = \App\Support\LocationFormatter::parse($request->address);
                $shop->update(['city' => $request->city ?: $city, 'country' => $request->country ?: $country]);
            }

            // Update request status
            $request->update([
                'status' => 'approved',
                'reviewed_at' => now(),
                'reviewed_by' => auth()->id(),
            ]);

            // Send FCM notification to vendor
            $fcmService = app(FCMService::class);
            $vendor = $shop->user;

            if ($vendor) {
                $fcmService->sendToUser(
                    $vendor,  // Pass the User object, not the ID
                    $vendor->localized('notifications.location_request_approved.title'),
                    $vendor->localized('notifications.location_request_approved.body', ['shop' => $shop->name]),
                    [
                        'type' => 'location_request_approved',
                        'shop_id' => $shop->id,
                        'request_id' => $request->id,
                        'new_latitude' => $request->latitude,
                        'new_longitude' => $request->longitude,
                    ]
                );

                Log::info('[ADMIN-LOCATION-REQUEST-APPROVE] FCM notification sent', [
                    'vendor_id' => $vendor->id,
                    'shop_id' => $shop->id,
                ]);
            }

            Log::info('[ADMIN-LOCATION-REQUEST-APPROVE] Approval successful');

            return redirect()->route('admin.shops.show', $shop)
                ->with('success', 'Demande de changement de localisation approuvée avec succès! Le vendeur a été notifié.');
        } catch (\Exception $e) {
            Log::error('[ADMIN-LOCATION-REQUEST-APPROVE] Error approving location request', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->with('error', 'Erreur lors de l\'approbation de la demande: '.$e->getMessage());
        }
    }

    /**
     * Reject a location change request
     */
    public function rejectLocationRequest(Shop $shop, ShopLocationRequest $request)
    {
        $reason = request()->validate(['rejection_reason' => 'required|string|max:500'])['rejection_reason'];

        try {
            Log::info('[ADMIN-LOCATION-REQUEST-REJECT] Starting rejection', [
                'shop_id' => $shop->id,
                'request_id' => $request->id,
            ]);

            // Update request status
            $request->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'reviewed_at' => now(),
                'reviewed_by' => auth()->id(),
            ]);

            // Send FCM notification to vendor
            $fcmService = app(FCMService::class);
            $vendor = $shop->user;

            if ($vendor) {
                $fcmService->sendToUser(
                    $vendor,  // Pass the User object, not the ID
                    $vendor->localized('notifications.location_request_rejected.title'),
                    $vendor->localized('notifications.location_request_rejected.body', ['shop' => $shop->name, 'reason' => $reason]),
                    [
                        'type' => 'location_request_rejected',
                        'shop_id' => $shop->id,
                        'request_id' => $request->id,
                    ]
                );

                Log::info('[ADMIN-LOCATION-REQUEST-REJECT] FCM notification sent', [
                    'vendor_id' => $vendor->id,
                    'shop_id' => $shop->id,
                ]);
            }

            Log::info('[ADMIN-LOCATION-REQUEST-REJECT] Rejection successful');

            return redirect()->route('admin.shops.show', $shop)
                ->with('success', 'Demande de changement de localisation rejetée. Le vendeur a été notifié.');
        } catch (\Exception $e) {
            Log::error('[ADMIN-LOCATION-REQUEST-REJECT] Error rejecting location request', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->with('error', 'Erreur lors du rejet de la demande: '.$e->getMessage());
        }
    }

    /** Propriétaires proposés : un gestionnaire ne voit que le compte des boutiques ASSO. */
    private function ownerChoices()
    {
        return User::query()
            ->when(AssoScope::active(), fn ($q) => $q->whereKey(AssoScope::ownerId()))
            ->orderBy('first_name')
            ->get();
    }

    /** Un gestionnaire ne crée ni ne réattribue de boutique hors du compte ASSO. */
    private function ownerRule(): array
    {
        return AssoScope::active() ? [Rule::in([AssoScope::ownerId()])] : [];
    }
}
