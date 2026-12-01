<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Page publique « Télécharger ASSO » à partager à ses proches : présente
 * l'application et ses services, puis mène au magasin où créer son compte.
 *
 * `?go` garde le comportement de l'ancienne page : sur téléphone, envoi direct
 * vers le magasin sans afficher la présentation.
 */
class DownloadPageController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $agent = (string) $request->userAgent();
        $platform = match (true) {
            (bool) preg_match('/android/i', $agent) => 'android',
            (bool) preg_match('/iphone|ipad|ipod/i', $agent) => 'ios',
            default => 'desktop',
        };

        $androidStore = (string) config('app.android_store_url');
        $iosStore = (string) config('app.ios_store_url');

        if ($request->has('go') && $platform !== 'desktop') {
            return redirect()->away($platform === 'ios' ? $iosStore : $androidStore);
        }

        $host = $request->getHost();

        return response()
            ->view('public.download', [
                'platform' => $platform,
                'androidStoreUrl' => $androidStore,
                'iosStoreUrl' => $iosStore,
                'iosAppId' => config('app.ios_app_id'),
                'pageUrl' => route('download'),
                'shareBase' => url('/'),
                // Ouvre l'application sans viser d'écran : le service de liens de
                // l'app ignore les chemins qu'il ne connaît pas.
                'openAppUrl' => match ($platform) {
                    // Sans adresse : l'écran de lancement ne déclare aucune donnée,
                    // un intent qui en porte une ne le trouverait pas.
                    'android' => 'intent:#Intent;package='.config('app.android_package')
                        .';action=android.intent.action.MAIN;category=android.intent.category.LAUNCHER'
                        .';S.browser_fallback_url='.rawurlencode($androidStore).';end',
                    'ios' => config('app.mobile_scheme')."://{$host}/",
                    default => null,
                },
            ])
            ->header('Cache-Control', 'public, max-age=600')
            ->header('Vary', 'User-Agent')
            ->header('X-Frame-Options', 'DENY');
    }
}
