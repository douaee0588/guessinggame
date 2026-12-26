<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Les salles d'exemple n'ont plus de nom d'agence : « Salles Rabat », « Salles Casablanca »…
 * Seuls les exemples encore à leur nom d'origine changent. Salles, photos et réservations ne bougent pas.
 */
return new class extends Migration
{
    private const NAMES = [
        'b0000000-0000-4000-8000-000000000001' => ['SYNKRA Workspaces', 'Salles Casablanca'],
        'b0000000-0000-4000-8000-000000000002' => ['Atlas Studio Rabat', 'Salles Rabat'],
        'eeeeeeee-0052-4eee-8eee-eeeeeeeeeeee' => ['Dar Zellige Coworking', 'Salles Marrakech'],
        'eeeeeeee-0053-4eee-8eee-eeeeeeeeeeee' => ['Tanja Business Center', 'Salles Tanger'],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::NAMES as $publicId => [$old, $new]) {
                $business = DB::table('businesses')->where('public_id', $publicId)->where('display_name', $old)->first(['id', 'description']);
                if ($business === null) continue;
                $change = ['display_name' => $new, 'legal_name' => $new];
                if (str_starts_with((string)$business->description, 'A calm creative studio')) $change['description'] = 'Salles de réunion et bureaux lumineux à l’Agdal, à Rabat.';
                DB::table('businesses')->where('id', $business->id)->update($change);
                foreach (['business_site_settings' => 'settings_json', 'business_published_sites' => 'published_settings_json'] as $table => $column) {
                    $json = DB::table($table)->where('business_id', $business->id)->value($column);
                    $settings = is_string($json) ? json_decode($json, true) : null;
                    if (!is_array($settings)) continue;
                    if (($settings['business_name'] ?? '') === $old) $settings['business_name'] = $new;
                    if (in_array($settings['hero']['headline'] ?? '', ['A studio that makes ideas happen.', 'Un studio où les idées prennent vie.'], true)) {
                        $settings['tagline'] = 'Salles et bureaux à l’Agdal';
                        $settings['hero']['headline'] = 'Des salles et des bureaux à Rabat.';
                        $settings['hero']['description'] = 'Réservez une salle ou un bureau, à l’heure ou à la journée.';
                    }
                    DB::table($table)->where('business_id', $business->id)->update([$column => json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)]);
                }
                // Anciens messages déjà envoyés dans l'application.
                DB::table('in_app_notifications')->where('business_id', $business->id)
                    ->update(['title' => DB::raw('REPLACE(title, ' . DB::getPdo()->quote($old) . ', ' . DB::getPdo()->quote($new) . ')'), 'body' => DB::raw('REPLACE(body, ' . DB::getPdo()->quote($old) . ', ' . DB::getPdo()->quote($new) . ')')]);
            }
        });
    }

    public function down(): void
    {
        // Rien à défaire : les noms peuvent être changés dans les paramètres de l'entreprise.
    }
};
