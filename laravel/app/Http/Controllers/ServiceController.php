<?php
declare(strict_types=1);

namespace App\Http\Controllers;


class ServiceController extends Controller
{
    /**
    * Tous les services — une seule liste de tout ce qu'on peut utiliser sur SYNKRA.
    *
    * Côté client : réserver, commander, louer, apprendre, prendre soin de soi, et suivre ses commandes.
    * Côté professionnel (si le compte gère une entreprise) : les outils de gestion par activité.
    * Un service n'apparaît que si sa page existe dans le projet ; le nombre d'entreprises
    * ouvertes est affiché quand on le connaît.
    */
    public function index()
    {
        $user = module_require_user('modules/00-services/index.php');
        $db = auth_db();

        $category = module_choice(request()->query(), 'show', array_keys(SERVICES_CATEGORIES), 'all');
        $counts = services_open_counts($db);
        $client = array_values(array_filter(SERVICES_CLIENT, static fn($s) => services_available($s[4])));
        $visible = array_values(array_filter($client, static fn($s) => $category === 'all' || $s[0] === $category));
        $pro = module_user_is_pro() ? array_values(array_filter(SERVICES_PRO, static fn($s) => services_available($s[3]))) : [];
        $activities = count(array_filter($client, static fn($s) => $s[0] !== 'mine'));

        return $this->page('services.index', 'Tous les services', ['photo' => 'assets/platform/hero/caravane-dunes.webp', 'area' => 'client', 'icon' => 'sparkle',
            'subtitle' => $activities . ' services à réserver, commander ou louer, et tout votre suivi au même endroit.'], compact('category', 'counts', 'pro', 'visible'));
    }
}
