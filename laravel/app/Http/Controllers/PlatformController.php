<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use PDO;
use Throwable;

class PlatformController extends Controller
{
    /**
    * SYNKRA — interface client : tous les services, présentés par famille.
    * L'interface entreprise est sur entreprises.php ; l'administration n'apparaît
    * que dans le menu d'un compte administrateur.
    */
    public function home()
    {
        $ctx = platform_page_context();

        /** [nom, phrase, photo, 'cover' ou 'contain', lien] par famille */
        $families = [
            ['Réserver', 'une salle, un véhicule, un chef', [
                ['Salles et coworking', 'Un bureau pour la journée, une salle pour votre réunion de demain.', 'assets/images/salle-reunion-lumineuse.jpg', 'cover', route('rooms.browse')],
                ['Location de voitures', 'Citadines, 4x4 et voitures anciennes de collection, par agence.', 'assets/cars/photos/ford-bronco--hot-pepper-red.webp', 'contain', route('cars.agencies') . '?kind=car'],
                ['Motos et scooters', 'Le scooter pour la ville, la moto pour la route de l’Atlas.', 'assets/cars/photos/honda-cbr250rr--noir.webp', 'contain', route('cars.agencies') . '?kind=moto'],
                ['Quads', 'Désert, palmeraie, montagne : le quad qu’il vous faut.', 'assets/cars/photos/cfmoto-cforce-1000-touring--noir.webp', 'contain', route('cars.agencies') . '?kind=quad'],
                ['Chef à domicile', 'Un chef cuisine chez vous : dîner, ftour, henné, anniversaire.', 'assets/chef/photos/service.webp', 'cover', route('chef.book')],
            ]],
            ['Commander', 'à table, à emporter, pour la fête', [
                ['Cuisine marocaine', 'Tajines, couscous, pastilla, harira, livrés ou à emporter.', 'assets/food/photos/couscous-7.webp', 'cover', route('food.order')],
                ['Traiteur et réceptions', 'Mariages, fiançailles, aqiqa : buffets et service pour tous vos invités.', 'assets/food/photos/nour-buffet-jardin.webp', 'cover', route('food.order') . '?type=traiteur'],
                ['Pâtisserie marocaine', 'Cornes de gazelle, chebakia, ghriba et plateaux sur commande.', 'assets/food/photos/chebakia.webp', 'cover', route('food.order') . '?type=patisserie'],
            ]],
            ['Louer', 'pour un grand jour ou une balade', [
                ['Caftans et tenues', 'Caftan, takchita, djellaba et parures pour les grands jours.', 'assets/outfits/photos/temara-caftan-blanc.webp', 'cover', route('items.browse') . '?type=outfit_rental'],
                ['Vélos et scooters', 'Vélo de ville ou électrique, à la journée, le long de la mer.', 'assets/bikes/photos/velos-plage.webp', 'cover', route('items.browse') . '?type=bike_scooter'],
            ]],
            ['Vivre', 'apprendre, explorer, prendre soin de soi', [
                ['Excursions et guides', 'Nuit sous les étoiles, Atlas, médina : votre place avec un guide.', 'assets/experiences/photos/desert-camp-feu.webp', 'cover', route('experiences.browse') . '?type=desert_tours'],
                ['Cours de cuisine', 'Le tajine, le pain et les pâtisseries, appris avec une cheffe.', 'assets/experiences/photos/cuisine-preparation.webp', 'cover', route('experiences.browse') . '?type=cooking_class'],
                ['Hammam et spa', 'Hammam, gommage au savon noir, massage à l’argan.', 'assets/spa/photos/hammam.webp', 'cover', route('appointments.browse') . '?type=hammam_spa'],
                ['Studio photo', 'Portrait, séance famille, photo professionnelle.', 'assets/studio/photos/plateau-blanc.webp', 'cover', route('appointments.browse') . '?type=photo_studio'],
                ['Chauffeur privé', 'Transfert aéroport ou chauffeur pour toute la journée.', 'assets/driver/photos/berline-van.webp', 'cover', route('appointments.browse') . '?type=driver_service'],
            ]],
        ];
        $promises = [
            ['check', 'Confirmé par e-mail', 'Chaque demande est enregistrée, puis confirmée par le professionnel.'],
            ['tag', 'Prix affichés', 'Vous voyez le prix avant de réserver. Pas de surprise sur place.'],
            ['star', 'Avis vérifiés', 'Seuls les clients qui ont vraiment réservé peuvent laisser un avis.'],
            ['calendar', 'Tout dans un compte', 'Réservations, commandes, locations : tout se suit au même endroit.'],
        ];
        $exploreUrl = $ctx['user'] ? route('services.index') : route('login') . '?theme=platform&mode=signup&next=platform';

        return $this->platformPage('platform.platform', compact('ctx', 'families', 'promises'), $ctx, 'SYNKRA — Le Maroc qui vous fait envie, réservé en un clic',
            'Salles, voitures, tajines, caftans, hammam, excursions : réservez et commandez auprès des meilleurs professionnels marocains.',
            [['Services', '#services'], ['Pourquoi SYNKRA', '#confiance']], ['Vous êtes une entreprise ?', route('entreprises')],
            $ctx['user'] ? 'Tous les services' : 'Créer mon compte', $exploreUrl);
    }

    /**
    * SYNKRA — interface entreprise : créer son business sur la plateforme.
    * Les métiers, le studio d'identité (aperçu en direct, rien n'est enregistré),
    * les outils inclus et les trois modèles de page.
    */
    public function businesses()
    {
        $ctx = platform_page_context();
        $build = $ctx['build'];
        $mine = $ctx['mine'];

        /** clé => [métier, phrase, photo, 'cover'|'contain', nom d'exemple, phrase d'exemple, 3 prestations [nom, prix]] */
        $trades = [
            'salles' => ['Salles et coworking', 'Vos salles se réservent même pendant que vous dormez.', 'assets/images/salle-reunion-lumineuse.jpg', 'cover', 'Atlas Business Center', 'Des salles lumineuses, réservées en un clic.', [['Salle de réunion', '150 MAD / h'], ['Poste coworking', '90 MAD / jour'], ['Bureau privé', '400 MAD / jour']]],
            'vehicules' => ['Location de véhicules', 'Voitures, motos et quads : votre parc en vitrine, vos clés jamais au repos.', 'assets/cars/photos/ford-bronco--hot-pepper-red.webp', 'contain', 'Sahara Cars', 'La route est à vous, la voiture est prête.', [['Citadine', '300 MAD / jour'], ['4x4', '900 MAD / jour'], ['Quad 2 h', '600 MAD']]],
            'cuisine' => ['Cuisine marocaine', 'Votre tajine mérite plus de tables que votre salle n’en a.', 'assets/food/photos/couscous-7.webp', 'cover', 'Dar Zitoun', 'La cuisine de la maison, livrée chez vous.', [['Couscous royal', '120 MAD'], ['Tajine kefta', '85 MAD'], ['Pastilla', '140 MAD']]],
            'traiteur' => ['Traiteur et pâtisserie', 'Mariages, fiançailles, Aïd : vos commandes arrivent déjà organisées.', 'assets/food/photos/chebakia.webp', 'cover', 'Délices de Fès', 'Les douceurs de nos fêtes, sur commande.', [['Plateau 1 kg', '260 MAD'], ['Méchoui', '1 800 MAD'], ['Buffet thé', 'sur devis']]],
            'chef' => ['Chef à domicile', 'Un agenda plein, sans un seul appel manqué.', 'assets/chef/photos/service.webp', 'cover', 'Chef Salma', 'Un dîner marocain, chez vous.', [['Dîner 6 pers.', '1 500 MAD'], ['Ftour', '900 MAD'], ['Atelier', '600 MAD']]],
            'caftans' => ['Caftans et tenues', 'Chaque caftan loué, c’est une fête qui parle de vous.', 'assets/outfits/photos/temara-caftan-blanc.webp', 'cover', 'Lalla Couture', 'Le caftan de votre grand jour, en location.', [['Takchita', '800 MAD'], ['Caftan', '500 MAD'], ['Parure', '300 MAD']]],
            'velos' => ['Vélos et scooters', 'Des vélos qui roulent, pas qui attendent.', 'assets/bikes/photos/velos-plage.webp', 'cover', 'Corniche Bike', 'La ville à vélo, à votre rythme.', [['Vélo de ville', '80 MAD / jour'], ['Vélo électrique', '150 MAD / jour'], ['Scooter', '250 MAD / jour']]],
            'excursions' => ['Excursions et guides', 'Le désert se réserve avant même l’atterrissage.', 'assets/experiences/photos/desert-camp-feu.webp', 'cover', 'Merzouga Nights', 'Une nuit sous les étoiles, réservée d’avance.', [['Nuit au désert', '950 MAD'], ['Balade dromadaire', '250 MAD'], ['Atlas 1 jour', '600 MAD']]],
            'cours' => ['Cours de cuisine', 'Vos places se remplissent, votre savoir-faire se partage.', 'assets/experiences/photos/cuisine-preparation.webp', 'cover', 'L’Atelier de Lalla', 'Apprenez le tajine avec nous.', [['Cours tajine', '450 MAD'], ['Pâtisseries', '400 MAD'], ['Pain et msemen', '300 MAD']]],
            'hammam' => ['Hammam et spa', 'Des créneaux pleins, des clientes qui reviennent.', 'assets/spa/photos/hammam.webp', 'cover', 'Hammam Nour', 'Le rituel du hammam, à votre heure.', [['Hammam + gommage', '250 MAD'], ['Massage argan', '400 MAD'], ['Rituel mariée', '1 200 MAD']]],
            'studio' => ['Studio photo', 'Le planning se remplit, vous gardez l’œil dans le viseur.', 'assets/studio/photos/plateau-blanc.webp', 'cover', 'Studio Lumière', 'Votre portrait, en pleine lumière.', [['Portrait', '500 MAD'], ['Famille', '900 MAD'], ['Pro 1 h', '700 MAD']]],
            'chauffeur' => ['Chauffeur privé', 'Le client réserve en vol, vous l’attendez à l’arrivée.', 'assets/driver/photos/berline-van.webp', 'cover', 'Atlas Transfer', 'Votre chauffeur vous attend à l’arrivée.', [['Aéroport', '300 MAD'], ['Journée', '1 200 MAD'], ['Van 7 places', '1 600 MAD']]],
        ];
        $studioData = [];
        foreach ($trades as $key => $t) $studioData[$key] = ['name' => $t[4], 'tag' => t($t[5]), 'photo' => $t[2], 'cards' => array_map(static fn(array $c): array => [t($c[0]), t($c[1])], $t[6])];
        $tools = [
            ['Recevoir', 'link', 'Un lien pour réserver', 'Vos clients choisissent, réservent ou commandent eux-mêmes, de jour comme de nuit.'],
            ['Recevoir', 'calendar', 'Un agenda sans doublon', 'Chaque réservation prend sa place. Deux clients ne tombent jamais sur le même créneau.'],
            ['Fidéliser', 'bell', 'Des rappels automatiques', 'Un e-mail avant chaque visite : moins d’oublis, moins de chaises vides.'],
            ['Fidéliser', 'tag', 'Promos et fidélité', 'Codes promo, points de fidélité, parrainage : vous savez ce que chaque offre rapporte.'],
            ['Piloter', 'star', 'Des avis vérifiés', 'Seuls vos vrais clients notent. Vous répondez, tout le monde le voit.'],
            ['Piloter', 'chart', 'Vos chiffres du mois', 'Revenus, heures de pointe, services qui marchent : tout en un coup d’œil.'],
        ];
        $models = [
            ['reservation', 'calendar', 'Réservation', 'Salles, hammam, studio, chauffeur, excursions', 'assets/platform/templates/reservation-preview.webp', ['Créneaux à l’heure ou à la journée', 'Horaires d’ouverture et capacité', 'Confirmation par e-mail']],
            ['food', 'card', 'Commande', 'Cuisine, traiteur, pâtisserie', 'assets/platform/templates/food-preview.webp', ['Menu avec photos et prix', 'Livraison, à emporter ou événement', 'Suivi de chaque commande']],
            ['commerce', 'tag', 'Location', 'Véhicules, caftans, vélos', 'assets/platform/templates/commerce-preview.webp', ['Catalogue par catégorie', 'Disponibilités par dates', 'Caution et contrat']],
        ];

        return $this->platformPage('platform.entreprises', compact('build', 'key', 'mine', 'models', 'studioData', 'tools', 'trades'), $ctx, 'SYNKRA Entreprises — Votre business mérite mieux qu’un numéro WhatsApp',
            'Réservations, commandes, rendez-vous et clients réunis sur une seule page, à vos couleurs. Créez votre business sur SYNKRA.',
            [['Métiers', '#metiers'], ['Studio', '#studio'], ['Outils', '#outils'], ['Modèles', '#modeles']], ['Vous êtes client ?', route('platform')],
            $mine ? 'Gérer mon business' : ($ctx['user'] && $ctx['pro'] ? 'Mon espace pro' : 'Créer mon business'), $build);
    }

    public function assistant()
    {
        /*
         * SYNKRA — Point d'accès de l'assistant intégré.
         * POST JSON { "intent": "summary", "business_public_id": "…" } avec l'en-tête X-CSRF-Token.
         * Réservé au propriétaire de l'entreprise : renvoie un résumé chiffré et la liste des étapes restantes.
         *
         * POST JSON { "intent": "question", "question": "…", "history": […] } : question libre sur les services du site,
         * ouverte à tous les visiteurs (voir backend/assistant_ai.php).
         */

        response_header('Content-Type: application/json; charset=utf-8');
        response_header('Cache-Control: no-store');
        response_header('X-Content-Type-Options: nosniff');

        if (!request()->isMethod('POST')) return synkra_json(405, ['error' => 'method_not_allowed']);
        if (!auth_verify_csrf()) return synkra_json(403, ['error' => 'csrf', 'message' => 'Votre session a expiré. Rechargez la page.']);
        $user = auth_user();

        $raw = substr(request()->getContent(), 0, 20000);
        $input = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($input)) return synkra_json(400, ['error' => 'invalid_request']);
        $intent = is_string($input['intent'] ?? null) ? $input['intent'] : '';

        if ($intent === 'question') {
            $question = trim(is_string($input['question'] ?? null) ? $input['question'] : '');
            if ($question === '' || mb_strlen($question) > 500) return synkra_json(422, ['error' => 'invalid_request']);
            $who = $user ? 'u' . $user['id'] : 'ip' . auth_client_ip();
            request()->attributes->set('answer_lang', assistant_question_language($question, synkra_lang()));
            if (!auth_rate_allowed('assistant_question', $who, 20, 10)) return synkra_json(429, ['error' => 'rate_limited', 'message' => t('Vous avez posé beaucoup de questions. Attendez quelques minutes.')]);
            $history = [];
            foreach (array_slice(is_array($input['history'] ?? null) ? $input['history'] : [], -6) as $turn) {
                if (!is_array($turn) || !in_array($turn['role'] ?? '', ['user', 'assistant'], true) || !is_string($turn['content'] ?? null) || trim($turn['content']) === '') continue;
                if ($turn['role'] === ($history === [] ? 'assistant' : end($history)['role'])) continue; // toujours question puis réponse
                $history[] = ['role' => $turn['role'], 'content' => mb_substr($turn['content'], 0, 1500)];
            }
            if ($history !== [] && end($history)['role'] === 'user') array_pop($history);
            try {
                $catalog = assistant_catalog(auth_db());
                $answer = null;
                // Limite par jour pour tout le site : elle protège votre facture.
                $dailyLimit = max(0, (int)synkra_env('ASSISTANT_DAILY_LIMIT', '300'));
                if (assistant_ai_ready() && $dailyLimit > 0 && auth_rate_allowed('assistant_day', 'site', $dailyLimit, 1440)) {
                    $answer = assistant_ai_answer($catalog, $question, $history, synkra_lang());
                }
                $source = $answer !== null ? 'ai' : 'search';
                $answer ??= assistant_free_answer(auth_db(), $catalog, $question, $history);
                if (isset($answer['links'])) $answer['links'] = array_map(static fn(array $link): array => [$link[0], address_readable((string)$link[1])], $answer['links']);
                return synkra_json(200, ['source' => $answer === null ? 'none' : $source, 'dir' => in_array(request()->attributes->get('answer_lang'), ['ar', 'dar'], true) ? 'rtl' : 'ltr'] + ($answer ?? ['off' => false] + assistant_off_topic()));
            } catch (Throwable $e) {
                error_log('SYNKRA assistant question failed: ' . $e->getMessage());
                return synkra_json(503, ['error' => 'unavailable', 'message' => t('Je n’arrive pas à répondre pour le moment. Réessayez.')]);
            }
        }
        if (!$user) return synkra_json(401, ['error' => 'signin_required', 'message' => 'Connectez-vous pour voir le résumé de votre entreprise.']);

        $publicId = is_string($input['business_public_id'] ?? null) ? strtolower($input['business_public_id']) : '';
        if ($intent !== 'summary' || !synkra_is_uuid($publicId)) return synkra_json(422, ['error' => 'invalid_request']);
        if (!auth_rate_allowed('assistant', (string)$user['id'], 60, 10)) return synkra_json(429, ['error' => 'rate_limited', 'message' => 'Attendez un moment avant de redemander.']);

        try {
            $db = auth_db();
            if (!auth_user_has_role('business_owner')) return synkra_json(403, ['error' => 'forbidden']);
            $query = $db->prepare("SELECT b.*, ps.published_at FROM businesses b
                LEFT JOIN business_published_sites ps ON ps.business_id=b.id
                WHERE b.public_id=? AND b.owner_user_id=? LIMIT 1");
            $query->execute([$publicId, (int)$user['id']]);
            $business = $query->fetch(PDO::FETCH_ASSOC);
            if (!$business) return synkra_json(404, ['error' => 'not_found']);

            $counts = $db->prepare("SELECT
                    SUM(status='pending' AND hold_expires_at>UTC_TIMESTAMP() AND starts_at>UTC_TIMESTAMP()) AS pending,
                    SUM(status='confirmed' AND starts_at>UTC_TIMESTAMP()) AS upcoming,
                    SUM(status='confirmed' AND starts_at>=UTC_TIMESTAMP() AND starts_at<UTC_TIMESTAMP()+INTERVAL 7 DAY) AS next_week,
                    MIN(CASE WHEN status='pending' AND hold_expires_at>UTC_TIMESTAMP() AND starts_at>UTC_TIMESTAMP() THEN hold_expires_at END) AS next_hold
                FROM reservations WHERE business_id=?");
            $counts->execute([(int)$business['id']]);
            $c = $counts->fetch(PDO::FETCH_ASSOC) ?: [];
            $resources = $db->prepare("SELECT SUM(status='active') AS active, COUNT(*) AS total FROM resources WHERE business_id=? AND status<>'archived'");
            $resources->execute([(int)$business['id']]);
            $r = $resources->fetch(PDO::FETCH_ASSOC) ?: [];
            $readiness = business_operational_readiness($db, $business, empty($business['published_at']) ? 'saved' : 'published');

            $todo = [];
            foreach ($readiness['items'] as $key => $item) {
                if (!$item['complete']) $todo[] = ['key' => $key, 'label' => (string)$item['label'], 'detail' => (string)$item['detail'], 'required' => (bool)$item['required']];
            }
            return synkra_json(200, [
                'business' => (string)$business['display_name'],
                'verification' => (string)$business['verification_status'],
                'operational' => (string)$business['operational_status'],
                'published' => !empty($business['published_at']),
                'pending' => (int)($c['pending'] ?? 0),
                'upcoming' => (int)($c['upcoming'] ?? 0),
                'next_week' => (int)($c['next_week'] ?? 0),
                'next_hold_expires_at' => $c['next_hold'] ? gmdate('c', strtotime((string)$c['next_hold'] . ' UTC')) : null,
                'resources_active' => (int)($r['active'] ?? 0),
                'resources_total' => (int)($r['total'] ?? 0),
                'can_publish' => (bool)$readiness['can_publish'],
                'todo' => $todo,
            ]);
        } catch (Throwable $e) {
            error_log('SYNKRA assistant summary failed: ' . $e->getMessage());
            return synkra_json(503, ['error' => 'unavailable', 'message' => 'Le résumé est momentanément indisponible.']);
        }
    }
}
