<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductVideo;
use App\Services\ProductVideoUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Envoi asynchrone des vidéos produits depuis le formulaire admin
 * (voir ProductVideoUploadService, partagé avec l'app vendeur).
 */
class ProductVideoController extends Controller
{
    /**
     * Reçoit un morceau ; au dernier, assemble le fichier et lance le traitement.
     * POST /admin/product-videos/chunks
     */
    public function chunk(Request $request, ProductVideoUploadService $uploads): JsonResponse
    {
        $result = $uploads->receiveChunk($request);

        if (! $result['complete']) {
            return response()->json(['success' => true] + $result);
        }

        return response()->json([
            'success' => true,
            'complete' => true,
            'video' => $this->present($result['video']),
        ], 201);
    }

    /**
     * État du traitement, interrogé par le formulaire jusqu'à « prête ».
     * GET /admin/product-videos/{video}
     */
    public function show(ProductVideo $video): JsonResponse
    {
        $this->authorizeVideo($video);

        return response()->json(['success' => true, 'video' => $this->present($video)]);
    }

    /**
     * Retire une vidéo (annulation depuis le formulaire, ou remplacement).
     * DELETE /admin/product-videos/{video}
     */
    public function destroy(ProductVideo $video): JsonResponse
    {
        $this->authorizeVideo($video, true);
        $video->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Fichiers de la vidéo pour l'aperçu admin, avant même que le produit existe.
     * GET /admin/product-videos/{video}/media/{kind}
     */
    public function media(ProductVideo $video, string $kind)
    {
        $this->authorizeVideo($video);
        $path = $video->absolutePath($kind);
        abort_unless($path, 404);

        return response()->file($path, ['Cache-Control' => 'private, max-age=300']);
    }

    private function present(ProductVideo $video): array
    {
        $ready = $video->isReady();

        return [
            'id' => $video->id,
            'status' => $video->status,
            'error' => $video->error,
            'duration' => $video->duration,
            'width' => $video->width,
            'height' => $video->height,
            'size_bytes' => $video->size_bytes,
            'poster_url' => $video->poster_path
                ? route('admin.product-videos.media', [$video, 'poster'])
                : null,
            'video_url' => $ready ? route('admin.product-videos.media', [$video, 'video']) : null,
        ];
    }

    private function authorizeVideo(ProductVideo $video, bool $write = false): void
    {
        $user = request()->user();
        if ($user->isAdmin()) {
            return;
        }
        if ($video->product_id === null) {
            // Vidéo d'une publicité : visible et modifiable par qui gère les publicités.
            if ($video->banner()->exists() && $user->canAccessAdminRoute('admin.banners.update')) {
                return;
            }
            abort_unless((int) $video->uploaded_by === $user->id, 404);

            return;
        }
        abort_unless(\App\Models\Product::whereKey($video->product_id)->exists(), 404);
        if ($write) {
            abort_unless($user->canAccessAdminRoute('admin.products.update'), 403);
        }
    }
}
