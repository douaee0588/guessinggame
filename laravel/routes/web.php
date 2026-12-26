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
use App\Http\Controllers\PaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Routes de SYNKRA.
| Les pages à formulaire acceptent GET (afficher) et POST (enregistrer) ; le middleware « web » vérifie le jeton CSRF.
| Les anciennes adresses en .php sont redirigées à la fin de ce fichier.
*/

Route::redirect('/', 'accueil')->name('home');

// Pages publiques
Route::get('accueil', [PlatformController::class, 'home'])->name('platform');
Route::get('entreprises', [PlatformController::class, 'businesses'])->name('entreprises');
Route::match(['get', 'post'], 'assistant', [PlatformController::class, 'assistant'])->name('assistant');

// Connexion et inscription
Route::match(['get', 'post'], 'connexion', [AuthController::class, 'login'])->name('login');
Route::match(['get', 'post'], 'connexion/code', [AuthController::class, 'twoFactor'])->name('two-factor');
Route::match(['get', 'post'], 'deconnexion', [AuthController::class, 'logout'])->name('logout');
Route::match(['get', 'post'], 'mot-de-passe-oublie', [PasswordController::class, 'forgotPassword'])->name('forgot-password');
Route::match(['get', 'post'], 'nouveau-mot-de-passe', [PasswordController::class, 'resetPassword'])->name('reset-password');
Route::match(['get', 'post'], 'verifier-email', [AuthController::class, 'verifyEmail'])->name('verify-email');
Route::match(['get', 'post'], 'inscription-professionnelle', [AuthController::class, 'professionalRegister'])->name('professional-register');

// Site public des entreprises et réservation d’un espace
Route::get('boutique', [SiteController::class, 'show'])->name('site');
// Anciennes adresses « SYNKRA Workspaces » : elles mènent à l'accueil de la plateforme.
Route::redirect('accueil-coworking', 'accueil');
Route::redirect('coworking', 'accueil');
Route::match(['get', 'post'], 'reservation', [SiteController::class, 'book'])->name('reservation');
Route::get('espaces', [SiteController::class, 'resources'])->name('resources');

// Compte et réservations du client
Route::match(['get', 'post'], 'mon-compte', [AccountController::class, 'show'])->name('account');
Route::match(['get', 'post'], 'mes-reservations', [ReservationController::class, 'index'])->name('reservations');

// Espace professionnel
Route::get('entreprise-statistiques', [DashboardController::class, 'analytics'])->name('business.analytics');
Route::match(['get', 'post'], 'devenir-client', [SettingController::class, 'customerEnroll'])->name('business.customer-enroll');
Route::get('entreprise-apparence', [DesignController::class, 'customization'])->name('business.customization');
Route::match(['get', 'post'], 'entreprise-tableau-de-bord', [DashboardController::class, 'dashboard'])->name('business.dashboard');
Route::match(['get', 'post'], 'entreprise-annuler-modifications', [PublicationController::class, 'discardChanges'])->name('business.discard-changes');
Route::get('entreprise-document', [CreationController::class, 'document'])->name('business.document');
Route::match(['get', 'post'], 'entreprise-etat', [PublicationController::class, 'lifecycle'])->name('business.lifecycle');
Route::match(['get', 'post'], 'entreprise-creation', [CreationController::class, 'onboarding'])->name('business.onboarding');
Route::match(['get', 'post'], 'entreprise-photos', [PhotoController::class, 'photos'])->name('business.photos');
Route::match(['get', 'post'], 'entreprise-publier-modifications', [PublicationController::class, 'publishChanges'])->name('business.publish-changes');
Route::match(['get', 'post'], 'entreprise-publier', [PublicationController::class, 'publish'])->name('business.publish');
Route::match(['get', 'post'], 'entreprise-espaces', [SettingController::class, 'resources'])->name('business.resources');
Route::match(['get', 'post'], 'entreprise-parametres', [SettingController::class, 'settings'])->name('business.settings');
Route::get('entreprise-apercu', [DesignController::class, 'sitePreview'])->name('business.site-preview');
Route::match(['get', 'post'], 'entreprise-site', [DesignController::class, 'siteSettings'])->name('business.site-settings');
Route::match(['get', 'post'], 'entreprise-verification', [CreationController::class, 'verification'])->name('business.verification');
Route::match(['get', 'post'], 'devenir-professionnel', [ProfessionalController::class, 'enrollment'])->name('professional-enrollment');
Route::get('espace-professionnel', [ProfessionalController::class, 'workspace'])->name('professional-workspace');

// Connexion réservée aux administrateurs
Route::match(['get', 'post'], 'admin/connexion', [AuthController::class, 'adminLogin'])->name('admin.login');

// Administration : réservée au rôle synkra_admin
Route::middleware(['auth', 'role:synkra_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('entreprises', [AdminController::class, 'businesses'])->name('businesses');
    Route::match(['get', 'post'], 'entreprises/{publicId}', [AdminController::class, 'business'])->where('publicId', ADDRESS_ID)->name('business');
    Route::match(['get', 'post'], 'utilisateurs/{publicId}', [AdminController::class, 'user'])->where('publicId', ADDRESS_ID)->name('user');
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
        Route::match(['get', 'post'], 'gerer', [PromoCodeController::class, 'manage'])->name('manage');
    });

    // Réclamations
    Route::match(['get', 'post'], 'reclamations', [ComplaintController::class, 'index'])->name('complaints.index');

    // Profil, sécurité, aide et factures
    Route::match(['get', 'post'], 'securite', [SecurityController::class, 'index'])->name('security');
    Route::get('aide', [SecurityController::class, 'help'])->name('help');
    Route::get('factures', [InvoiceController::class, 'mine'])->name('invoices.mine');
    Route::get('factures/entreprise', [InvoiceController::class, 'business'])->name('invoices.business');
    Route::match(['get', 'post'], 'paiement/{kind}/{publicId}', [PaymentController::class, 'show'])->whereIn('kind', ADDRESS_ORDERS)->where('publicId', ADDRESS_ID)->name('payments.show');
    Route::post('factures/entreprise/paiement-recu', [PaymentController::class, 'received'])->name('payments.received');
    Route::get('factures/{kind}/{publicId}', [InvoiceController::class, 'show'])->whereIn('kind', ADDRESS_ORDERS)->where('publicId', ADDRESS_ID)->name('invoices.show');

    // Points de fidélité, horaires, liste d'attente
    Route::match(['get', 'post'], 'fidelite/mes-points', [LoyaltyController::class, 'mine'])->name('loyalty.mine');
    Route::match(['get', 'post'], 'fidelite/programme', [LoyaltyController::class, 'manage'])->name('loyalty.manage');
    Route::match(['get', 'post'], 'horaires', [OpeningController::class, 'manage'])->name('opening.manage');
    Route::match(['get', 'post'], 'liste-attente', [WaitingController::class, 'index'])->name('waiting.index');
    Route::post('liste-attente/ajouter', [WaitingController::class, 'join'])->name('waiting.join');

    // Avis
    Route::prefix('avis')->name('reviews.')->group(function () {
        Route::match(['get', 'post'], 'gerer', [ReviewController::class, 'manage'])->name('manage');
        Route::get('mes-avis', [ReviewController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'ecrire', [ReviewController::class, 'write'])->name('write');
    });

    // Favoris
    Route::prefix('favoris')->name('favorites.')->group(function () {
        Route::get('/', [FavoriteController::class, 'index'])->name('index');
    });

    // Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::match(['get', 'post'], '/', [NotificationController::class, 'index'])->name('index');
        Route::match(['get', 'post'], 'preferences', [NotificationController::class, 'preferences'])->name('preferences');
        Route::match(['get', 'post'], 'rappels', [NotificationController::class, 'reminders'])->name('reminders');
    });

    // Fichier clients
    Route::prefix('clients')->name('crm.')->group(function () {
        Route::match(['get', 'post'], 'fiche', [CustomerController::class, 'customer'])->name('customer');
        Route::match(['get', 'post'], 'liste', [CustomerController::class, 'customers'])->name('customers');
    });

    // Statistiques
    Route::prefix('statistiques')->name('analytics.')->group(function () {
        Route::get('tableau-de-bord', [AnalyticsController::class, 'dashboard'])->name('dashboard');
        Route::get('export', [AnalyticsController::class, 'export'])->name('export');
    });

    // Location de véhicules
    Route::prefix('vehicules')->name('cars.')->group(function () {
        Route::get('agences', [CarRentalController::class, 'agencies'])->name('agencies');
        Route::get('agence', [CarRentalController::class, 'agency'])->name('agency');
        Route::match(['get', 'post'], 'reserver', [CarRentalController::class, 'book'])->name('book');
        Route::match(['get', 'post'], 'ma-flotte', [CarRentalController::class, 'fleet'])->name('fleet');
        Route::match(['get', 'post'], 'mes-locations', [CarRentalController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'demandes', [CarRentalController::class, 'rentals'])->name('rentals');
        Route::get('recherche', [CarRentalController::class, 'search'])->name('search');
    });

    // Cuisine marocaine, traiteur et pâtisserie
    Route::prefix('cuisine')->name('food.')->group(function () {
        Route::match(['get', 'post'], 'ma-carte', [MoroccanFoodController::class, 'menu'])->name('menu');
        Route::match(['get', 'post'], 'mes-repas', [MoroccanFoodController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'commander', [MoroccanFoodController::class, 'order'])->name('order');
        Route::match(['get', 'post'], 'demandes', [MoroccanFoodController::class, 'orders'])->name('orders');
    });

    // Chef à domicile
    Route::prefix('chef')->name('chef.')->group(function () {
        Route::match(['get', 'post'], 'reserver', [PrivateChefController::class, 'book'])->name('book');
        Route::match(['get', 'post'], 'demandes', [PrivateChefController::class, 'bookings'])->name('bookings');
        Route::match(['get', 'post'], 'mon-profil', [PrivateChefController::class, 'chef'])->name('chef');
        Route::match(['get', 'post'], 'mes-reservations', [PrivateChefController::class, 'mine'])->name('mine');
    });

    // Caftans, tenues, vélos et scooters
    Route::prefix('location')->name('items.')->group(function () {
        Route::match(['get', 'post'], 'articles', [ItemRentalController::class, 'browse'])->name('browse');
        Route::match(['get', 'post'], 'gerer-articles', [ItemRentalController::class, 'items'])->name('items');
        Route::match(['get', 'post'], 'mes-locations', [ItemRentalController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'demandes', [ItemRentalController::class, 'rentals'])->name('rentals');
    });

    // Cours de cuisine et excursions
    Route::prefix('activites')->name('experiences.')->group(function () {
        Route::match(['get', 'post'], 'decouvrir', [ExperienceController::class, 'browse'])->name('browse');
        Route::match(['get', 'post'], 'gerer', [ExperienceController::class, 'manage'])->name('manage');
        Route::match(['get', 'post'], 'mes-activites', [ExperienceController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'participants', [ExperienceController::class, 'participants'])->name('participants');
    });

    // Hammam, studio photo et chauffeur
    Route::prefix('rendez-vous')->name('appointments.')->group(function () {
        Route::match(['get', 'post'], 'agenda', [AppointmentController::class, 'agenda'])->name('agenda');
        Route::match(['get', 'post'], 'reserver', [AppointmentController::class, 'browse'])->name('browse');
        Route::match(['get', 'post'], 'mes-rendez-vous', [AppointmentController::class, 'mine'])->name('mine');
        Route::match(['get', 'post'], 'prestations', [AppointmentController::class, 'services'])->name('services');
    });

    // Salles et coworking
    Route::prefix('salles')->name('rooms.')->group(function () {
        Route::match(['get', 'post'], 'reserver', [RoomController::class, 'browse'])->name('browse');
    });

    // Offres spéciales
    Route::prefix('offres')->name('offers.')->group(function () {
        Route::match(['get', 'post'], 'gerer', [SpecialOfferController::class, 'manage'])->name('manage');
    });
});

// Adresses d'avant (« platform », « business-photos »…) : redirigées vers la nouvelle.
foreach (config('anciennes') as $old => $name) {
    Route::get($old, fn (Request $request) => redirect()->to(route($name) . (($query = $request->getQueryString()) ? '?' . $query : ''), 301));
}

// Anciennes adresses (« modules/40-item-rental/mine.php?… ») : redirigées vers la nouvelle page.
Route::get('{old}', function (Request $request, string $old) {
    $route = config('legacy')[$old] ?? ['index.html' => 'home', 'login.html' => 'login'][$old] ?? null;
    if ($route === null) abort(404);
    $query = $request->getQueryString();
    return redirect()->to(route($route) . ($query ? '?' . $query : ''), 301);
})->where('old', '.*\.(php|html)')->name('legacy');
