<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarRentalController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\Entreprise\CreationController;
use App\Http\Controllers\Entreprise\DashboardController;
use App\Http\Controllers\Entreprise\DesignController;
use App\Http\Controllers\Entreprise\PhotoController;
use App\Http\Controllers\Entreprise\PublicationController;
use App\Http\Controllers\Entreprise\SettingController;
use App\Http\Controllers\ExperienceController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ItemRentalController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\MoroccanFoodController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\PrivateChefController;
use App\Http\Controllers\ProfessionalController;
use App\Http\Controllers\PromoCodeController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SpecialOfferController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\OpeningController;
use App\Http\Controllers\WaitingController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\SecurityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Routes de SYNKRA.
| Les pages à formulaire acceptent GET (afficher) et POST (enregistrer) ; le middleware « web » vérifie le jeton CSRF.
| Les anciennes adresses en .php sont redirigées à la fin de ce fichier.
*/

Route::redirect('/', 'platform')->name('home');

// Pages publiques
Route::get('platform', [PlatformController::class, 'home'])->name('platform');
Route::get('entreprises', [PlatformController::class, 'businesses'])->name('entreprises');
Route::match(['get', 'post'], 'assistant', [PlatformController::class, 'assistant'])->name('assistant');

// Connexion et inscription
Route::match(['get', 'post'], 'login', [AuthController::class, 'login'])->name('login');
Route::match(['get', 'post'], 'connexion-code', [AuthController::class, 'twoFactor'])->name('two-factor');
Route::match(['get', 'post'], 'logout', [AuthController::class, 'logout'])->name('logout');
Route::match(['get', 'post'], 'forgot-password', [PasswordController::class, 'forgotPassword'])->name('forgot-password');
Route::match(['get', 'post'], 'reset-password', [PasswordController::class, 'resetPassword'])->name('reset-password');
Route::match(['get', 'post'], 'verify-email', [AuthController::class, 'verifyEmail'])->name('verify-email');
Route::match(['get', 'post'], 'professional-register', [AuthController::class, 'professionalRegister'])->name('professional-register');

// Site public des entreprises et réservation d’un espace
Route::get('site', [SiteController::class, 'show'])->name('site');
Route::get('accueil-coworking', [SiteController::class, 'legacy'])->name('site.legacy');
Route::get('coworking', [SiteController::class, 'legacy'])->name('coworking');
Route::match(['get', 'post'], 'reservation', [SiteController::class, 'book'])->name('reservation');
Route::get('resources', [SiteController::class, 'resources'])->name('resources');

// Compte et réservations du client
Route::match(['get', 'post'], 'account', [AccountController::class, 'show'])->name('account');
Route::match(['get', 'post'], 'reservations', [ReservationController::class, 'index'])->name('reservations');

// Espace professionnel
Route::get('business-analytics', [DashboardController::class, 'analytics'])->name('business.analytics');
Route::match(['get', 'post'], 'business-customer-enroll', [SettingController::class, 'customerEnroll'])->name('business.customer-enroll');
Route::get('business-customization', [DesignController::class, 'customization'])->name('business.customization');
Route::match(['get', 'post'], 'business-dashboard', [DashboardController::class, 'dashboard'])->name('business.dashboard');
Route::match(['get', 'post'], 'business-discard-changes', [PublicationController::class, 'discardChanges'])->name('business.discard-changes');
Route::get('business-document', [CreationController::class, 'document'])->name('business.document');
Route::match(['get', 'post'], 'business-lifecycle', [PublicationController::class, 'lifecycle'])->name('business.lifecycle');
Route::match(['get', 'post'], 'business-onboarding', [CreationController::class, 'onboarding'])->name('business.onboarding');
Route::match(['get', 'post'], 'business-photos', [PhotoController::class, 'photos'])->name('business.photos');
Route::match(['get', 'post'], 'business-publish-changes', [PublicationController::class, 'publishChanges'])->name('business.publish-changes');
Route::match(['get', 'post'], 'business-publish', [PublicationController::class, 'publish'])->name('business.publish');
Route::match(['get', 'post'], 'business-resources', [SettingController::class, 'resources'])->name('business.resources');
Route::match(['get', 'post'], 'business-settings', [SettingController::class, 'settings'])->name('business.settings');
Route::get('business-site-preview', [DesignController::class, 'sitePreview'])->name('business.site-preview');
Route::match(['get', 'post'], 'business-site-settings', [DesignController::class, 'siteSettings'])->name('business.site-settings');
Route::match(['get', 'post'], 'business-verification', [CreationController::class, 'verification'])->name('business.verification');
Route::match(['get', 'post'], 'professional-enrollment', [ProfessionalController::class, 'enrollment'])->name('professional-enrollment');
Route::get('professional-workspace', [ProfessionalController::class, 'workspace'])->name('professional-workspace');

// Administration : réservée au rôle synkra_admin
Route::middleware(['auth', 'role:synkra_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('entreprises', [AdminController::class, 'businesses'])->name('businesses');
    Route::match(['get', 'post'], 'entreprises/{publicId}', [AdminController::class, 'business'])->whereUuid('publicId')->name('business');
    Route::match(['get', 'post'], 'utilisateurs/{publicId}', [AdminController::class, 'user'])->whereUuid('publicId')->name('user');
    Route::match(['get', 'post'], 'equipe', [AdminController::class, 'team'])->name('team');
    Route::get('journal', [AdminController::class, 'journal'])->name('journal');
    Route::get('utilisateurs', [AdminController::class, 'users'])->name('users');
    Route::get('commandes', [AdminController::class, 'orders'])->name('orders');
    Route::match(['get', 'post'], 'reclamations', [AdminController::class, 'complaints'])->name('complaints');
    Route::match(['get', 'post'], 'annonces', [AdminController::class, 'announcements'])->name('announcements');
    Route::match(['get', 'post'], 'services', [AdminController::class, 'categories'])->name('categories');
    Route::get('alertes', [AdminController::class, 'alerts'])->name('alerts');
    Route::get('rapport', [AdminController::class, 'report'])->name('report');
    Route::get('export', [AdminController::class, 'export'])->name('export');
    Route::match(['get', 'post'], 'demandes', [AdminController::class, 'index'])->name('index');
    Route::get('document', [AdminController::class, 'document'])->name('document');
});

// Pages légales
Route::prefix('legal')->name('legal.')->group(function () {
    Route::get('terms', [LegalController::class, 'terms'])->name('terms');
    Route::get('privacy', [LegalController::class, 'privacy'])->name('privacy');
    Route::get('cookies', [LegalController::class, 'cookies'])->name('cookies');
    Route::get('notice', [LegalController::class, 'notice'])->name('notice');
});

// Services ouverts à tous (la page demande la connexion seulement si l’action l’exige)
Route::match(['get', 'post'], 'codes-promo/check', [PromoCodeController::class, 'check'])->name('promo.check');
Route::get('avis/api', [ReviewController::class, 'api'])->name('reviews.api');
Route::match(['get', 'post'], 'favoris/toggle', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

// Services : il faut être connecté
Route::middleware('auth')->group(function () {
    // Tous les services
    Route::prefix('services')->name('services.')->group(function () {
        Route::get('/', [ServiceController::class, 'index'])->name('index');
    });

    // Codes promo
    Route::prefix('codes-promo')->name('promo.')->group(function () {
        Route::match(['get', 'post'], 'manage', [PromoCodeController::class, 'manage'])->name('manage');
    });

    // Réclamations
    Route::match(['get', 'post'], 'reclamations', [ComplaintController::class, 'index'])->name('complaints.index');

    // Profil, sécurité, aide et factures
    Route::match(['get', 'post'], 'securite', [SecurityController::class, 'index'])->name('security');
    Route::get('aide', [SecurityController::class, 'help'])->name('help');
    Route::get('factures', [InvoiceController::class, 'mine'])->name('invoices.mine');
    Route::get('factures/entreprise', [InvoiceController::class, 'business'])->name('invoices.business');
    Route::get('factures/{kind}/{publicId}', [InvoiceController::class, 'show'])->whereUuid('publicId')->name('invoices.show');

    // Points de fidélité, horaires, liste d'attente
    Route::match(['get', 'post'], 'fidelite/mes-points', [LoyaltyController::class, 'mine'])->name('loyalty.mine');
    Route::match(['get', 'post'], 'fidelite/programme', [LoyaltyController::class, 'manage'])->name('loyalty.manage');
    Route::match(['get', 'post'], 'horaires', [OpeningController::class, 'manage'])->name('opening.manage');
    Route::match(['get', 'post'], 'liste-attente', [WaitingController::class, 'index'])->name('waiting.index');
    Route::post('liste-attente/ajouter', [WaitingController::class, 'join'])->name('waiting.join');

    // Avis
    Route::prefix('avis')->name('reviews.')->group(function () {
        Route::match(['get', 'post'], 'manage', [ReviewController::class, 'manage'])->name('manage');
        Route::get('mine', [ReviewController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'write', [ReviewController::class, 'write'])->name('write');
    });

    // Favoris
    Route::prefix('favoris')->name('favorites.')->group(function () {
        Route::get('/', [FavoriteController::class, 'index'])->name('index');
    });

    // Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::match(['get', 'post'], '/', [NotificationController::class, 'index'])->name('index');
        Route::match(['get', 'post'], 'preferences', [NotificationController::class, 'preferences'])->name('preferences');
        Route::match(['get', 'post'], 'reminders', [NotificationController::class, 'reminders'])->name('reminders');
    });

    // Fichier clients
    Route::prefix('clients')->name('crm.')->group(function () {
        Route::match(['get', 'post'], 'customer', [CustomerController::class, 'customer'])->name('customer');
        Route::match(['get', 'post'], 'customers', [CustomerController::class, 'customers'])->name('customers');
    });

    // Statistiques
    Route::prefix('statistiques')->name('analytics.')->group(function () {
        Route::get('dashboard', [AnalyticsController::class, 'dashboard'])->name('dashboard');
        Route::get('export', [AnalyticsController::class, 'export'])->name('export');
    });

    // Location de véhicules
    Route::prefix('vehicules')->name('cars.')->group(function () {
        Route::get('agencies', [CarRentalController::class, 'agencies'])->name('agencies');
        Route::get('agency', [CarRentalController::class, 'agency'])->name('agency');
        Route::match(['get', 'post'], 'book', [CarRentalController::class, 'book'])->name('book');
        Route::match(['get', 'post'], 'fleet', [CarRentalController::class, 'fleet'])->name('fleet');
        Route::match(['get', 'post'], 'mine', [CarRentalController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'rentals', [CarRentalController::class, 'rentals'])->name('rentals');
        Route::get('search', [CarRentalController::class, 'search'])->name('search');
    });

    // Cuisine marocaine, traiteur et pâtisserie
    Route::prefix('cuisine')->name('food.')->group(function () {
        Route::match(['get', 'post'], 'menu', [MoroccanFoodController::class, 'menu'])->name('menu');
        Route::match(['get', 'post'], 'mine', [MoroccanFoodController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'order', [MoroccanFoodController::class, 'order'])->name('order');
        Route::match(['get', 'post'], 'orders', [MoroccanFoodController::class, 'orders'])->name('orders');
    });

    // Chef à domicile
    Route::prefix('chef')->name('chef.')->group(function () {
        Route::match(['get', 'post'], 'book', [PrivateChefController::class, 'book'])->name('book');
        Route::match(['get', 'post'], 'bookings', [PrivateChefController::class, 'bookings'])->name('bookings');
        Route::match(['get', 'post'], 'chef', [PrivateChefController::class, 'chef'])->name('chef');
        Route::match(['get', 'post'], 'mine', [PrivateChefController::class, 'mine'])->name('mine');
    });

    // Caftans, tenues, vélos et scooters
    Route::prefix('location')->name('items.')->group(function () {
        Route::match(['get', 'post'], 'browse', [ItemRentalController::class, 'browse'])->name('browse');
        Route::match(['get', 'post'], 'items', [ItemRentalController::class, 'items'])->name('items');
        Route::match(['get', 'post'], 'mine', [ItemRentalController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'rentals', [ItemRentalController::class, 'rentals'])->name('rentals');
    });

    // Cours de cuisine et excursions
    Route::prefix('activites')->name('experiences.')->group(function () {
        Route::match(['get', 'post'], 'browse', [ExperienceController::class, 'browse'])->name('browse');
        Route::match(['get', 'post'], 'manage', [ExperienceController::class, 'manage'])->name('manage');
        Route::match(['get', 'post'], 'mine', [ExperienceController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'participants', [ExperienceController::class, 'participants'])->name('participants');
    });

    // Hammam, studio photo et chauffeur
    Route::prefix('rendez-vous')->name('appointments.')->group(function () {
        Route::match(['get', 'post'], 'agenda', [AppointmentController::class, 'agenda'])->name('agenda');
        Route::match(['get', 'post'], 'browse', [AppointmentController::class, 'browse'])->name('browse');
        Route::match(['get', 'post'], 'mine', [AppointmentController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'services', [AppointmentController::class, 'services'])->name('services');
    });

    // Salles et coworking
    Route::prefix('salles')->name('rooms.')->group(function () {
        Route::match(['get', 'post'], 'browse', [RoomController::class, 'browse'])->name('browse');
    });

    // Offres spéciales
    Route::prefix('offres')->name('offers.')->group(function () {
        Route::match(['get', 'post'], 'manage', [SpecialOfferController::class, 'manage'])->name('manage');
    });
});

// Anciennes adresses (« modules/40-item-rental/mine.php?… ») : redirigées vers la nouvelle page.
Route::get('{old}', function (Request $request, string $old) {
    $route = config('legacy')[$old] ?? ['index.html' => 'home', 'login.html' => 'login'][$old] ?? null;
    if ($route === null) abort(404);
    $query = $request->getQueryString();
    return redirect()->to(route($route) . ($query ? '?' . $query : ''), 301);
})->where('old', '.*\.(php|html)')->name('legacy');
