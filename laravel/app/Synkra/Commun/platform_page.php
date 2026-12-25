<?php
declare(strict_types=1);

/**
 * Parties communes des pages publiques SYNKRA :
 *   platform.php    → interface client (tous les services)
 *   entreprises.php → interface entreprise (créer son business)
 * L'administration n'apparaît que dans le menu d'un compte administrateur.
 */

/** « mine » : entreprises déjà créées par la personne connectée (nom, statut, métier). @return array{user:?array, links:list<array{0:string,1:string}>, pro:bool, build:string, mine:list<array>} */
function platform_page_context(): array
{
        $user = auth_user();
    $links = [];
    $pro = false;
    $mine = [];
    $build = route('login') . '?theme=platform&mode=signup&next=build';
    if ($user) {
        try {
            $db = auth_db();
            $pro = auth_user_can_access_professional($db, (int)$user['id']);
            if (auth_user_has_role('client')) {
                $links[] = ['Tous les services', route('services.index')];
                $links[] = ['Mes réservations', route('reservations') . '?theme=platform'];
                $links[] = ['Mon compte', route('account') . '?theme=platform'];
                if (!$pro) $links[] = ['Devenir professionnel', route('professional-enrollment')];
            }
            if ($pro) {
                $query = $db->prepare('SELECT b.public_id, b.display_name, b.city, b.verification_status, b.operational_status, ps.published_at, t.name AS category
                    FROM businesses b INNER JOIN business_types t ON t.id=b.business_type_id LEFT JOIN business_published_sites ps ON ps.business_id=b.id WHERE b.owner_user_id=? AND b.operational_status<>\'archived\' ORDER BY b.updated_at DESC, b.id DESC');
                $query->execute([(int)$user['id']]);
                $mine = $query->fetchAll(PDO::FETCH_ASSOC);
                $links[] = ['Espace professionnel', route('professional-workspace')];
                if (auth_user_has_role('business_owner')) $links[] = ['Mes entreprises', route('professional-workspace') . '#businesses-title'];
            }
            if (auth_user_has_role('synkra_admin')) $links[] = ['Administration SYNKRA', route('admin.dashboard')];
            $build = $pro ? route('professional-workspace') : route('professional-enrollment');
        } catch (Throwable $e) {
            error_log('SYNKRA professional entry lookup failed: ' . $e->getMessage());
            $build = route('professional-enrollment');
        }
    }
    return ['user' => $user, 'links' => $links, 'pro' => $pro, 'build' => $build, 'mine' => $mine];
}

function platform_arrow(): string
{
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
}

/** Petites icônes au trait (24×24). */
function platform_icon(string $name): string
{
    $paths = [
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'card' => '<rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M7 15h4"/>',
        'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'smile' => '<circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/>',
        'palette' => '<path d="M12 3a9 9 0 1 0 0 18c1.1 0 2-.9 2-2 0-.5-.2-1-.5-1.3-.3-.4-.5-.8-.5-1.3 0-1.1.9-2 2-2h2.4A4.6 4.6 0 0 0 22 9.8C22 5.9 17.5 3 12 3z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="15" cy="7" r="1"/>',
        'send' => '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? $paths['check']) . '</svg>';
}

function platform_brand(): string
{
    return '<span class="brand-mark"><img src="' . asset('assets/platform/brand/logo-3d-128.png') . '" alt="" width="40" height="40"></span><span class="brand-word">SYNKRA</span>';
}
