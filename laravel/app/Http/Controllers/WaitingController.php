<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;
use PDO;

/** Module 48 — Liste d'attente : être prévenu quand une date se libère. */
class WaitingController extends Controller
{
    public function index()
    {
        $user = module_require_user();
        $db = auth_db();
        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $db->prepare('DELETE FROM waiting_requests WHERE id=? AND user_id=?')->execute([(int)request()->post('request_id'), $user['id']]);
                module_flash('notice', 'Retiré de votre liste d’attente.');
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('waiting.index'));
        }
        $query = $db->prepare('SELECT w.*, ' . CLIENT_SHOP_NAME . ' AS display_name FROM waiting_requests w INNER JOIN businesses b ON b.id=w.business_id WHERE w.user_id=? AND w.ends_local>=CURRENT_DATE() ORDER BY w.starts_local LIMIT 100');
        $query->execute([$user['id']]);
        $list = array_map(static fn(array $row): array => $row + ['target' => waiting_target($db, $row['kind'], (int)$row['target_id']),
            'when' => booked_label([str_replace(' ', 'T', substr($row['starts_local'], 0, 16)), str_replace(' ', 'T', substr($row['ends_local'], 0, 16))])], $query->fetchAll(PDO::FETCH_ASSOC));
        return $this->page('waiting.index', 'Liste d’attente', ['area' => 'client', 'icon' => 'clock', 'subtitle' => 'Déjà réservé ? Nous vous prévenons si la date se libère.'], compact('list'));
    }

    public function join()
    {
        $user = module_require_user();
        try {
            module_require_post_csrf();
            if (!auth_rate_allowed('waiting-join', (string)$user['id'], 40, 60)) throw new ModuleException('Trop de demandes en peu de temps. Réessayez dans un moment.', 429);
            [$message, $link] = waiting_join(auth_db(), (int)$user['id'], request()->post());
            module_flash('notice', $message);
        } catch (ModuleException $e) {
            module_flash('error', $e->getMessage());
        }
        return module_redirect_after_post($link ?? route('waiting.index'));
    }
}
