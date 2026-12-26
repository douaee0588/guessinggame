<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;
use PDO;

class FavoriteController extends Controller
{
    /**
    * Module 15 — Mes favoris (client).
    */
    public function index()
    {
        $user = module_require_user();
        $favorites = favorites_list(auth_db(), (int)$user['id']);

        return $this->page('favorites.index', 'Mes favoris', ['area' => 'client', 'icon' => 'heart', 'subtitle' => count($favorites) . ' élément(s) enregistré(s)'], compact('favorites'));
    }

    /**
    * Module 15 — Ajouter / retirer un favori (POST uniquement).
    *
    * Champs : csrf, business (uuid), resource (uuid, facultatif), return=site|favorites|shop
    * Réponse JSON si l'en-tête Accept contient application/json, sinon redirection.
    * La redirection ne vise que des pages internes connues (pas d'URL libre).
    */
    public function toggle()
    {
        $wantsJson = str_contains((string)(request()->header('Accept') ?? ''), 'application/json');
        $businessId = module_input(request()->post(), 'business') ?? '';
        $return = module_choice(request()->post(), 'return', ['site', 'favorites', 'shop'], 'favorites');
        $back = $return === 'site' && module_is_uuid($businessId)
            ? module_url('site.php?business=' . rawurlencode(strtolower($businessId)))
            : route('favorites.index');
        // Page d'où l'on vient, si elle est bien sur ce site.
        if ($return === 'shop' && str_starts_with(url()->previous(), url('/') . '/')) $back = url()->previous();

        $user = auth_user();
        if (!$user) {
            if ($wantsJson) return module_json(401, ['error' => 'Connectez-vous pour enregistrer vos favoris.']);
            return auth_redirect(module_url('login.php' . (module_is_uuid($businessId) ? '?business=' . rawurlencode($businessId) : '')));
        }

        try {
            module_require_post_csrf();
            if (!auth_rate_allowed('favorites-toggle', (string)$user['id'], 120, 15)) throw new ModuleException('Trop d’actions. Patientez quelques minutes.', 429);
            $isFavorite = module_transaction(auth_db(), static fn(PDO $db) => favorites_toggle($db, (int)$user['id'], $businessId, module_input(request()->post(), 'resource')));
            if ($wantsJson) return module_json(200, ['favorite' => $isFavorite]);
            module_flash('notice', $isFavorite ? 'Ajouté à vos favoris.' : 'Retiré de vos favoris.');
        } catch (ModuleException $e) {
            if ($wantsJson) return module_json($e->httpStatus, ['error' => $e->getMessage()]);
            module_flash('error', $e->getMessage());
        }
        return module_redirect_after_post($back);
    }
}
