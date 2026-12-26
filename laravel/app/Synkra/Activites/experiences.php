<?php
declare(strict_types=1);

/**
 * Module 41 — Expériences : fonctions métier.
 *
 * Sert deux activités : les cours de cuisine marocaine (tajine, pain, pâtisserie)
 * et les excursions avec guide (désert, Atlas, médina).
 *
 * Places : participants déjà inscrits + participants demandés ≤ capacité de la séance.
 * Le contrôle se fait dans une transaction, la séance verrouillée (FOR UPDATE),
 * donc deux clients ne peuvent pas prendre la dernière place en même temps.
 */

const EXP_KINDS = [
    'cooking_class' => ['Cours de cuisine', 'tajine'], 'tour' => ['Excursion', 'compass'],
    'workshop' => ['Atelier', 'sparkle'], 'other' => ['Autre', 'tag'],
];
const EXP_CANCEL_HOURS = 24;

/** Les deux services, chacun sur sa propre page (browse.php?type=…). */
const EXP_CATEGORIES = [
    'cooking_class' => ['title' => 'Cours de cuisine marocaine', 'icon' => 'tajine',
        'subtitle' => 'Apprenez le tajine, le couscous et le pain avec une cheffe, puis déjeunez ensemble.',
        'empty' => 'Aucun cours à venir'],
    'desert_tours' => ['title' => 'Excursions et guides', 'icon' => 'compass',
        'subtitle' => 'Nuit au désert, Atlas, médina : réservez votre place avec un guide.',
        'empty' => 'Aucune excursion à venir'],
];

/** Service demandé dans l'adresse (cours de cuisine par défaut). */
function exp_category(?string $type): string
{
    return isset(EXP_CATEGORIES[$type]) ? (string)$type : 'cooking_class';
}

/** Vocabulaire selon l'activité : guide d'excursions ou atelier de cuisine. */
function exp_is_tour(string $typeKey): bool
{
    return $typeKey === 'desert_tours';
}

/** « 2 h 30 », « 1 jour », « 3 jours ». */
function exp_duration(int $minutes): string
{
    if ($minutes >= 1440 && $minutes % 1440 === 0) return ($minutes / 1440) . ' jour' . ($minutes > 1440 ? 's' : '');
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $h > 0 ? $h . ' h' . ($m > 0 ? ' ' . str_pad((string)$m, 2, '0', STR_PAD_LEFT) : '') : $m . ' min';
}

/* ---------------------------------------------------------------------
 * Expériences et séances (côté professionnel)
 * ------------------------------------------------------------------- */

/** Le programme en étapes : [[heure ou '', texte], …]. « 09:00 — Départ » donne ['09:00', 'Départ']. */
function exp_program(?string $program): array
{
    $steps = [];
    foreach (preg_split('/\R/u', (string)$program) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $steps[] = preg_match('/^(\d{1,2}[:h]\d{2}|Jour \d+)\s*[—–-]\s*(.+)$/u', $line, $m) ? [$m[1], $m[2]] : ['', $line];
    }
    return $steps;
}

/** Les éléments inclus, un par ligne ou séparés par des virgules. */
function exp_includes(?string $includes): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R|,/u', (string)$includes) ?: [])));
}

function exp_add(PDO $db, int $businessId, array $input, ?int $editId = null): int
{
    $errors = [];
    $title = module_text($input, 'title', 'Titre', 120, true, $errors);
    $kind = module_choice($input, 'kind', array_keys(EXP_KINDS), '');
    if ($kind === '') $errors[] = 'Choisissez le type d’activité.';
    $description = module_text($input, 'description', 'Description', 1000, false, $errors);
    $duration = module_int($input, 'duration_minutes', 'Durée', 15, 4320, true, $errors);
    $meeting = module_text($input, 'meeting_point', 'Point de rendez-vous', 200, false, $errors);
    $includes = module_text($input, 'includes', 'Inclus', 500, false, $errors);
    $languages = module_text($input, 'languages', 'Langues', 80, false, $errors);
    $program = module_text($input, 'program', 'Programme', 2000, false, $errors);
    if (count(exp_program($program)) > 20) $errors[] = 'Le programme peut contenir 20 étapes au maximum.';
    $restaurant = module_text($input, 'partner_restaurant', 'Restaurant partenaire', 200, false, $errors);
    $guide = module_text($input, 'guide_info', 'Guide', 200, false, $errors);
    $level = module_text($input, 'level', 'Niveau', 40, false, $errors);
    $recipes = module_text($input, 'recipes', 'Recettes apprises', 1000, false, $errors);
    $price = module_money($input, 'price_per_person', 'Prix par personne', true, $errors);
    if ($price !== null && module_cents($price) <= 0) $errors[] = 'Le prix doit être supérieur à zéro.';
    $maxGroup = module_int($input, 'max_group', 'Taille du groupe', 1, 200, true, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));

    if ($editId !== null) return module_update_row($db, 'experiences', $businessId, $editId, ['title' => $title, 'kind' => $kind, 'description' => $description ?: null, 'duration_minutes' => $duration,
        'meeting_point' => $meeting ?: null, 'includes' => $includes ?: null, 'languages' => $languages ?: null, 'price_per_person' => $price, 'max_group' => $maxGroup, 'program' => $program ?: null,
        'partner_restaurant' => $restaurant ?: null, 'guide_info' => $guide ?: null, 'level' => $level ?: null, 'recipes' => $recipes ?: null,
        'vegetarian_option' => ($input['vegetarian_option'] ?? '') === '1' ? 1 : 0]);
    $db->prepare('INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes,
            languages, price_per_person, max_group, program, partner_restaurant, guide_info, level, recipes, vegetarian_option) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([module_uuid(), $businessId, $title, $kind, $description ?: null, $duration, $meeting ?: null, $includes ?: null,
            $languages ?: null, $price, $maxGroup, $program ?: null, $restaurant ?: null, $guide ?: null, $level ?: null, $recipes ?: null, ($input['vegetarian_option'] ?? '') === '1' ? 1 : 0]);
    return (int)$db->lastInsertId();
}

function exp_toggle(PDO $db, int $businessId, int $experienceId): string
{
    $check = $db->prepare('SELECT is_active FROM experiences WHERE id = ? AND business_id = ?');
    $check->execute([$experienceId, $businessId]);
    $active = $check->fetchColumn();
    if ($active === false) throw new ModuleException('Activité introuvable.', 404);
    $db->prepare('UPDATE experiences SET is_active = 1 - is_active WHERE id = ?')->execute([$experienceId]);
    return (int)$active === 1 ? 'Activité mise en pause : elle n’apparaît plus aux clients.' : 'Activité de nouveau proposée.';
}

/** Expériences de l'entreprise avec leur nombre de séances à venir. */
function exp_list(PDO $db, int $businessId, bool $onlyActive): array
{
    $query = $db->prepare("SELECT e.*,
            (SELECT COUNT(*) FROM experience_sessions s WHERE s.experience_id = e.id AND s.status = 'open' AND s.starts_at > UTC_TIMESTAMP()) AS upcoming
        FROM experiences e WHERE e.business_id = ?" . ($onlyActive ? ' AND e.is_active = 1' : '') . ' ORDER BY e.is_active DESC, e.title');
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Ajoute une séance (date et heure locales de l'entreprise). */
function exp_add_session(PDO $db, int $businessId, string $timeZone, array $input): int
{
    $errors = [];
    $experienceId = module_post_id('experience_id');
    $local = module_datetime($input, 'starts_at', 'Date et heure', true, $errors);
    $query = $db->prepare('SELECT id, max_group FROM experiences WHERE id = ? AND business_id = ?');
    $query->execute([$experienceId ?? 0, $businessId]);
    $experience = $query->fetch(PDO::FETCH_ASSOC);
    if (!$experience) throw new ModuleException('Activité introuvable.', 404);
    $capacity = module_int($input, 'capacity', 'Places', 1, 200, false, $errors) ?? (int)$experience['max_group'];
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $startsAt = module_local_to_utc($local, $timeZone);
    if ($startsAt <= gmdate('Y-m-d H:i:s')) throw new ModuleException('La séance doit être dans le futur.');

    try {
        $db->prepare('INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity) VALUES (?, ?, ?, ?, ?)')
            ->execute([module_uuid(), $experience['id'], $businessId, $startsAt, $capacity]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') throw new ModuleException('Une séance existe déjà à cette heure pour cette activité.', 409);
        throw $e;
    }
    return (int)$db->lastInsertId();
}

/** Annule une séance : toutes les inscriptions sont annulées et les participants prévenus. */
function exp_cancel_session(PDO $db, int $businessId, int $sessionId): int
{
    return module_transaction($db, static function (PDO $db) use ($businessId, $sessionId): int {
        $query = $db->prepare("SELECT s.id, s.starts_at, e.title FROM experience_sessions s INNER JOIN experiences e ON e.id = s.experience_id
            WHERE s.id = ? AND s.business_id = ? AND s.status = 'open' AND s.starts_at > UTC_TIMESTAMP() FOR UPDATE");
        $query->execute([$sessionId, $businessId]);
        $session = $query->fetch(PDO::FETCH_ASSOC);
        if (!$session) throw new ModuleException('Cette séance ne peut plus être annulée.', 409);
        $db->prepare("UPDATE experience_sessions SET status = 'cancelled' WHERE id = ?")->execute([$sessionId]);
        $clients = $db->prepare("SELECT client_user_id FROM experience_bookings WHERE session_id = ? AND status = 'confirmed'");
        $clients->execute([$sessionId]);
        $ids = $clients->fetchAll(PDO::FETCH_COLUMN);
        $db->prepare("UPDATE experience_bookings SET status = 'cancelled', cancelled_by = 'business' WHERE session_id = ? AND status = 'confirmed'")
            ->execute([$sessionId]);
        foreach ($ids as $clientId) {
            module_notify($db, (int)$clientId, $businessId, 'reservation_refused', 'Séance annulée',
                $session['title'] . ' · ' . module_format_datetime($session['starts_at']), route('experiences.mine'));
        }
        return count($ids);
    });
}

/** Séances à venir avec les inscrits (côté professionnel). */
function exp_pro_sessions(PDO $db, int $businessId, bool $past): array
{
    $query = $db->prepare("SELECT s.*, e.title, e.kind, e.duration_minutes, e.meeting_point,
            COALESCE((SELECT SUM(b.participants) FROM experience_bookings b WHERE b.session_id = s.id AND b.status = 'confirmed'), 0) AS booked
        FROM experience_sessions s INNER JOIN experiences e ON e.id = s.experience_id
        WHERE s.business_id = ? AND s.starts_at " . ($past ? '<=' : '>') . ' UTC_TIMESTAMP()
        ORDER BY s.starts_at ' . ($past ? 'DESC' : 'ASC') . ' LIMIT 60');
    $query->execute([$businessId]);
    $sessions = $query->fetchAll(PDO::FETCH_ASSOC);
    if ($sessions === []) return [];
    $ids = array_column($sessions, 'id');
    $list = $db->prepare('SELECT b.*, u.first_name, u.last_name FROM experience_bookings b INNER JOIN users u ON u.id = b.client_user_id
        WHERE b.session_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ") AND b.status = 'confirmed' ORDER BY b.created_at");
    $list->execute($ids);
    $byId = [];
    foreach ($list->fetchAll(PDO::FETCH_ASSOC) as $row) $byId[(int)$row['session_id']][] = $row;
    foreach ($sessions as &$session) $session['bookings'] = $byId[(int)$session['id']] ?? [];
    return $sessions;
}

/* ---------------------------------------------------------------------
 * Côté client
 * ------------------------------------------------------------------- */

/** Entreprises approuvées qui ont au moins une séance ouverte à venir (d'une seule activité si $typeKey est donné). */
function exp_providers(PDO $db, string $city = '', ?string $typeKey = null): array
{
    $sql = "SELECT b.public_id, b.display_name, b.city, t.name AS type_name, t.type_key,
            COUNT(DISTINCT e.id) AS experiences, MIN(e.price_per_person) AS from_price, MIN(e.currency) AS currency, MIN(s.starts_at) AS next_at
        FROM businesses b
        INNER JOIN business_types t ON t.id = b.business_type_id
        INNER JOIN experiences e ON e.business_id = b.id AND e.is_active = 1
        INNER JOIN experience_sessions s ON s.experience_id = e.id AND s.status = 'open' AND s.starts_at > UTC_TIMESTAMP()
        WHERE b.verification_status = 'approved' AND b.operational_status = 'active'";
    $params = [];
    if ($city !== '') { $sql .= ' AND b.city LIKE ?'; $params[] = '%' . addcslashes($city, '%_\\') . '%'; }
    if ($typeKey !== null) { $sql .= ' AND t.type_key = ?'; $params[] = $typeKey; }
    $query = $db->prepare($sql . ' GROUP BY b.id ORDER BY next_at LIMIT 100');
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Expériences d'une entreprise avec leurs prochaines séances et les places restantes. */
function exp_catalog(PDO $db, int $businessId): array
{
    $experiences = exp_list($db, $businessId, true);
    $query = $db->prepare("SELECT s.id, s.public_id, s.experience_id, s.starts_at, s.capacity,
            s.capacity - COALESCE((SELECT SUM(b.participants) FROM experience_bookings b WHERE b.session_id = s.id AND b.status = 'confirmed'), 0) AS seats_left
        FROM experience_sessions s WHERE s.business_id = ? AND s.status = 'open' AND s.starts_at > UTC_TIMESTAMP()
        ORDER BY s.starts_at LIMIT 300");
    $query->execute([$businessId]);
    $byExperience = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $byExperience[(int)$row['experience_id']][] = $row;
    foreach ($experiences as &$experience) $experience['sessions'] = array_slice($byExperience[(int)$experience['id']] ?? [], 0, 12);
    unset($experience);
    $experiences = module_popular_mark($db, $experiences, "SELECT s.experience_id FROM experience_bookings b JOIN experience_sessions s ON s.id = b.session_id
        WHERE b.business_id = ? AND b.status = 'confirmed' AND s.starts_at < UTC_TIMESTAMP() GROUP BY s.experience_id", $businessId);
    return array_values(array_filter($experiences, static fn($e) => $e['sessions'] !== []));
}

function exp_book(PDO $db, int $userId, array $business, array $input): string
{
    return module_transaction($db, static function (PDO $db) use ($userId, $business, $input): string {
        $errors = [];
        $sessionId = module_input($input, 'session') ?? '';
        $session = null;
        if (module_is_uuid($sessionId)) {
            $query = $db->prepare("SELECT s.*, e.title, e.price_per_person, e.currency FROM experience_sessions s
                INNER JOIN experiences e ON e.id = s.experience_id
                WHERE s.public_id = ? AND s.business_id = ? AND s.status = 'open' AND e.is_active = 1 AND s.starts_at > UTC_TIMESTAMP() FOR UPDATE");
            $query->execute([strtolower($sessionId), $business['id']]);
            $session = $query->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if (!$session) throw new ModuleException('Cette séance n’est plus disponible.', 404);
        $participants = module_int($input, 'participants', 'Participants', 1, 200, true, $errors);
        $phone = module_text($input, 'contact_phone', 'Téléphone', 30, true, $errors);
        if ($phone !== '' && preg_match('/\A\+?[0-9 ().-]{6,30}\z/D', $phone) !== 1) $errors[] = 'Numéro de téléphone invalide.';
        $notes = module_text($input, 'notes', 'Remarques', 500, false, $errors);
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));

        $taken = $db->prepare("SELECT COALESCE(SUM(participants), 0) FROM experience_bookings WHERE session_id = ? AND status = 'confirmed'");
        $taken->execute([$session['id']]);
        $left = (int)$session['capacity'] - (int)$taken->fetchColumn();
        if ($participants > $left) {
            throw new ModuleException($left > 0 ? "Il ne reste que {$left} place(s) pour cette séance." : already_booked($userId, $business['id'], (string)$session['title'],
                'le ' . module_format_datetime($session['starts_at'], (string)$business['time_zone']) . ' : la séance est complète', 'Choisissez une autre date.', route('experiences.browse') . '?host=' . $business['public_id']), 409);
        }
        $mine = $db->prepare("SELECT COUNT(*) FROM experience_bookings WHERE session_id = ? AND client_user_id = ? AND status = 'confirmed'");
        $mine->execute([$session['id'], $userId]);
        if ((int)$mine->fetchColumn() > 0) throw new ModuleException('Vous êtes déjà inscrit à cette séance. Annulez puis réservez de nouveau pour changer le nombre de personnes.', 409);

        $publicId = module_uuid();
        $total = $participants * module_cents($session['price_per_person']);
        $db->prepare('INSERT INTO experience_bookings (public_id, business_id, session_id, client_user_id, participants, price_per_person,
                total_price, currency, contact_phone, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$publicId, $business['id'], $session['id'], $userId, $participants, $session['price_per_person'],
                module_from_cents($total), $session['currency'], $phone, $notes ?: null]);
        $when = module_format_datetime($session['starts_at'], (string)$business['time_zone']);
        module_notify($db, $business['owner_user_id'], $business['id'], 'new_reservation_request', 'Nouvelle inscription',
            $participants . ' pers. · ' . $session['title'] . ' · ' . $when, route('experiences.participants') . '?business=' . $business['public_id']);
        module_notify($db, $userId, $business['id'], 'reservation_confirmed', 'Place réservée', $session['title'] . ' · ' . $when, route('experiences.mine'));
        promo_apply_order($db, $business['id'], $userId, $input, 'experience_bookings', $publicId);
        return $publicId;
    });
}

function exp_client_bookings(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT r.*, s.starts_at, s.status AS session_status, e.title, e.kind, e.duration_minutes, e.meeting_point, e.includes,
            b.display_name, b.time_zone
        FROM experience_bookings r INNER JOIN experience_sessions s ON s.id = r.session_id INNER JOIN experiences e ON e.id = s.experience_id
        INNER JOIN businesses b ON b.id = r.business_id
        WHERE r.client_user_id = ? ORDER BY s.starts_at DESC LIMIT 100');
    $query->execute([$userId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Le client annule jusqu'à 24 h avant le début. */
function exp_client_cancel(PDO $db, int $userId, string $bookingPublicId): void
{
    module_transaction($db, static function (PDO $db) use ($userId, $bookingPublicId): void {
        $query = $db->prepare("SELECT r.id FROM experience_bookings r
            INNER JOIN experience_sessions s ON s.id = r.session_id
            WHERE r.public_id = ? AND r.client_user_id = ? AND r.status = 'confirmed'
              AND s.starts_at >= UTC_TIMESTAMP() + INTERVAL " . EXP_CANCEL_HOURS . ' HOUR FOR UPDATE');
        $query->execute([strtolower($bookingPublicId), $userId]);
        $booking = $query->fetch(PDO::FETCH_ASSOC);
        if (!$booking) throw new ModuleException('Cette réservation ne peut plus être annulée en ligne (moins de ' . EXP_CANCEL_HOURS . ' h avant). Contactez l’organisateur.');
        $db->prepare("UPDATE experience_bookings SET status = 'cancelled', cancelled_by = 'client' WHERE id = ?")->execute([$booking['id']]);
    });
}
