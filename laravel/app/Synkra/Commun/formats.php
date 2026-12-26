<?php
declare(strict_types=1);

/** Affichage des prix, des dates et des noms. */

/* ---------------------------------------------------------------------
 * Affichage
 * ------------------------------------------------------------------- */

function module_h(string|int|float|null $value): string
{
    return auth_h((string)$value);
}

function module_format_money(string|float $amount, string $currency): string
{
    return number_format((float)$amount, 2, ',', "\u{00A0}") . "\u{00A0}" . $currency; // espaces insécables : le montant ne se coupe pas
}

/** Date UTC de la base → texte lisible dans le fuseau donné. */
function module_format_datetime(?string $utc, string $timeZone = 'Africa/Casablanca', bool $withTime = true): string
{
    if ($utc === null || $utc === '') return '—';
    try {
        $tz = new DateTimeZone($timeZone);
    } catch (Throwable) {
        $tz = new DateTimeZone('UTC');
    }
    $date = (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($tz);
    return $date->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
}

/** « mardi 22 décembre 2026 » */
function french_day(DateTimeInterface $date): string
{
    $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $months = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    return $days[(int)$date->format('w')] . ' ' . $date->format('j') . ' ' . $months[(int)$date->format('n')] . ' ' . $date->format('Y');
}

/** Nom affiché d'un client sans exposer son nom complet (« Sara B. »). */
function module_short_name(string $firstName, string $lastName): string
{
    $initial = mb_substr(trim($lastName), 0, 1);
    return trim($firstName) . ($initial !== '' ? ' ' . mb_strtoupper($initial) . '.' : '');
}

/* ---------------------------------------------------------------------
 * Dates locales, entreprises publiques et notifications
 * (utilisés par les services 37 à 39 : voitures, cuisine, chef)
 * ------------------------------------------------------------------- */

/** « AAAA-MM-JJ HH:MM:SS » saisi dans le fuseau de l'entreprise → même format en UTC (stockage). */
function module_local_to_utc(string $local, string $timeZone): string
{
    try { $tz = new DateTimeZone($timeZone); } catch (Throwable) { $tz = new DateTimeZone('UTC'); }
    return (new DateTimeImmutable($local, $tz))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

/** Date UTC de la base → valeur d'un champ datetime-local dans le fuseau donné. */
function module_utc_to_local_input(?string $utc, string $timeZone): string
{
    if ($utc === null || $utc === '') return '';
    try { $tz = new DateTimeZone($timeZone); } catch (Throwable) { $tz = new DateTimeZone('UTC'); }
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($tz)->format('Y-m-d\TH:i');
}

/** Centimes (entiers) ↔ montant « 123.45 » : tous les calculs d'argent passent par là. */
function module_cents(string|float|int|null $amount): int
{
    return (int)round((float)$amount * 100);
}

function module_from_cents(int $cents): string
{
    return number_format($cents / 100, 2, '.', '');
}
