<?php

use App\Http\Controllers\Api\AnalyzeProductController;
use App\Http\Controllers\Api\AppController;
use App\Http\Controllers\Api\AuthController;
// use App\Http\Controllers\Api\ConfessionController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\CurrencyController;
use App\Http\Controllers\Api\DelivererSyncController;
use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\DiaspoController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OtpController;
use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\ShopController;
use App\Http\Controllers\Api\VendorOrderController;
use App\Http\Controllers\Api\VendorProductController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// ============================================
// PUBLIC ROUTES (no auth required)
// ============================================

// Auth
Route::prefix('v1/auth')->group(function () {
    // Phone-based authentication
    Route::post('/send-otp', [AuthController::class, 'sendOtp']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/login', [AuthController::class, 'login']);
    // Email-based auth
    Route::post('/register-email', [AuthController::class, 'registerEmail']);
    Route::post('/login-email', [AuthController::class, 'loginEmail']);
    Route::post('/verify-email-otp', [AuthController::class, 'verifyEmailOtp']);
    Route::post('/password/forgot', [AuthController::class, 'requestPasswordReset']);
    Route::post('/password/reset', [AuthController::class, 'resetPassword']);
});

// Deliverer Sync - verify-sync-code is public, sync-profile requires auth
Route::prefix('v1/deliverer')->group(function () {
    Route::post('/verify-sync-code', [DelivererSyncController::class, 'verifySyncCode']); // Public: just verify code validity
});

// OTP for registration (Nexaah implementation)
Route::prefix('v1/register')->group(function () {
    Route::post('/send-otp', [OtpController::class, 'sendOtp']);
    Route::post('/verify-otp', [OtpController::class, 'verifyOtp']);
});

// Settings
Route::prefix('settings')->group(function () {
    Route::get('/', [SettingController::class, 'index'])->name('api.settings.index');
    Route::get('/group/{group}', [SettingController::class, 'getByGroup'])->name('api.settings.group');
    Route::get('/{key}', [SettingController::class, 'show'])->name('api.settings.show');
});

// App information (public)
Route::prefix('v1/app')->group(function () {
    Route::get('/about', [AppController::class, 'about']);
    Route::get('/version', [AppController::class, 'version']);
});

// Public products & categories
Route::prefix('v1')->group(function () {
    // Specific routes BEFORE parametrized routes
    Route::get('/products/nearby', [ProductController::class, 'nearby']);
    Route::get('/products/recent', [ProductController::class, 'recent']);

    // General routes
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);

    // Diaspo Maritime : les départs se consultent sans compte, réserver en demande un.
    Route::get('/maritime/departures', [\App\Http\Controllers\Api\MaritimeController::class, 'departures']);
    Route::get('/maritime/departures/{id}', [\App\Http\Controllers\Api\MaritimeController::class, 'showDeparture']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/banners', [BannerController::class, 'index']);
    Route::post('/banners/{banner}/{event}', [BannerController::class, 'track'])
        ->whereIn('event', ['impression', 'click'])->middleware('throttle:120,1');

    // Currencies & countries (public - used by country selection & pricing)
    // Specific routes BEFORE the generic list route.
    Route::get('/currencies/all-with-countries', [CurrencyController::class, 'allWithCountries']);
    Route::get('/currencies/by-country', [CurrencyController::class, 'byCountry']);
    Route::get('/currencies/exchange-rate', [CurrencyController::class, 'exchangeRate']);
    Route::get('/currencies/convert', [CurrencyController::class, 'convert']);
    Route::get('/currencies', [CurrencyController::class, 'index']);

    // Pays d'origine des produits importés (Chine, Turquie, Dubaï…) - gérés en base
    Route::get('/import-countries', [\App\Http\Controllers\Api\ImportCountryController::class, 'index']);

    // Module GROS (ASSO CHINA / DUBAÏ / TURQUIE) — catalogue par pays (public)
    Route::get('/import/products/{id}/image', [\App\Http\Controllers\Api\ImportController::class, 'image']);
    Route::get('/import/product-images/{image}', [\App\Http\Controllers\Api\ImportController::class, 'productImage']);
    // Vidéo de présentation : réponses partielles (Range) exigées par le lecteur iOS.
    Route::get('/import/videos/{video}/{kind}', [\App\Http\Controllers\Api\ImportController::class, 'video'])
        ->whereIn('kind', ['video', 'preview', 'poster']);
    Route::get('/import/products/{id}', [\App\Http\Controllers\Api\ImportController::class, 'show']);
    Route::get('/import/search', [\App\Http\Controllers\Api\ImportController::class, 'searchCounts'])->middleware('throttle:60,1');
    Route::get('/import/{code}/products', [\App\Http\Controllers\Api\ImportController::class, 'products']);
    Route::get('/import/{code}/shipping', [\App\Http\Controllers\Api\ImportController::class, 'shipping']);

    // App info (public)
    Route::get('/app/about', [AppController::class, 'about']);
    Route::get('/app/version', [AppController::class, 'version']);
    // Compte support ASSO (id à utiliser par le mobile pour démarrer une conversation).
    Route::get('/app/support', [AppController::class, 'support']);
    // Pages légales actives (CGU, CGV, confidentialité…), rédigées dans le back-office.
    Route::get('/legal-pages', [\App\Http\Controllers\PublicLegalPageController::class, 'index']);
    Route::get('/legal-pages/{slug}', [\App\Http\Controllers\PublicLegalPageController::class, 'showJson']);

    // AI Product Analysis (Gemini Vision) — collab upstream
    Route::post('/products/analyze', [AnalyzeProductController::class, 'analyze']);
    Route::get('/products/categories', [AnalyzeProductController::class, 'categories']);
    Route::get('/products/analyze/health', [AnalyzeProductController::class, 'health']);

    // Intelligent Search (Public) — collab upstream
    Route::get('/search', [SearchController::class, 'search']);
    Route::get('/search/suggestions', [SearchController::class, 'suggestions']);
    Route::get('/search/popular', [SearchController::class, 'popularSearches']);

    // Public shop routes
    Route::get('/shops/{shopId}', [ShopController::class, 'showPublic']);

    // Statistiques boutiques (P8) : visites, produits consultés, contacts — invités compris.
    Route::post('/analytics/track', [\App\Http\Controllers\Api\ShopStatisticsController::class, 'track'])
        ->middleware('throttle:120,1');

    // Rubrique Immobilier (lecture publique ; un jeton éventuel lève le masquage).
    Route::prefix('real-estate')->controller(\App\Http\Controllers\Api\RealEstateController::class)->group(function () {
        Route::get('/meta', 'meta');
        Route::get('/listings', 'index');
        Route::get('/listings/{id}', 'show')->whereNumber('id');
        Route::get('/listings/{id}/quote', 'quote')->whereNumber('id');
        Route::get('/cabinets/{id}', 'cabinet')->whereNumber('id');
    });

    // Delivery zone availability check (public)
    Route::post('/delivery/check-availability', [DeliveryController::class, 'checkDeliveryAvailability']);

    // Get all delivery partners with their positions (public - for vendor map)
    Route::get('/delivery/partners', [DeliveryController::class, 'getDeliveryPartners']);

    // Couverture autour d'un point : carte « Choisir la position » de l'acheteur (public).
    Route::get('/delivery/coverage', [DeliveryController::class, 'coverage'])->middleware('throttle:60,1');
});

// Payment webhooks (no auth — protégé par vérification de signature HMAC + re-poll KPay)
Route::post('/v1/payments/webhook/kpay', [PaymentController::class, 'webhookKpay']);

Route::post('/webhooks/kpay', [PaymentController::class, 'webhookKpay']);

// Webhook ElgioPay (Mobile Money Cameroun) — signature X-Elgiopay-Signature +
// re-vérification du statut auprès de l'API ; traitement en file deposits/withdrawals.
Route::post('/v1/elgiopay/callback', [App\Http\Controllers\Api\ElgioPayWebhookController::class, 'handle'])
    ->middleware('throttle:300,1');

// Webhook Stripe (no auth — protégé par vérification de signature Stripe).
// Finalise les virements IBAN : payout.paid → completed ; payout.failed → refund.
Route::post('/v1/stripe/webhook', [App\Http\Controllers\Api\StripeWebhookController::class, 'handle']);
// Endpoint Stripe « ASSO IBAN » (comptes connectés) : même traitement, secret dédié.
Route::post('/v1/stripe/connect/webhook', [App\Http\Controllers\Api\StripeWebhookController::class, 'handle']);

// Alertes CJdropshipping (produits, stocks, commandes, suivi) : jeton secret dans
// l'adresse + signature HMAC (openId), réponse immédiate, traitement en file.
Route::post('/v1/suppliers/cj/webhook/{token}', [App\Http\Controllers\Api\CjWebhookController::class, 'handle'])
    ->where('token', '[A-Za-z0-9]{20,100}')
    ->middleware('throttle:600,1')
    ->name('suppliers.cj.webhook');

// NOTE: Les routes /v1/currencies/* sont définies plus haut dans le groupe prefix('v1')
// et servies par App\Http\Controllers\Api\CurrencyController (contrat mobile unifié +
// endpoint /convert). Ne pas réintroduire un bloc v1/currencies dédié ici : il masquerait
// ces routes (collision d'URI) et ferait diverger le shape de réponse.

// ============================================
// PROTECTED ROUTES (auth:sanctum)
// ============================================

// Broadcasting auth endpoint for WebSocket private channels
Broadcast::routes(['middleware' => ['auth:sanctum']]);

// Connexion par QR à l'espace vendeur web, côté navigateur (voir WebLoginController).
Route::prefix('v1/web-login')->group(function () {
    Route::post('/sessions', [\App\Http\Controllers\Api\WebLoginController::class, 'create'])->middleware('throttle:20,1');
    Route::post('/sessions/{id}/poll', [\App\Http\Controllers\Api\WebLoginController::class, 'poll'])
        ->middleware('throttle:240,1')
        ->whereUuid('id');
});

// Connexion par QR, côté application : absent de la liste blanche du jeton web.
Route::middleware(['auth:sanctum', 'throttle:60,1'])->prefix('v1/web-login')->group(function () {
    Route::get('/availability', [\App\Http\Controllers\Api\WebLoginController::class, 'availability']);
    Route::post('/scan', [\App\Http\Controllers\Api\WebLoginController::class, 'scan']);
    Route::post('/approve', [\App\Http\Controllers\Api\WebLoginController::class, 'approve']);
    Route::get('/devices', [\App\Http\Controllers\Api\WebLoginController::class, 'devices']);
    Route::delete('/devices/{id}', [\App\Http\Controllers\Api\WebLoginController::class, 'revoke'])->whereNumber('id');
});

Route::middleware('auth:sanctum')->group(function () {

    // User profile
    Route::prefix('v1/auth')->group(function () {
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::get('/preferences', [AuthController::class, 'getPreferences']);
        Route::put('/preferences', [AuthController::class, 'updatePreferences']);
        Route::put('/locale', [AuthController::class, 'updateLocale']);
        // Pays choisi dans l'app (accueil, réglages) : remplace un pays déduit par défaut.
        Route::post('/country', [AuthController::class, 'syncCountry']);
        Route::post('/request-phone-change', [AuthController::class, 'requestPhoneChange']);
        Route::post('/confirm-phone-change', [AuthController::class, 'confirmPhoneChange']);
        Route::post('/delete-account', [AuthController::class, 'deleteAccount']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/request-phone-change', [AuthController::class, 'requestPhoneChange']);
        Route::post('/confirm-phone-change', [AuthController::class, 'confirmPhoneChange']);
        Route::post('/delete-account', [AuthController::class, 'deleteAccount']);
    });

    Route::prefix('v1')->group(function () {

        // Deliverer Sync (requires authentication)
        Route::post('/deliverer/sync-profile', [DelivererSyncController::class, 'syncProfile']);
        Route::post('/deliverer/unsync-profile', [DelivererSyncController::class, 'unsyncProfile']);

        // Favorites
        Route::get('/favorites', [ProductController::class, 'favorites']);
        Route::post('/products/{id}/favorite', [ProductController::class, 'toggleFavorite']);

        // Voice of Customer (« MyVoice ») : routes plus bas, groupe prefix('v1/posts').
        // Diaspo — RÉSERVATIONS (flux de paiement KPay direct, DiaspoController).
        // Les OFFRES et la VÉRIFICATION sont servies par DiaspoOfferController (schéma
        // unifié upstream), plus bas dans le groupe prefix('v1/diaspo'). Chaque chemin
        // n'est défini qu'une seule fois (pas de collision de routes).
        Route::get('/diaspo/parcel-natures', [DiaspoController::class, 'parcelNatures']);
        Route::post('/diaspo/insurance-quote', [DiaspoController::class, 'insuranceQuote']);
        Route::post('/diaspo/offers/{id}/book', [DiaspoController::class, 'bookOffer']);

        // Diaspo Maritime : départs des partenaires maritimes et envois.
        Route::get('/maritime/inquiries', [\App\Http\Controllers\Api\FreightInquiryController::class, 'index']);
        Route::post('/maritime/inquiries', [\App\Http\Controllers\Api\FreightInquiryController::class, 'store'])->middleware('throttle:10,1');
        Route::post('/maritime/inquiries/{id}/accept', [\App\Http\Controllers\Api\FreightInquiryController::class, 'accept'])->whereNumber('id');
        Route::post('/maritime/departures/{id}/book', [\App\Http\Controllers\Api\MaritimeController::class, 'book']);
        Route::get('/maritime/bookings', [\App\Http\Controllers\Api\MaritimeController::class, 'bookings']);
        Route::get('/maritime/bookings/{id}/payment-status', [\App\Http\Controllers\Api\MaritimeController::class, 'paymentStatus']);
        Route::get('/maritime/bookings/{id}', [\App\Http\Controllers\Api\MaritimeController::class, 'showBooking']);
        Route::post('/maritime/bookings/{id}/cancel', [\App\Http\Controllers\Api\MaritimeController::class, 'cancel']);
        Route::post('/maritime/bookings/{id}/loss-reports', [\App\Http\Controllers\Api\MaritimeController::class, 'reportLoss']);
        Route::post('/maritime/bookings/{id}/contact-platform', [\App\Http\Controllers\Api\MaritimeController::class, 'contactPlatform']);
        Route::post('/diaspo/confirm-by-code', [DiaspoController::class, 'confirmByCode']);
        Route::get('/diaspo/bookings', [DiaspoController::class, 'bookings']);
        Route::get('/diaspo/bookings/{id}/payment-status', [DiaspoController::class, 'bookingPaymentStatus']);
        Route::get('/diaspo/bookings/{id}', [DiaspoController::class, 'showBooking']);
        Route::post('/diaspo/bookings/{id}/cancel', [DiaspoController::class, 'cancelBooking']);
        Route::post('/diaspo/bookings/{id}/confirm-receipt', [DiaspoController::class, 'confirmReceipt']);
        Route::post('/diaspo/bookings/{id}/seller-confirm-code', [DiaspoController::class, 'sellerConfirmCode']);

        // Orders
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders', [OrderController::class, 'store']);

        // Commande EN GROS (module ASSO CHINA / DUBAÏ / TURQUIE)
        Route::post('/import/orders', [\App\Http\Controllers\Api\ImportController::class, 'store']);
        Route::get('/orders/{id}/payment-status', [OrderController::class, 'paymentStatus']);
        Route::get('/orders/{id}', [OrderController::class, 'show']);
        Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel']);
        Route::post('/orders/{id}/rate', [OrderController::class, 'rate']);
        Route::post('/orders/{id}/confirm-reception', [OrderController::class, 'confirmReception']);
        Route::post('/orders/{id}/pay-balance', [OrderController::class, 'payBalance']);
        // Fenêtre de contrôle de 48 h après la livraison : conforme, ou réclamation par article.
        Route::post('/orders/{id}/conform', [OrderController::class, 'conform']);
        Route::get('/orders/{orderId}/delivery-claim', [\App\Http\Controllers\Api\OrderDeliveryClaimController::class, 'show']);
        Route::post('/orders/{orderId}/delivery-claim', [\App\Http\Controllers\Api\OrderDeliveryClaimController::class, 'store'])->middleware('throttle:20,1');
        Route::post('/vendor/disputes/receipts/{receipt}/contest', [\App\Http\Controllers\Api\OrderDeliveryClaimController::class, 'contest'])->middleware('throttle:20,1');
        Route::post('/orders/{id}/disputes', [\App\Http\Controllers\Api\DisputeController::class, 'store'])->middleware('throttle:20,1');

        // Réclamations / litiges (client)
        Route::prefix('disputes')->controller(\App\Http\Controllers\Api\DisputeController::class)->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}', 'show')->whereNumber('id');
            Route::post('/{id}/confirm-replacement', 'confirmReplacement');
            Route::post('/{id}/report-replacement', 'reportReplacement');
            Route::get('/{id}/similar-products', 'similarProducts');
        });

        // Réclamations / litiges (vendeur) : preuves, remplacement, retour, course payée par le vendeur.
        Route::prefix('vendor/disputes')->controller(\App\Http\Controllers\Api\VendorDisputeController::class)->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}', 'show')->whereNumber('id');
            Route::post('/{id}/evidence', 'evidence');
            Route::post('/{id}/replace', 'replace');
            Route::post('/{id}/return', 'organizeReturn');
            Route::get('/shipments/{id}/partners', 'partners');
            Route::post('/shipments/{id}/partner', 'choosePartner');
            Route::post('/shipments/{id}/pay', 'pay');
            Route::get('/shipments/{id}/payment-status', 'paymentStatus');
            Route::post('/shipments/{id}/step', 'step');
        });

        // Payments
        Route::get('/payments/methods', [PaymentController::class, 'methods']);
//
        // Aperçu prix vendeur → prix client (commission ASSO incluse), saisie produit.
        // routes/api.php (dans le groupe /v1/payments, même middleware que /methods)
    Route::get('/payments/operator-availability', [PaymentController::class, 'operatorAvailability']);
    Route::get('/pricing/preview', [PaymentController::class, 'pricingPreview']);
        Route::post('/payments/initiate', [PaymentController::class, 'initiate']);
        Route::get('/payments/status/{reference}', [PaymentController::class, 'status']);

        // Packages
        Route::prefix('packages')->group(function () {
            Route::get('/', [PackageController::class, 'index']);
            Route::get('/certification', [PackageController::class, 'certificationPackages']);
            // Asso Ads : forfaits de sponsoring d'un produit.
            Route::get('/boost', [PackageController::class, 'boostPackages']);
            Route::post('/subscribe', [PackageController::class, 'subscribe']);
            // Statut de paiement d'un abonnement direct (polling), équivalent des commandes.
            Route::get('/subscription/{id}/payment-status', [PackageController::class, 'subscriptionPaymentStatus']);
        });

        // P6 : vérification d'un code commercial avant souscription (anti-énumération : throttle).
        Route::get('/sales-codes/{code}', [\App\Http\Controllers\Api\SalesCodeController::class, 'show'])
            ->middleware('throttle:20,1');

        // Devenir un commercial ASSO : modalités et obtention du code.
        Route::get('/sales-program', [\App\Http\Controllers\Api\SalesProgramController::class, 'show']);
        Route::post('/sales-program/enroll', [\App\Http\Controllers\Api\SalesProgramController::class, 'enroll'])
            ->middleware('throttle:10,1');

        // Invoices
        Route::prefix('invoices')->group(function () {
            Route::get('/', [InvoiceController::class, 'index']);
            Route::get('/package/{token}', [InvoiceController::class, 'showPackageInvoice']);
            Route::get('/download/{vendorPackageId}', [InvoiceController::class, 'download'])->name('api.invoices.download');
            Route::get('/pdf/{vendorPackageId}', [InvoiceController::class, 'downloadPdf'])->name('api.invoices.pdf');
            Route::get('/wallet/{transactionId}/pdf', [InvoiceController::class, 'downloadWalletPdf'])->name('api.invoices.wallet_pdf');
        });

        // Vendor process
        Route::post('/vendor/apply', [ProfileController::class, 'applyVendor']);
        Route::get('/vendor/dashboard', [ProfileController::class, 'vendorDashboard']);
        Route::get('/vendor/statistics', [\App\Http\Controllers\Api\ShopStatisticsController::class, 'vendor']);
        Route::get('/vendor/statistics/export', [\App\Http\Controllers\Api\ShopStatisticsController::class, 'export']);

        // Asso Ads — suivi des campagnes de sponsoring du vendeur.
        Route::get('/vendor/boosts', [\App\Http\Controllers\Api\ProductBoostController::class, 'index']);
        Route::get('/vendor/boosts/{id}', [\App\Http\Controllers\Api\ProductBoostController::class, 'show']);
        Route::post('/vendor/boosts/{id}/cancel', [\App\Http\Controllers\Api\ProductBoostController::class, 'cancel']);
        Route::get('/vendor/products/{id}/boost-status', [\App\Http\Controllers\Api\ProductBoostController::class, 'status']);
        Route::get('/vendor/package/current', [PackageController::class, 'currentPackage']);

        // Vendor shop management
        Route::get('/vendor/shop', [ShopController::class, 'show'])->middleware('content.source');
        Route::put('/vendor/shop', [ShopController::class, 'update'])->middleware('content.source');
        Route::put('/vendor/shop/free-delivery', [ShopController::class, 'updateFreeDelivery']);
        Route::get('/vendor/shops', [ShopController::class, 'index']);
        Route::get('/vendor/shop/location-requests', [ShopController::class, 'getLocationRequests']);
        Route::post('/vendor/shop/location-requests', [ShopController::class, 'storeLocationRequest']);

        // Delivery process
        Route::post('/delivery/apply', [ProfileController::class, 'applyDelivery']);
        Route::get('/delivery/dashboard', [ProfileController::class, 'deliveryDashboard']);
        Route::put('/delivery/availability', [DelivererSyncController::class, 'updateAvailability']);

        // Vendor order management
        Route::prefix('vendor/orders')->group(function () {
            Route::get('/', [VendorOrderController::class, 'index']);
            Route::get('/check-active', [VendorOrderController::class, 'checkActiveOrders']);
            Route::get('/delivery-persons', [VendorOrderController::class, 'availableDeliveryPersons']);
            Route::get('/{id}', [VendorOrderController::class, 'show'])->whereNumber('id');
            Route::post('/{id}/validate', [VendorOrderController::class, 'validate']);
            Route::post('/{id}/reject', [VendorOrderController::class, 'reject']);
            Route::post('/{id}/assign-delivery', [VendorOrderController::class, 'assignDelivery']);
            // Transporteur (SOLEX, DHL, FedEx) : remise du colis puis étapes d'acheminement.
            Route::post('/{id}/hand-to-carrier', [VendorOrderController::class, 'handToCarrier']);
            Route::post('/{id}/tracking', [VendorOrderController::class, 'addTrackingStep']);
        });

        // Delivery management
        Route::prefix('delivery')->group(function () {
            Route::get('/pending', [DeliveryController::class, 'pendingRequests']);
            Route::get('/active', [DeliveryController::class, 'activeDeliveries']);
            Route::post('/{id}/accept', [DeliveryController::class, 'accept']);
            Route::post('/{id}/carrier-step', [DeliveryController::class, 'carrierStep']);
            Route::post('/{id}/complete', [DeliveryController::class, 'complete']);

            // Courses de litige (remplacement, retour) : remise contre le code du destinataire.
            Route::get('/dispute-courses', [\App\Http\Controllers\Api\DisputeCourseController::class, 'index']);
            Route::post('/dispute-courses/{id}/accept', [\App\Http\Controllers\Api\DisputeCourseController::class, 'accept']);
            Route::post('/dispute-courses/{id}/pickup', [\App\Http\Controllers\Api\DisputeCourseController::class, 'pickup']);
            Route::post('/dispute-courses/{id}/complete', [\App\Http\Controllers\Api\DisputeCourseController::class, 'complete']);
        });

        // Wallet - Portefeuille KPay (Mobile Money) + recharge carte (Stripe natif)
        Route::prefix('wallet')->group(function () {
            // Stats & historique
            Route::get('/', [WalletController::class, 'index']); // Solde et stats
            Route::get('/transactions', [WalletController::class, 'transactions']); // Historique transactions

            // Recharge wallet (dépôt) : KPay (Mobile Money) ou Stripe (carte native).
            // Pour la carte, la réponse renvoie un client_secret confirmé via la Payment Sheet ;
            // le suivi se fait ensuite via GET /wallet/payment-status/{paymentId}.
            Route::post('/recharge', [WalletController::class, 'recharge'])->name('api.wallet.recharge');
            Route::get('/payment-status/{paymentId}', [WalletController::class, 'checkPaymentStatus'])->name('api.wallet.payment-status');

            // Vérifier si peut payer
            Route::post('/can-pay', [WalletController::class, 'canPay']);

            // Payer avec wallet
            Route::post('/pay', [WalletController::class, 'pay']);

            // Retrait wallet
            Route::get('/withdrawal-balances', [WalletController::class, 'getWithdrawalBalances']);
            Route::post('/withdraw/kpay', [WalletController::class, 'initiateKpayWithdrawal']);
            // Virement bancaire (Stripe Connect) vers l'IBAN validé (vendeur ou acheteur).
            // Le devis renvoie le montant converti AVANT validation (XAF → EUR).
            Route::post('/withdraw/stripe/quote', [WalletController::class, 'getStripeWithdrawalQuote']);
            Route::post('/withdraw/stripe', [WalletController::class, 'initiateStripeWithdrawal']);
            Route::get('/withdrawals', [WalletController::class, 'getWithdrawalHistory']);

            // Coordonnées de versement Mobile Money enregistrées (pré-remplissage des retraits).
            Route::get('/payout-account', [App\Http\Controllers\Api\PayoutAccountController::class, 'show']);
            Route::put('/payout-account', [App\Http\Controllers\Api\PayoutAccountController::class, 'upsert']);
            Route::delete('/payout-account', [App\Http\Controllers\Api\PayoutAccountController::class, 'destroy']);
            Route::get('/withdrawal-status/{withdrawalId}', [WalletController::class, 'checkWithdrawalStatus']);

            // Retraits par méthode : aperçu (frais, automatique ou demande ≈ 48 h),
            // virement bancaire (IBAN Stripe ou IBAN manuel), annulation d'une demande.
            Route::post('/withdraw/preview', [WalletController::class, 'previewWithdrawal']);
            Route::post('/withdraw/bank', [WalletController::class, 'initiateStripeWithdrawal']);
            Route::post('/withdrawals/{withdrawalId}/cancel', [WalletController::class, 'cancelWithdrawal'])->whereNumber('withdrawalId');

            // IBAN : contrôle (format + compatibilité Stripe) et IBAN viré à la main.
            Route::post('/iban/check', [App\Http\Controllers\Api\PayoutAccountController::class, 'checkIban'])->middleware('throttle:30,1');
            Route::get('/bank-account', [App\Http\Controllers\Api\PayoutAccountController::class, 'showBank']);
            Route::put('/bank-account', [App\Http\Controllers\Api\PayoutAccountController::class, 'upsertBank']);
            Route::delete('/bank-account', [App\Http\Controllers\Api\PayoutAccountController::class, 'destroyBank']);
        });

        // Product creation (for vendors)
        Route::post('/products', [ProductController::class, 'store'])->middleware('content.source');

        // Vidéo produit : envoi par morceaux avant l'enregistrement du produit (video_id).
        Route::prefix('vendor/product-videos')->group(function () {
            Route::post('/chunks', [App\Http\Controllers\Api\VendorProductVideoController::class, 'chunk']);
            Route::get('/{video}', [App\Http\Controllers\Api\VendorProductVideoController::class, 'show']);
            Route::delete('/{video}', [App\Http\Controllers\Api\VendorProductVideoController::class, 'destroy']);
        });

        // Vendor product management (texte français saisi + traductions à part)
        Route::prefix('vendor/products')->middleware('content.source')->group(function () {
            Route::get('/', [VendorProductController::class, 'index']);
            Route::put('/{id}', [VendorProductController::class, 'update']);
            Route::post('/{id}', [VendorProductController::class, 'update']); // Support POST avec _method=PUT pour multipart
            Route::put('/{id}/status', [VendorProductController::class, 'updateStatus']);
            Route::put('/{id}/free-delivery', [VendorProductController::class, 'updateFreeDelivery']);
            Route::put('/{id}/deposit', [VendorProductController::class, 'updateDeposit']);
            Route::delete('/{id}', [VendorProductController::class, 'destroy']);

            // Stock management
            Route::post('/{id}/stock', [VendorProductController::class, 'updateStock']);
        });

        // Inventory management
        Route::prefix('vendor/inventory')->group(function () {
            Route::get('/', [VendorProductController::class, 'getInventoryHistory']);
            Route::post('/entry', [VendorProductController::class, 'addInventoryEntry']);
        });

        // Conversations & Messages
        // Rubrique Immobilier : favoris, critères, projet, contact ASSO.
        Route::prefix('real-estate')->controller(\App\Http\Controllers\Api\RealEstateController::class)->group(function () {
            Route::get('/favorites', 'favorites');
            Route::post('/listings/{id}/favorite', 'addFavorite')->whereNumber('id');
            Route::delete('/listings/{id}/favorite', 'removeFavorite')->whereNumber('id');
            Route::post('/listings/{id}/contact', 'contact')->whereNumber('id');
            Route::get('/alert', 'alert');
            Route::put('/alert', 'saveAlert');
            Route::post('/project-requests', 'storeProjectRequest');
        });

        // Réservations immobilières : paiement, suivi, contrat et facture.
        Route::prefix('real-estate')->controller(\App\Http\Controllers\Api\RealEstateReservationController::class)->group(function () {
            Route::post('/listings/{id}/reservations', 'store')->whereNumber('id');
            Route::get('/reservations', 'index');
            Route::get('/reservations/{id}', 'show')->whereNumber('id');
            Route::get('/reservations/{id}/payment-status', 'paymentStatus')->whereNumber('id');
            Route::post('/reservations/{id}/confirm', 'confirm')->whereNumber('id');
            Route::get('/reservations/{id}/documents/{kind}', 'document')->whereNumber('id')->whereIn('kind', ['contract', 'invoice']);
            Route::get('/landlord/reservations', 'received');
            Route::get('/dispute-reasons', 'disputeReasons');
            Route::post('/reservations/{id}/dispute', 'openDispute')->whereNumber('id');
            Route::post('/reservations/{id}/dispute/evidence', 'addDisputeEvidence')->whereNumber('id');
        });

        // Espace bailleur : vérification du profil et maisons à louer.
        Route::prefix('real-estate/landlord')->controller(\App\Http\Controllers\Api\RealEstateLandlordController::class)->group(function () {
            Route::get('/verification', 'verification');
            Route::post('/verification', 'submitVerification');
            Route::post('/price-preview', 'pricePreview');
            Route::get('/listings', 'listings');
            Route::post('/listings', 'store');
            Route::get('/listings/{id}', 'show')->whereNumber('id');
            Route::put('/listings/{id}', 'update')->whereNumber('id');
            Route::delete('/listings/{id}', 'destroy')->whereNumber('id');
            Route::post('/listings/{id}/submit', 'submit')->whereNumber('id');
            Route::post('/listings/{id}/reopen', 'reopen')->whereNumber('id');
            Route::post('/listings/{id}/media', 'uploadMedia')->whereNumber('id');
            Route::delete('/listings/{id}/media/{mediaId}', 'deleteMedia')->whereNumber('id')->whereNumber('mediaId');
        });

        Route::prefix('conversations')->group(function () {
            Route::get('/', [ConversationController::class, 'index']);
            Route::post('/start', [ConversationController::class, 'startOrGet']);
            Route::get('/{id}/messages', [ConversationController::class, 'messages']);
            Route::post('/{id}/messages', [ConversationController::class, 'sendMessage']);
            Route::post('/{id}/typing', [ConversationController::class, 'typing']);
            Route::post('/{id}/hide', [ConversationController::class, 'hide']);
        });

        // User online status
        Route::post('/user/online-status', [ConversationController::class, 'updateOnlineStatus']);

        // ============================================
        // DEVICE TOKENS & NOTIFICATIONS (FCM)
        // ============================================

        // Device tokens management
        Route::prefix('device-tokens')->group(function () {
            Route::get('/', [DeviceTokenController::class, 'index']);
            Route::post('/', [DeviceTokenController::class, 'store']);
            Route::delete('/{id}', [DeviceTokenController::class, 'destroy']);
            Route::delete('/by-token/delete', [DeviceTokenController::class, 'deleteByToken']);
            Route::post('/{id}/deactivate', [DeviceTokenController::class, 'deactivate']);
            Route::post('/{id}/activate', [DeviceTokenController::class, 'activate']);
        });

        // Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/digests/{date}', [\App\Http\Controllers\Api\NotificationDigestController::class, 'show']);
            Route::get('/preferences', [\App\Http\Controllers\Api\NotificationPreferenceController::class, 'show']);
            Route::put('/preferences', [\App\Http\Controllers\Api\NotificationPreferenceController::class, 'update']);
            Route::get('/diagnostics', [\App\Http\Controllers\Api\NotificationPreferenceController::class, 'diagnostics']);
            // Get user notifications (history)
            Route::get('/', [NotificationController::class, 'index']);
            Route::get('/unread', [NotificationController::class, 'unread']);
            Route::get('/unread-count', [NotificationController::class, 'unreadCount']);

            // Mark notifications as read
            Route::post('/{id}/mark-as-read', [NotificationController::class, 'markAsRead']);
            Route::post('/mark-all-as-read', [NotificationController::class, 'markAllAsRead']);

            // Delete notifications
            Route::delete('/{id}', [NotificationController::class, 'destroy']);
            Route::delete('/', [NotificationController::class, 'destroyAll']);

            // Send test notification to yourself
            Route::post('/test', [NotificationController::class, 'sendTestNotification']);

            // Envoi à d'autres utilisateurs : compte admin uniquement.
            Route::middleware('api.admin')->group(function () {
                Route::post('/send-to-user', [NotificationController::class, 'sendToUser']);
                Route::post('/send-to-users', [NotificationController::class, 'sendToUsers']);
                Route::post('/send-to-all', [NotificationController::class, 'sendToAll']);
                Route::post('/send-to-topic', [NotificationController::class, 'sendToTopic']);
            });
        });
    });
});

// ============================================
// MY VOICE / POSTS ROUTES (auth:sanctum)
// ============================================

use App\Http\Controllers\Api\PostCommentController;

Route::middleware('auth:sanctum')->prefix('v1/posts')->group(function () {
    // Posts CRUD
    Route::get('/', [PostController::class, 'index']);
    Route::get('/my-posts', [PostController::class, 'myPosts']);
    Route::post('/', [PostController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/{id}', [PostController::class, 'show']);
    Route::put('/{id}', [PostController::class, 'update']);
    Route::delete('/{id}', [PostController::class, 'destroy']);

    // Post Reactions (like/dislike)
    Route::post('/{id}/react', [PostController::class, 'react']);
    Route::delete('/{id}/react', [PostController::class, 'unreact']);

    // Comments
    Route::get('/{postId}/comments', [PostCommentController::class, 'index']);
    Route::post('/{postId}/comments', [PostCommentController::class, 'store'])->middleware('throttle:40,1');
    Route::put('/{postId}/comments/{commentId}', [PostCommentController::class, 'update']);
    Route::delete('/{postId}/comments/{commentId}', [PostCommentController::class, 'destroy']);

    // Comment Reactions (like only)
    Route::post('/{postId}/comments/{commentId}/react', [PostCommentController::class, 'react']);
    Route::delete('/{postId}/comments/{commentId}/react', [PostCommentController::class, 'unreact']);
});

// ============================================
// DIASPO EXCHANGE ROUTES (auth:sanctum)
// ============================================

use App\Http\Controllers\Api\DiaspoOfferController;

Route::middleware('auth:sanctum')->prefix('v1/diaspo')->group(function () {
    // Verification
    Route::post('/upload-verification', [DiaspoOfferController::class, 'uploadVerificationDocument']);
    Route::get('/verification-status', [DiaspoOfferController::class, 'getVerificationStatus']);

    // Offers
    Route::get('/offers', [DiaspoOfferController::class, 'index']);
    Route::get('/offers/my-offers', [DiaspoOfferController::class, 'myOffers']);
    Route::post('/offers', [DiaspoOfferController::class, 'store']);
    Route::get('/offers/{id}', [DiaspoOfferController::class, 'show']);
    Route::put('/offers/{id}', [DiaspoOfferController::class, 'update']);
    Route::delete('/offers/{id}', [DiaspoOfferController::class, 'destroy']);

    // Réservations : servies par DiaspoController (flux de paiement KPay direct),
    // déclarées dans le groupe /v1 plus haut. L'ancien flux wallet de
    // DiaspoBookingController (basé sur la colonne morte freemopay_wallet_balance) est
    // retiré au profit du paiement KPay pour lequel le mobile est construit.
});

// ============================================
// STRIPE CONNECT — onboarding vendeur (auth:sanctum)
// ============================================

Route::middleware('auth:sanctum')->prefix('v1/stripe/connect')->group(function () {
    Route::get('/status', [App\Http\Controllers\Api\StripeConnectController::class, 'status']);
    Route::post('/account-session', [App\Http\Controllers\Api\StripeConnectController::class, 'accountSession']);
    Route::post('/onboarding', [App\Http\Controllers\Api\StripeConnectController::class, 'onboarding']);
    // Ancien formulaire IBAN (apps non mises à jour) : renvoie un message clair.
    Route::post('/submit', [App\Http\Controllers\Api\StripeConnectController::class, 'submit']);
    Route::delete('/', [App\Http\Controllers\Api\StripeConnectController::class, 'unlink']);
});

// ============================================
// ADMIN ROUTES (auth:sanctum + admin role)
// ============================================

Route::middleware('auth:sanctum')->prefix('v1/admin')->group(function () {
    // Shop location change requests
    Route::prefix('shop-location-requests')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\ShopLocationRequestController::class, 'index']);
        Route::get('/{locationRequest}', [App\Http\Controllers\Admin\ShopLocationRequestController::class, 'show']);
        Route::post('/{locationRequest}/approve', [App\Http\Controllers\Admin\ShopLocationRequestController::class, 'approve']);
        Route::post('/{locationRequest}/reject', [App\Http\Controllers\Admin\ShopLocationRequestController::class, 'reject']);
    });

    // DIASPO verification management
    Route::prefix('diaspo')->group(function () {
        Route::get('/verifications', [App\Http\Controllers\Admin\DiaspoVerificationController::class, 'index']);
        Route::get('/verifications/{userId}', [App\Http\Controllers\Admin\DiaspoVerificationController::class, 'show']);
        Route::post('/verifications/{userId}/approve', [App\Http\Controllers\Admin\DiaspoVerificationController::class, 'approve']);
        Route::post('/verifications/{userId}/reject', [App\Http\Controllers\Admin\DiaspoVerificationController::class, 'reject']);
    });

    // Stripe Connect — validation des comptes vendeurs (IBAN)
    Route::prefix('stripe')->group(function () {
        Route::get('/accounts', [App\Http\Controllers\Admin\StripeConnectController::class, 'index']);
        Route::get('/accounts/{userId}', [App\Http\Controllers\Admin\StripeConnectController::class, 'show']);
        Route::post('/accounts/{userId}/approve', [App\Http\Controllers\Admin\StripeConnectController::class, 'approve']);
        Route::post('/accounts/{userId}/reject', [App\Http\Controllers\Admin\StripeConnectController::class, 'reject']);
    });
});

// Service Configuration Routes - DÉSACTIVÉ (utiliser /admin/settings/services à la place)
/*
Route::middleware('auth:sanctum')->prefix('v1/admin')->group(function () {
    Route::prefix('service-config')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\ServiceConfigurationController::class, 'index']);
        Route::put('/nexah', [App\Http\Controllers\Admin\ServiceConfigurationController::class, 'updateNexah']);
        Route::post('/test/{serviceName}', [App\Http\Controllers\Admin\ServiceConfigurationController::class, 'test']);
        Route::post('/test/nexah/sms', [App\Http\Controllers\Admin\ServiceConfigurationController::class, 'sendTestNexah']);
        Route::post('/test/nexah/otp', [App\Http\Controllers\Admin\ServiceConfigurationController::class, 'sendTestOtp']);
        Route::post('/{serviceName}/toggle', [App\Http\Controllers\Admin\ServiceConfigurationController::class, 'toggle']);
    });
});
*/