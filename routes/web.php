<?php

use App\Http\Controllers\Admin\AffiliateController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CategorySettingsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DatabaseController;
use App\Http\Controllers\Admin\DelivererController;
use App\Http\Controllers\Admin\DelivererSyncManagementController;
use App\Http\Controllers\Admin\DiaspoOfferController;
use App\Http\Controllers\Admin\DiaspoVerificationController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\ExchangeController;
use App\Http\Controllers\Admin\FcmTokenController;
use App\Http\Controllers\Admin\GuideController;
use App\Http\Controllers\Admin\ImportCountryController;
use App\Http\Controllers\Admin\ImportShippingOptionController;
use App\Http\Controllers\Admin\LegalPageController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\Admin\MapController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\OtpBypassController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\PreferenceController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SalesAgentController;
use App\Http\Controllers\Admin\SalesCommissionController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShopController;
use App\Http\Controllers\Admin\SupportController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VaultController;
use App\Http\Controllers\PublicShareController;
use Illuminate\Support\Facades\Route;

// Redirect root to admin login
Route::get('/', function () {
    return redirect()->route('admin.login');
});

// Liens partagés d'un produit et d'une boutique.
//
// Sur un appareil où l'application est installée et associée au domaine, le
// système l'ouvre directement et ces routes ne sont pas atteintes. Ailleurs,
// elles affichent la vitrine.
//
// Ni `/p` ni `/b` ne figurent dans le manifest des versions Android déjà
// installées, qui réclament `/produit` et plantent à froid sur un lien remis par
// le système (Flutter le prenait pour une route). `/produit` reste donc hors des
// fichiers d'association et renvoie simplement vers la vitrine.
//
// Sans session : les robots d'aperçu de lien en créeraient une à chaque passage.
Route::middleware('throttle:300,1')->withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
])->group(function () {
    Route::get('/p/{id}', [PublicShareController::class, 'product'])->name('share.product')->where('id', '[0-9]{1,18}');
    Route::get('/b/{id}', [PublicShareController::class, 'shop'])->name('share.shop')->where('id', '[0-9]{1,18}');
    Route::permanentRedirect('/produit/{id}', '/p/{id}')->where('id', '[0-9]{1,18}');
    // Lien d'invitation : https://<domaine>/app. Déclaré à l'application comme
    // /p et /b : l'application installée s'ouvre, sinon cette page s'affiche.
    Route::get('/app', \App\Http\Controllers\DownloadPageController::class)->name('download');
    Route::permanentRedirect('/telecharger', '/app');
    Route::permanentRedirect('/inscription', '/app');
});

// Espace vendeur web. Le dossier public/vendor ne doit pas exister : le serveur
// web répondrait 403 à cette adresse avant d'atteindre Laravel.
Route::get('/vendor', [\App\Http\Controllers\VendorWebController::class, 'show'])
    ->name('vendor.web')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ]);

// Servis par Laravel : leur contenu suit les interrupteurs du back-office.
Route::get('/.well-known/assetlinks.json', [PublicShareController::class, 'assetLinks']);
Route::get('/.well-known/apple-app-site-association', [PublicShareController::class, 'appleAssociation']);

// Pages de retour des paiements par redirection (PayPal, Stripe Checkout).
// La WebView mobile intercepte ces URLs pour clôturer le parcours ; la confirmation
// réelle du paiement se fait côté serveur (webhook + polling), pas sur ces pages.
// Pages légales publiques (CGU, CGV, confidentialité…), lues aussi par l'application.
Route::get('/legal/{slug}', [\App\Http\Controllers\PublicLegalPageController::class, 'show'])->name('legal.show');

Route::get('/payment/success', function () {
    return response('<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Paiement effectué</title></head><body style="font-family:sans-serif;text-align:center;padding:40px"><h2>Paiement effectué</h2><p>Vous pouvez fermer cette page et revenir à l\'application.</p></body></html>');
})->name('payment.success');

Route::get('/payment/cancel', function () {
    return response('<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Paiement annulé</title></head><body style="font-family:sans-serif;text-align:center;padding:40px"><h2>Paiement annulé</h2><p>Vous pouvez fermer cette page et revenir à l\'application.</p></body></html>');
})->name('payment.cancel');

// Retour de la page d'inscription Stripe Connect (compte de virement IBAN du vendeur).
Route::get('/stripe/connect/return', [\App\Http\Controllers\Api\StripeConnectController::class, 'returnPage'])
    ->name('stripe.connect.return');
Route::get('/stripe/connect/refresh/{user}', [\App\Http\Controllers\Api\StripeConnectController::class, 'refreshPage'])
    ->whereNumber('user')
    ->middleware('signed')
    ->name('stripe.connect.refresh');

// Default login route (for Laravel authentication redirects)
Route::get('/login', function () {
    return redirect()->route('admin.login');
})->name('login');

// Admin routes
Route::prefix('admin')->name('admin.')->group(function () {
    // Login routes (no guest middleware to avoid redirect loops)
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/gestionnaire/login', [AuthController::class, 'showManagerLogin'])->name('manager.login');
    Route::post('/gestionnaire/login', [AuthController::class, 'managerLogin'])->name('manager.login.submit');

    // Authenticated routes — accès filtré par rôle / permission (config/admin_access.php)
    Route::middleware(['auth', 'backoffice', 'admin.submission'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        // Aide & guide : fiches et captures filtrées selon les accès du compte
        Route::get('/guide', [GuideController::class, 'index'])->name('guide');
        Route::get('/guide/img/{file}', [GuideController::class, 'image'])
            ->where('file', '[A-Za-z0-9_-]+\.(?:webp|png)')->name('guide.image');

        // Gestionnaires du back-office (admin uniquement)
        Route::post('/managers/{manager}/resend-credentials', [\App\Http\Controllers\Admin\ManagerController::class, 'resendCredentials'])->name('managers.resend-credentials');
        Route::resource('managers', \App\Http\Controllers\Admin\ManagerController::class)
            ->parameters(['managers' => 'manager'])
            ->except(['show']);

        // Rubriques et chefs de rubrique (admin uniquement : absentes de admin_access.routes)
        Route::prefix('divisions')->name('divisions.')->controller(\App\Http\Controllers\Admin\DivisionController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{division}', 'show')->name('show');
            Route::get('/{division}/edit', 'edit')->name('edit');
            Route::put('/{division}', 'update')->name('update');
            Route::post('/{division}/heads', 'appoint')->name('heads.store');
            Route::post('/{division}/heads/rate', 'changeRate')->name('heads.rate');
            Route::post('/{division}/heads/end', 'endHead')->name('heads.end');
            Route::post('/{division}/heads/{head}/resend', 'resendCredentials')->name('heads.resend');
        });

        // Espace du chef de rubrique (ses seules données, voir App\Support\DivisionScope)
        Route::prefix('ma-rubrique')->name('division.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\Division\DivisionSpaceController::class, 'dashboard'])->name('dashboard');
            Route::get('/commandes', [\App\Http\Controllers\Admin\Division\DivisionSpaceController::class, 'orders'])->name('orders.index');
            Route::get('/commandes/{order}', [\App\Http\Controllers\Admin\Division\DivisionSpaceController::class, 'order'])->name('orders.show');
            Route::get('/produits', [\App\Http\Controllers\Admin\Division\DivisionSpaceController::class, 'products'])->name('products.index');
            Route::get('/trafic', [\App\Http\Controllers\Admin\Division\DivisionSpaceController::class, 'traffic'])->name('traffic.index');
            Route::get('/litiges', [\App\Http\Controllers\Admin\Division\DivisionSpaceController::class, 'disputes'])->name('disputes.index');
            Route::get('/gains', [\App\Http\Controllers\Admin\Division\DivisionSpaceController::class, 'earnings'])->name('earnings.index');
            Route::prefix('retrait')->name('withdrawal.')->controller(\App\Http\Controllers\Admin\Division\DivisionWithdrawalController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/mobile', 'mobile')->name('mobile');
                Route::post('/bank', 'bank')->name('bank');
                Route::post('/iban', 'iban')->name('iban');
                Route::post('/{withdrawal}/refresh', 'refresh')->name('refresh');
            });
        });

        // Users management
        Route::resource('users', UserController::class);

        // Preferences management
        Route::get('/preferences', [PreferenceController::class, 'index'])->name('preferences.index');

        // Rubrique Immobilier : annonces, terrains des cabinets, bailleurs, réglages.
        Route::prefix('real-estate')->name('real-estate.')->group(function () {
            $c = \App\Http\Controllers\Admin\RealEstate\ListingController::class;
            Route::get('/listings', [$c, 'index'])->name('listings.index');
            Route::get('/listings/create', [$c, 'create'])->name('listings.create');
            Route::post('/listings', [$c, 'store'])->name('listings.store');
            Route::post('/listings/bulk-lands', [$c, 'bulkLands'])->name('listings.bulk-lands');
            Route::delete('/listings', [$c, 'bulkDestroy'])->name('listings.bulk-destroy');
            Route::post('/listings/bulk-archive', [$c, 'bulkArchive'])->name('listings.bulk-archive');
            Route::post('/listings/bulk-publish', [$c, 'bulkPublish'])->name('listings.bulk-publish');
            Route::get('/listings/{listing}', [$c, 'edit'])->name('listings.edit');
            Route::put('/listings/{listing}', [$c, 'update'])->name('listings.update');
            Route::delete('/listings/{listing}', [$c, 'destroy'])->name('listings.destroy');
            Route::post('/listings/{listing}/approve', [$c, 'approve'])->name('listings.approve');
            Route::post('/listings/{listing}/reject', [$c, 'reject'])->name('listings.reject');
            Route::post('/listings/{listing}/featured', [$c, 'toggleFeatured'])->name('listings.featured');
            Route::post('/listings/{listing}/archive', [$c, 'archive'])->name('listings.archive');
            Route::post('/listings/{listing}/reopen', [$c, 'reopen'])->name('listings.reopen');
            Route::post('/listings/{listing}/video', [$c, 'uploadVideo'])->name('listings.video.store');
            Route::delete('/listings/{listing}/media/{media}', [$c, 'destroyMedia'])->name('listings.media.destroy');
            Route::post('/listings/{listing}/media/{media}/cover', [$c, 'coverMedia'])->name('listings.media.cover');

            $cab = \App\Http\Controllers\Admin\RealEstate\CabinetController::class;
            Route::get('/cabinets', [$cab, 'index'])->name('cabinets.index');
            Route::post('/cabinets', [$cab, 'store'])->name('cabinets.store');
            Route::get('/cabinets/{cabinet}', [$cab, 'edit'])->name('cabinets.edit');
            Route::put('/cabinets/{cabinet}', [$cab, 'update'])->name('cabinets.update');
            Route::delete('/cabinets/{cabinet}', [$cab, 'destroy'])->name('cabinets.destroy');

            $v = \App\Http\Controllers\Admin\RealEstate\VerificationController::class;
            Route::get('/landlords', [$v, 'index'])->name('verifications.index');
            Route::get('/landlords/{verification}', [$v, 'show'])->name('verifications.show');
            Route::get('/landlords/{verification}/documents/{field}', [$v, 'document'])->name('verifications.document');
            Route::post('/landlords/{verification}/approve', [$v, 'approve'])->name('verifications.approve');
            Route::post('/landlords/{verification}/reject', [$v, 'reject'])->name('verifications.reject');

            $dc = \App\Http\Controllers\Admin\RealEstate\DisputeController::class;
            Route::get('/disputes', [$dc, 'index'])->name('disputes.index');
            Route::get('/disputes/{dispute}', [$dc, 'show'])->name('disputes.show');
            Route::post('/disputes/{dispute}/decide', [$dc, 'decide'])->name('disputes.decide');
            Route::post('/dispute-reasons', [$dc, 'storeReason'])->name('disputes.reasons.store');
            Route::put('/dispute-reasons/{reason}', [$dc, 'updateReason'])->name('disputes.reasons.update');

            $st = \App\Http\Controllers\Admin\RealEstate\SettingsController::class;
            Route::get('/settings', [$st, 'index'])->name('settings.index');
            Route::put('/settings', [$st, 'update'])->name('settings.update');
            Route::post('/amenities', [$st, 'storeAmenity'])->name('amenities.store');
            Route::put('/amenities/{amenity}', [$st, 'updateAmenity'])->name('amenities.update');
            Route::put('/projects/{project}', [$st, 'updateProject'])->name('projects.update');
        });

        // Bibliothèque — réservée à l'admin (absente de admin_access.routes).
        // Ajout et modification d'un livre : formulaire produit en mode Bibliothèque.
        Route::prefix('library')->name('library.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\Library\OverviewController::class, 'index'])->name('overview');
            Route::get('/books', [\App\Http\Controllers\Admin\Library\BookController::class, 'index'])->name('books.index');

            $imp = \App\Http\Controllers\Admin\Library\ImportController::class;
            Route::get('/import', [$imp, 'create'])->name('import.create');
            Route::post('/import', [$imp, 'store'])->name('import.store');
            Route::get('/import/template', [$imp, 'template'])->name('import.template');

            $sh = \App\Http\Controllers\Admin\Library\ShelfController::class;
            Route::get('/shelves', [$sh, 'index'])->name('shelves.index');
            Route::post('/shelves', [$sh, 'store'])->name('shelves.store');
            Route::put('/shelves/{shelf}', [$sh, 'update'])->name('shelves.update');
            Route::delete('/shelves/{shelf}', [$sh, 'destroy'])->name('shelves.destroy');
            Route::post('/shelves/{shelf}/genres', [$sh, 'storeGenre'])->name('genres.store');
            Route::delete('/genres/{genre}', [$sh, 'destroyGenre'])->name('genres.destroy');
        });

        // P4 — Partenaires logistiques (réglages, conditions, trajets au poids) et expéditions
        Route::prefix('delivery-partners')->name('delivery-partners.')->group(function () {
            Route::post('/{partner}/agencies', [\App\Http\Controllers\Admin\DeliveryAgencyController::class, 'store'])->name('agencies.store');
            Route::put('/{partner}/agencies/{agency}', [\App\Http\Controllers\Admin\DeliveryAgencyController::class, 'update'])->name('agencies.update');
            Route::get('/', [\App\Http\Controllers\Admin\DeliveryPartnerController::class, 'index'])->name('index');
            Route::put('/settings', [\App\Http\Controllers\Admin\DeliveryPartnerController::class, 'updateSettings'])->name('settings');
            Route::post('/', [\App\Http\Controllers\Admin\DeliveryPartnerController::class, 'store'])->name('store');
            Route::get('/{partner}', [\App\Http\Controllers\Admin\DeliveryPartnerController::class, 'edit'])->name('edit');
            Route::put('/{partner}', [\App\Http\Controllers\Admin\DeliveryPartnerController::class, 'update'])->name('update');
            Route::put('/{partner}/network', [\App\Http\Controllers\Admin\DeliveryNetworkController::class, 'update'])->name('network.update');
            Route::put('/{partner}/network/grids/{grid}', [\App\Http\Controllers\Admin\DeliveryNetworkController::class, 'updateGrid'])->name('network.grids.update');
            Route::post('/{partner}/routes', [\App\Http\Controllers\Admin\DeliveryPartnerController::class, 'storeRoute'])->name('routes.store');
            Route::put('/{partner}/routes/{route}', [\App\Http\Controllers\Admin\DeliveryPartnerController::class, 'updateRoute'])->name('routes.update');
            Route::delete('/{partner}/routes/{route}', [\App\Http\Controllers\Admin\DeliveryPartnerController::class, 'destroyRoute'])->name('routes.destroy');
            Route::put('/{partner}/city-grids/{grid}', [\App\Http\Controllers\Admin\DeliveryPartnerController::class, 'updateCityGrid'])->name('city-grids.update');
            Route::post('/{partner}/agencies/{agency}/collection-pricing', [\App\Http\Controllers\Admin\DeliveryAgencyController::class, 'updateCollectionPricing'])->name('agencies.collection-pricing');
            Route::post('/{partner}/city-grids', [\App\Http\Controllers\Admin\DeliveryPartnerController::class, 'storeCityGrid'])->name('city-grids.store');
            Route::delete('/{partner}/city-grids/{grid}', [\App\Http\Controllers\Admin\DeliveryPartnerController::class, 'destroyCityGrid'])->name('city-grids.destroy');
        });
        // Paiement des partenaires (livraison et maritime) : même page que le retrait ASSO.
        Route::prefix('partners/{partner}/payouts')->name('partner-payouts.')->controller(\App\Http\Controllers\Admin\PartnerWithdrawalController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::post('/mobile', 'mobile')->name('mobile');
            Route::post('/bank', 'bank')->name('bank');
            Route::post('/iban', 'iban')->name('iban');
            Route::post('/iban/approve', 'approveIban')->name('iban.approve');
            Route::post('/{withdrawal}/refresh', 'refresh')->name('refresh');
        });
        Route::get('/shipments', [\App\Http\Controllers\Admin\ShipmentController::class, 'index'])->name('shipments.index');
        Route::get('/shipments/{order}', [\App\Http\Controllers\Admin\ShipmentController::class, 'show'])->name('shipments.show');
        Route::post('/shipments/{order}/steps', [\App\Http\Controllers\Admin\ShipmentController::class, 'addStep'])->name('shipments.step');
        // « Prévenir le client » (merci de patienter), voir OrderWaitNoticeController.
        Route::post('/shipments/{order}/wait-notice', [\App\Http\Controllers\Admin\OrderWaitNoticeController::class, 'store'])
            ->defaults('section', 'shipments')->name('shipments.wait-notice');

        Route::post('/shipments/{order}/agency', [\App\Http\Controllers\Admin\DeliveryAgencyController::class, 'assign'])->name('shipments.agency');

        // Commandes en gros (Chine, Dubaï, Turquie → Douala → SOLEX)
        Route::get('/wholesale-orders', [\App\Http\Controllers\Admin\WholesaleOrderController::class, 'index'])->name('wholesale-orders.index');
        Route::get('/wholesale-orders/{order}', [\App\Http\Controllers\Admin\WholesaleOrderController::class, 'show'])->name('wholesale-orders.show');
        // « Prévenir le client » (merci de patienter), voir OrderWaitNoticeController.
        Route::post('/wholesale-orders/{order}/wait-notice', [\App\Http\Controllers\Admin\OrderWaitNoticeController::class, 'store'])
            ->defaults('section', 'wholesale-orders')->name('wholesale-orders.wait-notice');
        Route::post('/wholesale-orders/{order}/confirm', [\App\Http\Controllers\Admin\WholesaleOrderController::class, 'confirm'])->name('wholesale-orders.confirm');
        Route::post('/wholesale-orders/{order}/collect-at-warehouse', [\App\Http\Controllers\Admin\WholesaleOrderController::class, 'collectAtWarehouse'])->name('wholesale-orders.collect-at-warehouse');
        Route::post('/wholesale-orders/{order}/reject', [\App\Http\Controllers\Admin\WholesaleOrderController::class, 'reject'])->name('wholesale-orders.reject');

        // Boutiques ASSO : ASSO confirme ou refuse les commandes de ses boutiques.
        Route::get('/asso-orders', [\App\Http\Controllers\Admin\AssoOrderController::class, 'index'])->name('asso-orders.index');
        Route::get('/asso-orders/{order}', [\App\Http\Controllers\Admin\AssoOrderController::class, 'show'])->name('asso-orders.show');
        // « Prévenir le client » (merci de patienter), voir OrderWaitNoticeController.
        Route::post('/asso-orders/{order}/wait-notice', [\App\Http\Controllers\Admin\OrderWaitNoticeController::class, 'store'])
            ->defaults('section', 'asso-orders')->name('asso-orders.wait-notice');
        Route::post('/asso-orders/{order}/confirm', [\App\Http\Controllers\Admin\AssoOrderController::class, 'confirm'])->name('asso-orders.confirm');
        Route::post('/asso-orders/{order}/reject', [\App\Http\Controllers\Admin\AssoOrderController::class, 'reject'])->name('asso-orders.reject');

        // Commandes locales (produits fabriqués au Cameroun) : suivi.
        Route::get('/local-orders', [\App\Http\Controllers\Admin\LocalOrderController::class, 'index'])->name('local-orders.index');
        Route::get('/local-orders/{order}', [\App\Http\Controllers\Admin\LocalOrderController::class, 'show'])->name('local-orders.show');
        // « Prévenir le client » (merci de patienter), voir OrderWaitNoticeController.
        Route::post('/local-orders/{order}/wait-notice', [\App\Http\Controllers\Admin\OrderWaitNoticeController::class, 'store'])
            ->defaults('section', 'local-orders')->name('local-orders.wait-notice');

        // Commandes avec acompte : vérification conjointe ASSO avant le solde
        Route::get('/deposit-orders', [\App\Http\Controllers\Admin\DepositOrderController::class, 'index'])->name('deposit-orders.index');
        Route::get('/deposit-orders/{order}', [\App\Http\Controllers\Admin\DepositOrderController::class, 'show'])->name('deposit-orders.show');
        // « Prévenir le client » (merci de patienter), voir OrderWaitNoticeController.
        Route::post('/deposit-orders/{order}/wait-notice', [\App\Http\Controllers\Admin\OrderWaitNoticeController::class, 'store'])
            ->defaults('section', 'deposit-orders')->name('deposit-orders.wait-notice');
        Route::post('/deposit-orders/{order}/contact', [\App\Http\Controllers\Admin\DepositOrderController::class, 'contact'])->name('deposit-orders.contact');
        Route::post('/deposit-orders/{order}/validate', [\App\Http\Controllers\Admin\DepositOrderController::class, 'validateVerification'])->name('deposit-orders.validate');
        Route::post('/deposit-orders/{order}/issue', [\App\Http\Controllers\Admin\DepositOrderController::class, 'reportIssue'])->name('deposit-orders.issue');
        Route::post('/deposit-orders/{order}/close', [\App\Http\Controllers\Admin\DepositOrderController::class, 'close'])->name('deposit-orders.close');

        // Réclamations / litiges : analyse, décision ASSO, remplacement, retour et remboursement
        Route::prefix('disputes/resolution')->name('disputes.resolution.')->controller(\App\Http\Controllers\Admin\DisputeResolutionController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/settings', 'settings')->name('settings');
            Route::post('/shipments/{shipment}/receipt', 'receipt')->name('receipt');
            Route::post('/receipts/{receipt}/accept', 'accept')->name('accept');
            Route::post('/{dispute}/refund', 'refund')->name('refund');
            Route::post('/shipments/{shipment}/advance', 'advance')->name('advance');
            Route::post('/orders/{order}/claim', 'openClaim')->name('open-claim');
            Route::post('/claims/{claim}/decide', 'decideClaim')->name('decide-claim');
            Route::get('/claims/{claim}/proof/{index}', 'proof')->where('index', '[0-9]+|decision')->name('proof');
        });

        Route::prefix('disputes')->name('disputes.')->controller(\App\Http\Controllers\Admin\DisputeController::class)->group(function () {
            Route::post('/settings', 'settings')->name('settings');
            Route::get('/', 'index')->name('index');
            Route::get('/{dispute}', 'show')->name('show');
            Route::post('/{dispute}/review', 'review')->name('review');
            Route::post('/{dispute}/contact-vendor', 'contactVendor')->name('contact-vendor');
            Route::post('/{dispute}/decide', 'decide')->name('decide');
            Route::post('/{dispute}/replace', 'replace')->name('replace');
            Route::post('/{dispute}/return', 'forceReturn')->name('return');
            Route::post('/{dispute}/evidence', 'evidence')->name('evidence');
            Route::post('/{dispute}/note', 'note')->name('note');
            Route::post('/{dispute}/bank-transfer', 'bankTransfer')->name('bank-transfer');
            Route::post('/shipments/{shipment}/partner', 'choosePartner')->name('shipments.partner');
            Route::post('/shipments/{shipment}/pay-by-asso', 'payByAsso')->name('shipments.pay-by-asso');
            Route::post('/shipments/{shipment}/step', 'step')->name('shipments.step');
        });

        // Deliverers (Livreurs partenaires)
        Route::resource('deliverers', DelivererController::class)->except(['store']);
        Route::post('deliverers/{deliverer}/sync-code', [DelivererController::class, 'generateSyncCode'])->name('deliverers.sync-code');

        // Deliverer Sync Management
        Route::prefix('deliverers/syncs')->name('deliverers.syncs.')->group(function () {
            Route::get('/code/{syncCode}', [DelivererSyncManagementController::class, 'showCodeSyncs'])->name('code');
            Route::get('/company/{company}', [DelivererSyncManagementController::class, 'showCompanySyncs'])->name('company');
            Route::post('/{codeSync}/agency', [DelivererSyncManagementController::class, 'assignAgency'])->name('agency');
            Route::post('/{codeSync}/unsync', [DelivererSyncManagementController::class, 'unsyncUser'])->name('unsync');
            Route::post('/{codeSync}/reactivate', [DelivererSyncManagementController::class, 'reactivateSync'])->name('reactivate');
            Route::post('/{codeSync}/ban', [DelivererSyncManagementController::class, 'banUser'])->name('ban');
            Route::post('/{codeSync}/unban', [DelivererSyncManagementController::class, 'unbanUser'])->name('unban');
            Route::delete('/{codeSync}', [DelivererSyncManagementController::class, 'deleteSync'])->name('delete');
        });

        // Shops management
        Route::resource('shops', ShopController::class);
        Route::post('/shops/{shop}/verify', [\App\Http\Controllers\Admin\ShopVerificationController::class, 'verify'])->name('shops.verify');
        Route::post('/shops/{shop}/reject', [\App\Http\Controllers\Admin\ShopVerificationController::class, 'reject'])->name('shops.reject');
        Route::post('/shops/{shop}/toggle-status', [\App\Http\Controllers\Admin\ShopVerificationController::class, 'toggleStatus'])->name('shops.toggleStatus');
        Route::post('/shops/{shop}/free-delivery', [ShopController::class, 'toggleFreeDelivery'])->name('shops.free-delivery');

        // Revenus ASSO : chiffre d'affaires par service, pertes et charges déduites
        Route::prefix('revenue')->name('revenue.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\PlatformRevenueController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\PlatformRevenueController::class, 'export'])->name('export');
            // Retrait des fonds ASSO (Wallet du compte plateforme), avant /{source}
            Route::get('/withdrawal', [\App\Http\Controllers\Admin\PlatformWithdrawalController::class, 'index'])->name('withdrawal');
            Route::post('/withdrawal/mobile', [\App\Http\Controllers\Admin\PlatformWithdrawalController::class, 'mobile'])->name('withdrawal.mobile');
            Route::post('/withdrawal/bank', [\App\Http\Controllers\Admin\PlatformWithdrawalController::class, 'bank'])->name('withdrawal.bank');
            Route::post('/withdrawal/iban', [\App\Http\Controllers\Admin\PlatformWithdrawalController::class, 'iban'])->name('withdrawal.iban');
            Route::post('/withdrawal/iban/approve', [\App\Http\Controllers\Admin\PlatformWithdrawalController::class, 'approveIban'])->name('withdrawal.iban.approve');
            Route::post('/withdrawal/{withdrawal}/refresh', [\App\Http\Controllers\Admin\PlatformWithdrawalController::class, 'refresh'])->name('withdrawal.refresh');
            Route::get('/{source}', [\App\Http\Controllers\Admin\PlatformRevenueController::class, 'show'])->name('show');
        });

        // Statistiques boutiques (P8)
        Route::prefix('statistics')->name('statistics.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\ShopStatisticsController::class, 'index'])->name('index');
            Route::post('/settings', [\App\Http\Controllers\Admin\ShopStatisticsController::class, 'updateSettings'])->name('settings');
            Route::get('/shops/{shop}', [\App\Http\Controllers\Admin\ShopStatisticsController::class, 'show'])->name('shops.show');
            Route::post('/shops/{shop}/reset-audience', [\App\Http\Controllers\Admin\ShopStatisticsController::class, 'resetAudience'])->name('shops.reset');
        });

        // Asso Ads — campagnes de sponsoring de produits
        Route::prefix('ads')->name('ads.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\ProductBoostController::class, 'index'])->name('index');
            Route::post('/settings', [\App\Http\Controllers\Admin\ProductBoostController::class, 'updateSettings'])->name('settings');
            Route::get('/{boost}', [\App\Http\Controllers\Admin\ProductBoostController::class, 'show'])->name('show');
            Route::post('/{boost}/cancel', [\App\Http\Controllers\Admin\ProductBoostController::class, 'cancel'])->name('cancel');
        });

        // Shop Location Requests
        Route::post('/shops/{shop}/location-requests/{request}/approve', [ShopController::class, 'approveLocationRequest'])->name('shops.location-requests.approve');
        Route::post('/shops/{shop}/location-requests/{request}/reject', [ShopController::class, 'rejectLocationRequest'])->name('shops.location-requests.reject');

        // Products management
        Route::patch('/product-references/{reference}/toggle-status', [\App\Http\Controllers\Admin\AssoProductReferenceController::class, 'toggleStatus'])->name('product-references.toggle-status');
        Route::resource('product-references', \App\Http\Controllers\Admin\AssoProductReferenceController::class)->parameters(['product-references' => 'reference'])->except(['show', 'destroy']);
        Route::resource('products', ProductController::class);
        Route::patch('/products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');
        Route::get('/categories/{category}/subcategories', [ProductController::class, 'getSubcategories'])->name('categories.subcategories');
        Route::delete('/products/{product}/images/{image}', [ProductController::class, 'deleteImage'])->name('products.images.delete');
        Route::post('/products/{product}/images/{image}/primary', [ProductController::class, 'setPrimaryImage'])->name('products.images.setPrimary');
        Route::post('/products/{product}/images/reorder', [ProductController::class, 'reorderImages'])->name('products.images.reorder');

        // Vidéos produits grossistes : envoi par morceaux avant l'enregistrement du produit
        Route::post('/product-videos/chunks', [\App\Http\Controllers\Admin\ProductVideoController::class, 'chunk'])->name('product-videos.chunk');
        Route::get('/product-videos/{video}', [\App\Http\Controllers\Admin\ProductVideoController::class, 'show'])->name('product-videos.show');
        Route::delete('/product-videos/{video}', [\App\Http\Controllers\Admin\ProductVideoController::class, 'destroy'])->name('product-videos.destroy');
        Route::get('/product-videos/{video}/media/{kind}', [\App\Http\Controllers\Admin\ProductVideoController::class, 'media'])
            ->whereIn('kind', ['video', 'preview', 'poster'])
            ->name('product-videos.media');

        // Settings
        Route::prefix('settings')->name('settings.')->group(function () {
            // General Settings
            Route::get('/', [SettingsController::class, 'index'])->name('index');
            Route::put('/update', [SettingsController::class, 'update'])->name('update');

            // Liens partagés : interrupteurs et empreintes de signature.
            Route::put('/links', [SettingsController::class, 'updateLinks'])->name('links.update');

            // Mon compte : nom, e-mail et mot de passe du compte connecté.
            Route::put('/account', [SettingsController::class, 'updateAccount'])->name('account.update');
            Route::put('/account/password', [SettingsController::class, 'updatePassword'])->name('account.password');

            // Maintenance
            Route::get('/maintenance', [SettingsController::class, 'maintenance'])->name('maintenance');
            Route::put('/maintenance/update', [SettingsController::class, 'updateMaintenance'])->name('maintenance.update');
            Route::post('/maintenance/enable', [MaintenanceController::class, 'enable'])->name('maintenance.enable');
            Route::post('/maintenance/disable', [MaintenanceController::class, 'disable'])->name('maintenance.disable');
            Route::post('/maintenance/toggle', [MaintenanceController::class, 'toggle'])->name('maintenance.toggle');

            // Payments
            Route::get('/payments', [SettingsController::class, 'payments'])->name('payments');
            Route::put('/payments/update', [SettingsController::class, 'updatePayments'])->name('payments.update');
            Route::post('/payments/test-kpay', [SettingsController::class, 'testKpay'])->name('payments.test-kpay');
            Route::post('/payments/test-elgiopay', [SettingsController::class, 'testElgiopay'])->name('payments.test-elgiopay');
            // Diagnostic de la chaîne de virement IBAN (équivalent web de stripe:doctor).
            Route::post('/payments/diagnose-stripe', [SettingsController::class, 'diagnoseStripe'])->name('payments.diagnose-stripe');

            // Services
            Route::get('/services', [SettingsController::class, 'services'])->name('services');
            Route::put('/services/update', [SettingsController::class, 'updateServices'])->name('services.update');

            // Commissions
            Route::put('/commissions/update', [SettingsController::class, 'updateCommissions'])->name('commissions.update');
            Route::delete('/commissions/{commission}', [SettingsController::class, 'destroyCommission'])->name('commissions.destroy');

            // Category Settings
            Route::get('/categories', [CategorySettingsController::class, 'index'])->name('categories');
            Route::put('/categories/home-feed-order', [CategorySettingsController::class, 'updateHomeFeedOrder'])->name('categories.home-feed-order');

            // Categories
            Route::post('/categories', [CategorySettingsController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [CategorySettingsController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [CategorySettingsController::class, 'destroyCategory'])->name('categories.destroy');

            // Subcategories
            Route::post('/subcategories', [CategorySettingsController::class, 'storeSubcategory'])->name('subcategories.store');
            Route::put('/subcategories/{subcategory}', [CategorySettingsController::class, 'updateSubcategory'])->name('subcategories.update');
            Route::delete('/subcategories/{subcategory}', [CategorySettingsController::class, 'destroySubcategory'])->name('subcategories.destroy');
        });

        // Legal Pages
        Route::resource('legal-pages', LegalPageController::class)->except(['show']);
        Route::patch('/legal-pages/{legalPage}/toggle', [LegalPageController::class, 'toggle'])->name('legal-pages.toggle');
        Route::post('/legal-pages/{legalPage}/document', [LegalPageController::class, 'uploadDocument'])->name('legal-pages.document');

        // Banners
        Route::get('/banners/targets', [BannerController::class, 'targets'])->name('banners.targets');
        Route::resource('banners', BannerController::class);
        Route::patch('/banners/{banner}/toggle-status', [BannerController::class, 'toggleStatus'])->name('banners.toggle-status');

        // Pays importés (Chine, Turquie, Dubaï…) — alimente la section "Produits importés" de l'app
        // Fournisseurs de dropshipping (CJ, Printful) — admin uniquement : absentes de admin_access.routes.
        Route::get('/suppliers', [\App\Http\Controllers\Admin\SupplierController::class, 'index'])->name('suppliers.index');
        Route::put('/suppliers/cj', [\App\Http\Controllers\Admin\SupplierController::class, 'updateCj'])->name('suppliers.cj.update');
        Route::post('/suppliers/cj/test', [\App\Http\Controllers\Admin\SupplierController::class, 'testCj'])->name('suppliers.cj.test');
        Route::get('/suppliers/cj/categories', [\App\Http\Controllers\Admin\SupplierCatalogController::class, 'categories'])->name('suppliers.cj.categories');
        Route::post('/suppliers/cj/categories/sync', [\App\Http\Controllers\Admin\SupplierCatalogController::class, 'syncCategories'])->name('suppliers.cj.categories.sync');
        Route::put('/suppliers/cj/categories/{supplierCategory}', [\App\Http\Controllers\Admin\SupplierCatalogController::class, 'mapCategory'])->name('suppliers.cj.categories.map');
        Route::get('/suppliers/cj/catalog', [\App\Http\Controllers\Admin\SupplierCatalogController::class, 'search'])->name('suppliers.cj.catalog');
        Route::post('/suppliers/cj/catalog/import', [\App\Http\Controllers\Admin\SupplierCatalogController::class, 'import'])->name('suppliers.cj.import');
        Route::get('/suppliers/cj/products', [\App\Http\Controllers\Admin\SupplierCatalogController::class, 'products'])->name('suppliers.cj.products');
        Route::post('/suppliers/cj/products/publish', [\App\Http\Controllers\Admin\SupplierCatalogController::class, 'publish'])->name('suppliers.cj.publish');
        Route::post('/suppliers/cj/products/unpublish', [\App\Http\Controllers\Admin\SupplierCatalogController::class, 'unpublish'])->name('suppliers.cj.unpublish');
        Route::get('/suppliers/cj/products/{supplierProduct}', [\App\Http\Controllers\Admin\SupplierCatalogController::class, 'show'])->name('suppliers.cj.products.show');
        Route::post('/suppliers/cj/products/{supplierProduct}/retry', [\App\Http\Controllers\Admin\SupplierCatalogController::class, 'retry'])->name('suppliers.cj.retry');
        Route::get('/suppliers/cj/sync', [\App\Http\Controllers\Admin\SupplierSyncController::class, 'index'])->name('suppliers.cj.sync');
        Route::post('/suppliers/cj/sync/enable', [\App\Http\Controllers\Admin\SupplierSyncController::class, 'enable'])->name('suppliers.cj.sync.enable');
        Route::post('/suppliers/cj/sync/disable', [\App\Http\Controllers\Admin\SupplierSyncController::class, 'disable'])->name('suppliers.cj.sync.disable');
        Route::post('/suppliers/cj/sync/rotate-token', [\App\Http\Controllers\Admin\SupplierSyncController::class, 'rotateToken'])->name('suppliers.cj.sync.rotate');
        Route::post('/suppliers/cj/sync/subscribe', [\App\Http\Controllers\Admin\SupplierSyncController::class, 'subscribe'])->name('suppliers.cj.sync.subscribe');
        Route::post('/suppliers/cj/sync/resync', [\App\Http\Controllers\Admin\SupplierSyncController::class, 'resync'])->name('suppliers.cj.sync.resync');
        Route::get('/suppliers/cj/orders', [\App\Http\Controllers\Admin\SupplierOrderController::class, 'index'])->name('suppliers.cj.orders.index');
        Route::put('/suppliers/cj/orders/settings', [\App\Http\Controllers\Admin\SupplierOrderController::class, 'updateSettings'])->name('suppliers.cj.orders.settings');
        Route::post('/suppliers/cj/orders/submit', [\App\Http\Controllers\Admin\SupplierOrderController::class, 'submit'])->name('suppliers.cj.orders.submit');
        Route::post('/suppliers/cj/orders/receive', [\App\Http\Controllers\Admin\SupplierOrderController::class, 'receiveByCode'])->name('suppliers.cj.orders.receive');
        Route::post('/suppliers/cj/orders/{supplierOrder}/receive', [\App\Http\Controllers\Admin\SupplierOrderController::class, 'receiveOne'])->name('suppliers.cj.orders.receive-one');
        Route::get('/suppliers/cj/orders/{supplierOrder}/dispute', [\App\Http\Controllers\Admin\SupplierOrderController::class, 'disputeForm'])->name('suppliers.cj.orders.dispute');
        Route::post('/suppliers/cj/orders/{supplierOrder}/dispute', [\App\Http\Controllers\Admin\SupplierOrderController::class, 'openDispute'])->name('suppliers.cj.orders.dispute.open');
        Route::post('/suppliers/cj/orders/{supplierOrder}/cancel', [\App\Http\Controllers\Admin\SupplierOrderController::class, 'cancel'])->name('suppliers.cj.orders.cancel');
        Route::post('/suppliers/cj/orders/{supplierOrder}/sync', [\App\Http\Controllers\Admin\SupplierOrderController::class, 'sync'])->name('suppliers.cj.orders.sync');
        Route::post('/suppliers/cj/orders/{supplierOrder}/sandbox-advance', [\App\Http\Controllers\Admin\SupplierOrderController::class, 'sandboxAdvance'])->name('suppliers.cj.orders.sandbox');

        Route::get('/import-countries', [ImportCountryController::class, 'index'])->name('import-countries.index');
        Route::put('/import-countries/freight-rules', [ImportCountryController::class, 'updateFreightRules'])->name('import-countries.freight-rules');
        Route::post('/import-countries/hub', [ImportCountryController::class, 'createHub'])->name('import-countries.hub');
        Route::post('/import-countries', [ImportCountryController::class, 'store'])->name('import-countries.store');
        Route::put('/import-countries/{importCountry}', [ImportCountryController::class, 'update'])->name('import-countries.update');
        Route::patch('/import-countries/{importCountry}/toggle-status', [ImportCountryController::class, 'toggleStatus'])->name('import-countries.toggle-status');
        Route::delete('/import-countries/{importCountry}', [ImportCountryController::class, 'destroy'])->name('import-countries.destroy');

        // Options d'expédition rattachées à un pays importé
        Route::prefix('import-countries/{importCountry}/shipping-options')
            ->name('import-countries.shipping-options.')
            ->group(function () {
                Route::get('/', [ImportShippingOptionController::class, 'index'])->name('index');
                Route::post('/', [ImportShippingOptionController::class, 'store'])->name('store');
                Route::put('/{shippingOption}', [ImportShippingOptionController::class, 'update'])->name('update');
                Route::patch('/{shippingOption}/toggle-status', [ImportShippingOptionController::class, 'toggleStatus'])->name('toggle-status');
                Route::delete('/{shippingOption}', [ImportShippingOptionController::class, 'destroy'])->name('destroy');
            });

        // Announcements
        // Avant la ressource : `{announcement}` capterait sinon cette adresse.
        Route::get('/announcements/product-search', [AnnouncementController::class, 'searchProducts'])->name('announcements.product-search');
        Route::resource('announcements', AnnouncementController::class);
        Route::post('/announcements/{announcement}/send', [AnnouncementController::class, 'send'])->name('announcements.send');

        // Transactions
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
        Route::get('/transactions-export-excel', [TransactionController::class, 'exportExcel'])->name('transactions.export-excel');
        Route::get('/transactions-export-pdf', [TransactionController::class, 'exportPdf'])->name('transactions.export-pdf');

        // Exchanges - Surveillance des échanges
        Route::get('/exchanges', [ExchangeController::class, 'index'])->name('exchanges.index');
        Route::get('/exchanges/conversations', [ExchangeController::class, 'conversations'])->name('exchanges.conversations');
        Route::get('/exchanges/conversations/{conversation}', [ExchangeController::class, 'show'])->name('exchanges.show');
        Route::get('/exchanges/contact-clicks', [ExchangeController::class, 'contactClicks'])->name('exchanges.contact-clicks');

        // Map - Visualisation géographique
        Route::get('/map', [MapController::class, 'index'])->name('map.index');
        Route::get('/map/data', [MapController::class, 'getUsersData'])->name('map.data');

        // Packages - Gestion des abonnements
        Route::resource('packages', PackageController::class);
        Route::post('/packages/{package}/toggle-active', [PackageController::class, 'toggleActive'])->name('packages.toggle-active');
        Route::post('/packages/{package}/toggle-popular', [PackageController::class, 'togglePopular'])->name('packages.toggle-popular');

        // Support - Gestion des tickets
        Route::get('/support', [SupportController::class, 'index'])->name('support.index');
        Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('support.show');
        Route::post('/support/{ticket}/reply', [SupportController::class, 'reply'])->name('support.reply');
        Route::post('/support/{ticket}/update-status', [SupportController::class, 'updateStatus'])->name('support.update-status');
        Route::post('/support/{ticket}/update-priority', [SupportController::class, 'updatePriority'])->name('support.update-priority');
        Route::post('/support/{ticket}/assign', [SupportController::class, 'assign'])->name('support.assign');
        Route::delete('/support/{ticket}', [SupportController::class, 'destroy'])->name('support.destroy');

        // Messagerie support (style WhatsApp) — conversations client ↔ compte support
        Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
        Route::get('/messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
        Route::post('/messages/{conversation}/reply', [MessageController::class, 'reply'])->name('messages.reply');

        // Affiliation - Système de parrainage
        Route::get('/affiliate/settings', [AffiliateController::class, 'settings'])->name('affiliate.settings');
        Route::post('/affiliate/settings', [AffiliateController::class, 'updateSettings'])->name('affiliate.update-settings');
        Route::get('/affiliate/tree', [AffiliateController::class, 'tree'])->name('affiliate.tree');
        Route::get('/affiliate/tree-data/{user}', [AffiliateController::class, 'getTreeData'])->name('affiliate.tree-data');
        Route::get('/affiliate/commissions', [AffiliateController::class, 'commissions'])->name('affiliate.commissions');
        Route::post('/affiliate/commissions/{commission}/approve', [AffiliateController::class, 'approveCommission'])->name('affiliate.approve-commission');
        Route::post('/affiliate/commissions/{commission}/pay', [AffiliateController::class, 'payCommission'])->name('affiliate.pay-commission');
        Route::post('/affiliate/commissions/{commission}/reject', [AffiliateController::class, 'rejectCommission'])->name('affiliate.reject-commission');

        // P6 — Commerciaux : codes, suivi et commissions sur les forfaits
        Route::post('/sales/agents/default-rate', [SalesAgentController::class, 'updateDefaultRate'])->name('sales.agents.default-rate');
        Route::post('/sales/agents/program-terms', [SalesAgentController::class, 'updateProgramTerms'])->name('sales.agents.program-terms');
        Route::post('/sales/agents/{agent}/toggle-active', [SalesAgentController::class, 'toggleActive'])->name('sales.agents.toggle-active');
        Route::post('/sales/agents/{agent}/regenerate-code', [SalesAgentController::class, 'regenerateCode'])->name('sales.agents.regenerate-code');
        Route::resource('sales/agents', SalesAgentController::class)
            ->parameters(['agents' => 'agent'])
            ->names('sales.agents')
            ->except(['destroy']);
        Route::get('/sales/commissions', [SalesCommissionController::class, 'index'])->name('sales.commissions.index');
        Route::get('/sales/commissions/export', [SalesCommissionController::class, 'export'])->name('sales.commissions.export');
        Route::post('/sales/commissions/mark-paid', [SalesCommissionController::class, 'markPaid'])->name('sales.commissions.mark-paid');
        Route::post('/sales/commissions/{commission}/cancel', [SalesCommissionController::class, 'cancel'])->name('sales.commissions.cancel');

        // Documents - Gestion documentaire
        Route::resource('documents', DocumentController::class);
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::post('/documents/{document}/archive', [DocumentController::class, 'archive'])->name('documents.archive');
        Route::post('/documents/{document}/unarchive', [DocumentController::class, 'unarchive'])->name('documents.unarchive');
        Route::get('/documents-categories', [DocumentController::class, 'categories'])->name('documents.categories');
        Route::post('/documents-categories', [DocumentController::class, 'storeCategory'])->name('documents.categories.store');
        Route::put('/documents-categories/{category}', [DocumentController::class, 'updateCategory'])->name('documents.categories.update');
        Route::delete('/documents-categories/{category}', [DocumentController::class, 'destroyCategory'])->name('documents.categories.destroy');

        // Database - Interface SQL
        Route::get('/database', [DatabaseController::class, 'index'])->name('database.index');
        Route::get('/database/table/{table}', [DatabaseController::class, 'table'])->name('database.table');
        Route::post('/database/query', [DatabaseController::class, 'query'])->name('database.query');
        Route::post('/database/export', [DatabaseController::class, 'export'])->name('database.export');

        // Vault - Gestionnaire de credentials sécurisé
        Route::resource('vault', VaultController::class);
        Route::get('/vault/{credential}/reveal', [VaultController::class, 'reveal'])->name('vault.reveal');
        Route::post('/vault/{credential}/toggle-favorite', [VaultController::class, 'toggleFavorite'])->name('vault.toggle-favorite');
        Route::get('/vault-categories', [VaultController::class, 'categories'])->name('vault.categories');

        // FCM Tokens - Gestion des tokens de notifications push
        Route::get('/fcm-tokens', [FcmTokenController::class, 'index'])->name('fcm-tokens.index');
        Route::get('/fcm-tokens/{user}', [FcmTokenController::class, 'show'])->name('fcm-tokens.show');
        Route::delete('/fcm-tokens/token/{token}', [FcmTokenController::class, 'destroyToken'])->name('fcm-tokens.token.destroy');
        Route::post('/fcm-tokens/token/{token}/toggle', [FcmTokenController::class, 'toggleToken'])->name('fcm-tokens.token.toggle');

        // OTP Bypass - Gestion des numéros autorisés à bypasser l'OTP
        Route::prefix('otp-bypass')->name('otp-bypass.')->group(function () {
            Route::get('/', [OtpBypassController::class, 'index'])->name('index');
            Route::post('/', [OtpBypassController::class, 'store'])->name('store');
            Route::put('/{id}', [OtpBypassController::class, 'update'])->name('update');
            Route::patch('/{id}/toggle', [OtpBypassController::class, 'toggleStatus'])->name('toggle');
            Route::delete('/{id}', [OtpBypassController::class, 'destroy'])->name('destroy');
        });

        // Retraits vendeurs / acheteurs : demandes (automatiques et manuelles ≈ 48 h),
        // comptes de retrait enregistrés (Mobile Money, IBAN) et frais par méthode.
        Route::prefix('payouts')->name('payouts.')->controller(App\Http\Controllers\Admin\WithdrawalRequestController::class)->group(function () {
            Route::get('/requests', 'index')->name('requests');
            Route::get('/accounts', 'accounts')->name('accounts');
            Route::post('/fees', 'updateFees')->name('fees');
            Route::post('/requests/{withdrawal}/take', 'take')->name('take');
            Route::post('/requests/{withdrawal}/execute', 'execute')->name('execute');
            Route::post('/requests/{withdrawal}/complete', 'complete')->name('complete');
            Route::post('/requests/{withdrawal}/reject', 'reject')->name('reject');
        });

        // Stripe Connect - Validation des comptes de virement (IBAN) vendeurs
        Route::prefix('stripe/accounts')->name('stripe.accounts.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\StripeConnectController::class, 'indexWeb'])->name('index');
            Route::post('/{userId}/approve', [App\Http\Controllers\Admin\StripeConnectController::class, 'approveWeb'])->name('approve');
            Route::post('/{userId}/reject', [App\Http\Controllers\Admin\StripeConnectController::class, 'rejectWeb'])->name('reject');
        });

        // DIASPO Maritime : réglages, QG, départs et envois
        Route::prefix('maritime')->name('maritime.')->controller(App\Http\Controllers\Admin\MaritimeController::class)->group(function () {
            Route::get('/inquiries', [\App\Http\Controllers\Admin\FreightInquiryController::class, 'index'])->name('inquiries.index');
            Route::post('/inquiries/{id}/quote', [\App\Http\Controllers\Admin\FreightInquiryController::class, 'quote'])->name('inquiries.quote')->whereNumber('id');
            Route::get('/', 'index')->name('index');
            Route::post('/settings', 'updateSettings')->name('settings');
            Route::post('/indemnity-cap', 'updateIndemnityCap')->name('indemnity-cap');
            Route::post('/partners', 'storePartner')->name('partners.store');
            Route::get('/partners/{partner}', 'showPartner')->name('partners.show');
            Route::put('/partners/{partner}', 'updatePartner')->name('partners.update');
            Route::post('/partners/{partner}/freight-rates', [\App\Http\Controllers\Admin\PartnerFreightRateController::class, 'store'])->name('freight-rates.store');
            Route::put('/partners/{partner}/freight-rates/{rate}', [\App\Http\Controllers\Admin\PartnerFreightRateController::class, 'update'])->name('freight-rates.update');
            Route::delete('/partners/{partner}/freight-rates/{rate}', [\App\Http\Controllers\Admin\PartnerFreightRateController::class, 'destroy'])->name('freight-rates.destroy');
            Route::post('/partners/{partner}/hubs', 'storeHub')->name('hubs.store');
            Route::put('/hubs/{hub}', 'updateHub')->name('hubs.update');
            Route::delete('/hubs/{hub}', 'destroyHub')->name('hubs.destroy');
            Route::post('/partners/{partner}/departures', 'storeDeparture')->name('departures.store');
            Route::put('/departures/{departure}', 'updateDeparture')->name('departures.update');
            Route::delete('/departures/{departure}', 'destroyDeparture')->name('departures.destroy');
            Route::get('/bookings', 'bookings')->name('bookings.index');
            Route::get('/bookings/{booking}', 'showBooking')->name('bookings.show');
            Route::post('/bookings/{booking}/advance', 'advanceBooking')->name('bookings.advance');
            Route::post('/bookings/{booking}/complete', 'completeBooking')->name('bookings.complete');
            Route::post('/bookings/{booking}/notes', 'updateNotes')->name('bookings.notes');
            Route::post('/claims/{claim}/confirm-loss', 'confirmLoss')->name('claims.confirm-loss');
            Route::post('/claims/{claim}/review', 'reviewClaim')->name('claims.review');
            Route::get('/claims/{claim}/payout-proposal', 'payoutProposal')->name('claims.payout-proposal');
            Route::post('/claims/{claim}/pay', 'payClaim')->name('claims.pay');
        });

        // DIASPO - Vérification des documents d'identité
        Route::prefix('diaspo')->name('diaspo.')->group(function () {
            Route::prefix('verifications')->name('verifications.')->group(function () {
                Route::get('/', [DiaspoVerificationController::class, 'indexWeb'])->name('index');
                Route::post('/settings', [DiaspoVerificationController::class, 'updateSettingsWeb'])->name('settings');
                Route::get('/{userId}', [DiaspoVerificationController::class, 'showWeb'])->name('show');
                Route::post('/{userId}/approve', [DiaspoVerificationController::class, 'approveWeb'])->name('approve');
                Route::post('/{userId}/reject', [DiaspoVerificationController::class, 'rejectWeb'])->name('reject');
            });

            // Posts management
            Route::prefix('posts')->name('posts.')->group(function () {
                Route::get('/', [PostController::class, 'index'])->name('index');
                Route::get('/{post}', [PostController::class, 'show'])->name('show');
                Route::delete('/{post}', [PostController::class, 'destroy'])->name('destroy');
                Route::delete('/{post}/comments/{comment}', [PostController::class, 'deleteComment'])->name('comments.destroy');
            });

            // Natures de colis et assurance (avion et maritime)
            Route::prefix('parcel-natures')->name('parcel-natures.')->group(function () {
                Route::get('/', [App\Http\Controllers\Admin\ParcelNatureController::class, 'index'])->name('index');
                Route::post('/settings', [App\Http\Controllers\Admin\ParcelNatureController::class, 'updateSettings'])->name('settings');
                Route::post('/', [App\Http\Controllers\Admin\ParcelNatureController::class, 'store'])->name('store');
                Route::put('/{parcelNature}', [App\Http\Controllers\Admin\ParcelNatureController::class, 'update'])->name('update');
                Route::patch('/{parcelNature}/toggle-status', [App\Http\Controllers\Admin\ParcelNatureController::class, 'toggleStatus'])->name('toggle-status');
                Route::delete('/{parcelNature}', [App\Http\Controllers\Admin\ParcelNatureController::class, 'destroy'])->name('destroy');
            });

            // Offers management
            Route::prefix('offers')->name('offers.')->group(function () {
                Route::get('/', [DiaspoOfferController::class, 'index'])->name('index');
                Route::get('/{offer}', [DiaspoOfferController::class, 'show'])->name('show')->withTrashed();
                Route::post('/{offer}/approve', [DiaspoOfferController::class, 'approve'])->name('approve');
                Route::post('/{offer}/reject', [DiaspoOfferController::class, 'reject'])->name('reject');
                Route::post('/{offer}/extend-deadline', [DiaspoOfferController::class, 'extendDeadline'])->name('extend-deadline');
                Route::delete('/{offer}', [DiaspoOfferController::class, 'destroy'])->name('destroy');
                Route::post('/{offer}/bookings/{booking}/cancel', [DiaspoOfferController::class, 'cancelBooking'])->name('bookings.cancel');
            });
        });

    });
});
