<?php
declare(strict_types=1);

/** Administration : annonces, catégories de services, comptes à vérifier, rapport PDF. */

const ANNOUNCEMENT_AUDIENCES = ['all' => 'Tout le monde', 'client' => 'Les clients', 'business_owner' => 'Les professionnels'];
/** Services qui ont leurs pages dans SYNKRA : les seuls qu'on peut ouvrir. */
const ADMIN_SERVICE_TYPES = ['coworking', 'car_rental', 'moroccan_kitchen', 'private_chef', 'wedding_caterer', 'pastry_orders', 'cooking_class', 'hammam_spa',
    'outfit_rental', 'desert_tours', 'bike_scooter', 'photo_studio', 'driver_service'];

/** Envoie une annonce dans les notifications de chaque compte actif. @return int nombre de personnes */
function announcement_send(PDO $db, int $adminId, array $input): int
{
    $title = trim(module_input($input, 'title') ?? '');
    $body = trim(module_input($input, 'body') ?? '');
    $audience = module_input($input, 'audience') ?? '';
    if ($title === '' || mb_strlen($title) > 150) throw new ModuleException('Écrivez un titre (150 caractères au maximum).');
    if ($body === '' || mb_strlen($body) > 500) throw new ModuleException('Écrivez un message (500 caractères au maximum).');
    if (!isset(ANNOUNCEMENT_AUDIENCES[$audience])) throw new ModuleException('Choisissez qui reçoit l’annonce.');
    if (!auth_rate_allowed('announcement', (string)$adminId, 5, 60)) throw new ModuleException('5 annonces par heure au maximum.', 429);
    return module_transaction($db, static function (PDO $db) use ($adminId, $title, $body, $audience): int {
        $send = $db->prepare("INSERT INTO in_app_notifications (user_id, business_id, title, body, link_url)
            SELECT u.id, NULL, ?, ?, NULL FROM users u WHERE u.status='active' AND u.deleted_at IS NULL"
            . ($audience === 'all' ? '' : ' AND EXISTS (SELECT 1 FROM user_roles r WHERE r.user_id=u.id AND r.role_code=? AND r.revoked_at IS NULL)'));
        $send->execute($audience === 'all' ? [$title, $body] : [$title, $body, $audience]);
        $count = $send->rowCount();
        $db->prepare('INSERT INTO platform_announcements (audience, title, body, recipients, created_by) VALUES (?, ?, ?, ?, ?)')->execute([$audience, $title, $body, $count, $adminId]);
        module_audit($db, $adminId, null, 'admin.announcement_sent', 'announcement', (int)$db->lastInsertId(), ['title' => $title]);
        return $count;
    });
}

function admin_categories(PDO $db): array
{
    $in = "'" . implode("','", ADMIN_SERVICE_TYPES) . "'";
    return $db->query("SELECT t.id, t.type_key, t.name, t.is_active, t.sort_order, COUNT(b.id) AS businesses, COALESCE(SUM(b.operational_status='active' AND b.verification_status='approved'),0) AS online
        FROM business_types t LEFT JOIN businesses b ON b.business_type_id=t.id WHERE t.type_key IN ({$in}) GROUP BY t.id ORDER BY t.sort_order, t.name")->fetchAll(PDO::FETCH_ASSOC);
}

function admin_category_save(PDO $db, int $adminId, array $input): void
{
    $id = (int)(module_input($input, 'category') ?? 0);
    $known = array_column(admin_categories($db), null, 'id')[$id] ?? throw new ModuleException('Ce service est introuvable.');
    $name = trim(module_input($input, 'name') ?? '');
    $order = (int)(module_input($input, 'sort_order') ?? 100);
    if ($name === '' || mb_strlen($name) > 100) throw new ModuleException('Écrivez un nom (100 caractères au maximum).');
    if ($order < 0 || $order > 999) throw new ModuleException('L’ordre va de 0 à 999.');
    $active = (module_input($input, 'is_active') ?? '') === '1' ? 1 : 0;
    if (!$active && (int)$known['online'] > 0) throw new ModuleException('Des entreprises de ce service sont en ligne : il ne peut pas être fermé.');
    $db->prepare('UPDATE business_types SET name=?, sort_order=?, is_active=? WHERE id=?')->execute([$name, $order, $active, $id]);
    module_audit($db, $adminId, null, 'admin.category_saved', 'business_type', $id, ['name' => $name, 'is_active' => $active]);
}

/** Comptes et entreprises à regarder. Ce sont des signes, pas des preuves : rien n'est bloqué tout seul. */
function admin_alerts(PDO $db): array
{
    $orders = admin_orders_sql($db);
    $people = "u.public_id, CONCAT(u.first_name,' ',u.last_name) AS name, u.email AS detail";
    $alerts = [];
    $add = static function (string $kind, string $title, string $sql) use ($db, &$alerts): void {
        foreach ($db->query($sql . ' LIMIT 50')->fetchAll(PDO::FETCH_ASSOC) as $row) $alerts[] = ['kind' => $kind, 'reason' => sprintf($title, $row['n'])] + $row;
    };
    $add('user', '%d commandes en 24 heures', "SELECT {$people}, COUNT(*) AS n FROM {$orders} o INNER JOIN users u ON u.id=o.client_user_id WHERE o.created_at>UTC_TIMESTAMP()-INTERVAL 1 DAY AND u.status='active' GROUP BY u.id HAVING n>=10 ORDER BY n DESC");
    $add('user', '%d commandes annulées ou refusées en 30 jours, plus de la moitié', "SELECT {$people}, SUM(o.state='lost') AS n FROM {$orders} o INNER JOIN users u ON u.id=o.client_user_id
        WHERE o.created_at>UTC_TIMESTAMP()-INTERVAL 30 DAY AND u.status='active' GROUP BY u.id HAVING n>=5 AND n*2>COUNT(*) ORDER BY n DESC");
    $add('user', 'Connexions depuis %d adresses différentes en 24 heures', "SELECT {$people}, COUNT(DISTINCT s.ip_address) AS n FROM user_sessions s INNER JOIN users u ON u.id=s.user_id
        WHERE s.created_at>UTC_TIMESTAMP()-INTERVAL 1 DAY AND u.status='active' GROUP BY u.id HAVING n>=4 ORDER BY n DESC");
    $add('user', 'Même téléphone sur %d comptes', "SELECT {$people}, t.n FROM users u INNER JOIN (SELECT phone, COUNT(*) AS n FROM users WHERE phone IS NOT NULL AND phone<>'' AND status<>'deleted' GROUP BY phone HAVING COUNT(*)>1) t ON t.phone=u.phone WHERE u.status='active' ORDER BY u.phone");
    $add('business', '%d réclamations en 90 jours', "SELECT b.public_id, b.display_name AS name, b.city AS detail, COUNT(*) AS n FROM complaints c INNER JOIN businesses b ON b.id=c.business_id
        WHERE c.created_at>UTC_TIMESTAMP()-INTERVAL 90 DAY GROUP BY b.id HAVING n>=3 ORDER BY n DESC");
    $add('business', '%d commandes perdues en 30 jours, plus de la moitié', "SELECT b.public_id, b.display_name AS name, b.city AS detail, SUM(o.state='lost') AS n FROM {$orders} o INNER JOIN businesses b ON b.id=o.business_id
        WHERE o.created_at>UTC_TIMESTAMP()-INTERVAL 30 DAY GROUP BY b.id HAVING n>=5 AND n*2>COUNT(*) ORDER BY n DESC");
    $add('business', 'Même ICE sur %d entreprises', "SELECT b.public_id, b.display_name AS name, CONCAT('ICE ',b.ice_identifier) AS detail, t.n FROM businesses b
        INNER JOIN (SELECT ice_identifier, COUNT(DISTINCT owner_user_id) AS n FROM businesses WHERE ice_identifier IS NOT NULL AND ice_identifier<>'' AND operational_status<>'archived' GROUP BY ice_identifier HAVING COUNT(DISTINCT owner_user_id)>1) t ON t.ice_identifier=b.ice_identifier ORDER BY b.ice_identifier");
    return $alerts;
}

/** Rapport de la période : mêmes chiffres que la page Statistiques. */
function admin_report_pdf(PDO $db, array $period): FPDF
{
    $n = static fn($v): string => number_format((float)$v, 0, ',', ' ');
    $mad = static fn($v): string => number_format((float)$v, 2, ',', ' ') . ' MAD';
    $percent = static fn($part, $all): string => $all > 0 ? number_format($part * 100 / $all, 1, ',', ' ') . ' %' : '-';
    $o = admin_overview($db, $period);
    $pdf = pdf_new('Rapport SYNKRA', $period['label'] . ' · fait le ' . module_format_datetime(gmdate('Y-m-d H:i:s')) . (admin_samples() ? ' · avec les commandes d’exemple' : ''));
    pdf_heading($pdf, 'En bref');
    pdf_table($pdf, [74, 50, 50], ['Indicateur', 'Période', 'Période d’avant'], [
        ['Commandes', $n($o['now']['orders']), $n($o['before']['orders'])],
        ['Commandes confirmées', $n($o['now']['done']) . ' (' . $percent($o['now']['done'], $o['now']['orders']) . ')', $n($o['before']['done']) . ' (' . $percent($o['before']['done'], $o['before']['orders']) . ')'],
        ['Refusées ou annulées', $n($o['now']['lost']), $n($o['before']['lost'])],
        ['Montant confirmé', $mad($o['now']['revenue']), $mad($o['before']['revenue'])],
        ['Clients qui ont commandé', $n($o['now']['clients']), $n($o['before']['clients'])],
        ['Nouveaux comptes', $n($o['users']['recent']), $n($o['users']['previous'])],
        ['Nouvelles entreprises', $n($o['businesses']['recent']), $n($o['businesses']['previous'])],
    ]);
    pdf_heading($pdf, 'Montant confirmé par mois');
    $months = admin_monthly($db);
    $max = max(1, ...array_column($months, 'revenue'));
    $base = $pdf->GetY() + 40;
    if ($base > 270) { $pdf->AddPage(); $base = $pdf->GetY() + 40; }
    $pdf->SetFillColor(35, 52, 200);
    $pdf->SetFont('Helvetica', '', 7);
    foreach ($months as $i => $m) {
        $height = 32 * $m['revenue'] / $max;
        $x = 18 + $i * 14.5;
        if ($height > 0) $pdf->Rect($x + 2, $base - $height, 10.5, $height, 'F');
        if ($m['revenue'] > 0) { $pdf->SetXY($x, $base - $height - 4); $pdf->Cell(14.5, 4, $n($m['revenue']), 0, 0, 'C'); }
        $pdf->SetXY($x, $base + 1);
        $pdf->Cell(14.5, 4, pdf_text($m['label']), 0, 0, 'C');
    }
    $pdf->Line(18, $base, 192, $base);
    $pdf->SetXY(18, $base + 8);
    pdf_heading($pdf, 'Par service');
    pdf_table($pdf, [68, 26, 24, 24, 32], ['Service', 'Entreprises', 'Commandes', 'Confirmées', 'Montant'], array_map(static fn(array $s): array => [$s['name'], $n($s['businesses']), $n($s['orders']), $n($s['done']), $mad($s['revenue'])], admin_by_service($db, $period)));
    $top = admin_top_businesses($db, $period, 10);
    if ($top !== []) {
        pdf_heading($pdf, 'Les 10 meilleures entreprises');
        pdf_table($pdf, [64, 52, 24, 34], ['Entreprise', 'Service', 'Confirmées', 'Montant'], array_map(static fn(array $b): array => [$b['display_name'], $b['service'], $n($b['done']), $mad($b['revenue'])], $top));
    }
    return $pdf;
}
