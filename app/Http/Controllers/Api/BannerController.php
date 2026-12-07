<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Publicités servies à l'app.
 *
 * Sans `placement`, la route garde son ancien comportement (carrousel de
 * l'accueil) pour les versions de l'app déjà installées.
 */
class BannerController extends Controller
{
    /**
     * GET /api/banners?placement=home_carousel|home_feed|immo_top|immo_feed
     * GET /api/banners?popup=1  → la pop-up d'ouverture (au plus une)
     */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'placement' => ['nullable', Rule::in(array_keys(Banner::PLACEMENTS))],
            'popup' => 'nullable|boolean',
        ]);

        $query = Banner::live()->with('video');

        if ($request->boolean('popup')) {
            $query->where('show_popup', true);
        } else {
            $query->where('placement', $data['placement'] ?? 'home_carousel');
        }

        // Position 0 = « non définie » : après les positions choisies.
        $banners = $query
            ->orderByRaw('CASE WHEN position = 0 THEN 1 ELSE 0 END')
            ->orderBy('position')
            ->orderByDesc('created_at')
            ->get()
            // Produit plus commandable, annonce retirée… : la pub n'est plus servie.
            ->filter(fn (Banner $banner) => $banner->targetAvailable())
            ->map(fn (Banner $banner) => $banner->toApi())
            ->filter()
            ->values();

        if ($request->boolean('popup')) {
            $banners = $banners->take(1)->values();
        }

        return response()->json([
            'success' => true,
            'banners' => $banners,
        ]);
    }

    /**
     * POST /api/banners/{banner}/impression | /click
     * L'app n'envoie qu'une vue par pub et par session : pas de dédoublonnage ici.
     */
    public function track(Banner $banner, string $event): JsonResponse
    {
        $banner->increment($event === 'click' ? 'clicks_count' : 'impressions_count');

        return response()->json(['success' => true]);
    }
}
