<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\ProductVideo;
use App\Services\SafeUpload;
use App\Support\Translation\ContentLocale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Publicités de l'app (anciennement « Bannières ») : affiche ou vidéo,
 * emplacement accueil / Immobilier, dates, destination, pop-up.
 */
class BannerController extends Controller
{
    public function index(Request $request)
    {
        $now = now();

        $banners = Banner::with('video')
            ->when($request->filled('placement'), fn ($q) => $q->where('placement', $request->string('placement')))
            ->when($request->input('status') === 'live', fn ($q) => $q->live())
            ->when($request->input('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->input('status') === 'scheduled', fn ($q) => $q->where('is_active', true)->where('starts_at', '>', $now))
            ->when($request->input('status') === 'ended', fn ($q) => $q->where('is_active', true)->where('ends_at', '<=', $now))
            ->ordered()
            ->paginate(15);

        return view('admin.banners.index', compact('banners'));
    }

    public function create()
    {
        return view('admin.banners.create');
    }

    public function store(Request $request)
    {
        $banner = new Banner;
        $validated = $this->validated($request, $banner);

        return $this->save($request, $banner, $validated, 'Publicité créée.');
    }

    /** L'ancienne page de détail est remplacée par le formulaire. */
    public function show(Banner $banner)
    {
        return redirect()->route('admin.banners.edit', $banner);
    }

    public function edit(Banner $banner)
    {
        $banner->load('video');
        $targetLabel = $this->targetLabel($banner->target_type, $banner->target_id);

        return view('admin.banners.edit', compact('banner', 'targetLabel'));
    }

    public function update(Request $request, Banner $banner)
    {
        $validated = $this->validated($request, $banner);

        return $this->save($request, $banner, $validated, 'Publicité mise à jour.');
    }

    public function destroy(Banner $banner)
    {
        try {
            $image = $banner->image_path;
            $banner->delete(); // emporte sa vidéo (voir Banner::booted)
            if ($image) {
                SafeUpload::delete($image);
            }

            return redirect()->route('admin.banners.index')->with('success', 'Publicité supprimée.');
        } catch (\Exception $e) {
            report($e);

            return back()->with('error', 'L’action n’a pas pu être enregistrée. Réessayez plus tard.');
        }
    }

    public function toggleStatus(Banner $banner)
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', $banner->is_active ? 'Publicité activée.' : 'Publicité désactivée.');
    }

    /**
     * Recherche d'une destination pour le formulaire.
     * GET /admin/banners/targets?type=product&q=…
     */
    public function targets(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(Banner::TARGETS_WITH_ID)],
            'q' => 'required|string|max:100',
        ]);
        $q = trim($data['q']);
        $id = ctype_digit($q) ? (int) $q : null;
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';

        // Seules les fiches que l'app sait ouvrir sont proposées (produit commandable, annonce publiée…).
        $column = $data['type'] === 'immo_listing' ? 'title' : 'name';
        $items = Banner::targetQuery($data['type'])
            ->where(fn ($w) => $w->whereRaw("LOWER({$column}) LIKE ?", [mb_strtolower($like)])
                ->when($data['type'] === 'immo_listing', fn ($w) => $w->orWhereRaw('LOWER(reference) LIKE ?', [mb_strtolower($like)]))
                ->when($id, fn ($w) => $w->orWhere('id', $id)))
            ->when($data['type'] === 'product', fn ($q) => $q->with('shop:id,name'))
            ->orderBy('id', 'desc')
            ->limit(15)
            ->get()
            ->map(fn ($m) => ['id' => $m->id, 'label' => $this->describeTarget($data['type'], $m)]);

        return response()->json(['items' => $items]);
    }

    private function validated(Request $request, Banner $banner): array
    {
        $isVideo = $request->input('media_type') === Banner::MEDIA_VIDEO;

        $validated = $request->validate([
            'media_type' => ['required', Rule::in([Banner::MEDIA_IMAGE, Banner::MEDIA_VIDEO])],
            'image' => [
                Rule::requiredIf(! $isVideo && ! $banner->image_path),
                'nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:5120',
            ],
            'video_id' => ['nullable', 'integer'],
            'remove_video' => ['nullable', 'boolean'],
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
            'cta_label' => 'nullable|string|max:40',
            'placement' => ['required', Rule::in(array_keys(Banner::PLACEMENTS))],
            'show_popup' => 'nullable|boolean',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'target_type' => ['required', Rule::in(array_keys(Banner::TARGETS))],
            'target_id' => [Rule::requiredIf(in_array($request->input('target_type'), Banner::TARGETS_WITH_ID, true)), 'nullable', 'integer'],
            'link' => [Rule::requiredIf($request->input('target_type') === 'url'), 'nullable', 'url', 'max:500'],
            'position' => 'required|integer|min:0',
            'is_active' => 'nullable|boolean',
        ] + ContentLocale::rules([
            'title' => 'string|max:255',
            'description' => 'string|max:500',
            'cta_label' => 'string|max:40',
        ]), [
            'image.required' => 'Choisissez l’affiche de la publicité.',
            'ends_at.after' => 'La fin doit être après le début.',
            'target_id.required' => 'Choisissez la fiche à ouvrir dans la liste.',
            'link.required' => 'Saisissez le lien à ouvrir.',
        ]);

        if (in_array($validated['target_type'], Banner::TARGETS_WITH_ID, true)
            && $this->targetLabel($validated['target_type'], $validated['target_id']) === null) {
            throw ValidationException::withMessages(['target_id' => match ($validated['target_type']) {
                'product' => 'Ce produit ne peut pas être commandé dans l’app (inactif, boutique non vérifiée ou importé hors gros).',
                'immo_listing' => 'Cette annonce n’est pas publiée dans l’app.',
                default => 'Cette fiche n’est pas visible dans l’app.',
            }]);
        }

        return $validated;
    }

    private function save(Request $request, Banner $banner, array $validated, string $message)
    {
        $isVideo = $validated['media_type'] === Banner::MEDIA_VIDEO;
        // Une vidéo envoyée puis abandonnée pour une affiche reste libre (purgée par product-videos:prune).
        $newVideo = $isVideo ? $this->attachableVideo($request, $banner, $validated['video_id'] ?? null) : null;
        if ($isVideo && ! $newVideo && (! $banner->video_id || $request->boolean('remove_video'))) {
            throw ValidationException::withMessages(['video_id' => 'Envoyez la vidéo de la publicité.']);
        }

        $attributes = collect($validated)->only([
            'media_type', 'title', 'description', 'cta_label', 'placement',
            'starts_at', 'ends_at', 'target_type', 'position',
        ])->all();
        $attributes['show_popup'] = $request->boolean('show_popup');
        $attributes['is_active'] = $request->boolean('is_active');
        $attributes['target_id'] = in_array($validated['target_type'], Banner::TARGETS_WITH_ID, true) ? $validated['target_id'] : null;
        $attributes['link'] = $validated['target_type'] === 'url' ? $validated['link'] : null;

        $oldVideo = $banner->video;
        $dropOldVideo = $oldVideo && (($newVideo && $newVideo->id !== $oldVideo->id) || ! $isVideo || $request->boolean('remove_video'));
        if ($newVideo) {
            $attributes['video_id'] = $newVideo->id;
        } elseif ($dropOldVideo) {
            $attributes['video_id'] = null;
        }

        try {
            DB::transaction(function () use ($request, $banner, $attributes, $validated) {
                SafeUpload::save($banner, $attributes, ['image_path' => [$request->file('image'), 'banners', '']]);
                $banner->syncTranslations($validated['translations'] ?? null);
            });
        } catch (\Exception $e) {
            report($e);

            return back()->withInput()->with('error', 'L’action n’a pas pu être enregistrée. Réessayez plus tard.');
        }

        if ($dropOldVideo) {
            $oldVideo->delete();
        }

        return redirect()->route('admin.banners.index')->with('success', $message);
    }

    /**
     * Vidéo envoyée par morceaux, libre (ni produit ni autre pub) et envoyée
     * par ce compte — ou déjà celle de la pub. L'admin peut rattacher toute
     * vidéo libre.
     */
    private function attachableVideo(Request $request, Banner $banner, ?int $videoId): ?ProductVideo
    {
        if (! $videoId) {
            return null;
        }
        if ($videoId === $banner->video_id) {
            return $banner->video;
        }

        $video = ProductVideo::whereKey($videoId)
            ->whereNull('product_id')
            ->whereDoesntHave('banner')
            ->when(! $request->user()->isAdmin(), fn ($q) => $q->where('uploaded_by', $request->user()->id))
            ->first();

        if (! $video) {
            throw ValidationException::withMessages(['video_id' => 'Cette vidéo n’est pas disponible. Envoyez-la à nouveau.']);
        }
        if ($video->status === ProductVideo::FAILED) {
            throw ValidationException::withMessages(['video_id' => $video->error ?: 'La vidéo n’a pas pu être préparée.']);
        }

        return $video;
    }

    /** Libellé de la destination si elle s'ouvre dans l'app, sinon null. */
    private function targetLabel(?string $type, ?int $id): ?string
    {
        $model = $id && $type ? Banner::targetQuery($type)?->find($id) : null;

        return $model ? $this->describeTarget($type, $model) : null;
    }

    /** « #12 · Robe wax — Boutique Awa · 15 000 FCFA », « #4 · TER-0004 · Terrain Kribi ». */
    private function describeTarget(string $type, $model): string
    {
        $parts = match ($type) {
            'product' => [
                $model->name,
                $model->shop?->name,
                $model->price !== null ? number_format((float) $model->price, 0, ',', ' ').' '.($model->currency ?: 'FCFA') : null,
            ],
            'immo_listing' => [$model->reference, $model->title],
            default => [$model->name],
        };

        return "#{$model->id} · ".implode(' · ', array_filter($parts, fn ($p) => $p !== null && $p !== ''));
    }
}
