<?php
declare(strict_types=1);

/**
 * Aides des pages professionnelles (création, documents, espace pro).
 * Gabarit : resources/views/layouts/pro.blade.php
 * La langue est celle choisie sur le site (cookie synkra_lang) : français, anglais ou arabe.
 */

/** Texte traduit et protégé pour le HTML. */
function te(string $fr, string|int|float ...$values): string
{
    return auth_h($values === [] ? t($fr) : sprintf(t($fr), ...$values));
}

/** Flèche « suite » dans le sens de lecture. */
function pro_arrow(bool $back = false): string
{
    return '<span aria-hidden="true">' . (($back xor synkra_dir() === 'rtl') ? '←' : '→') . '</span>';
}

/**
 * Étapes de création d'une entreprise, avec liens vers les étapes déjà ouvertes.
 * $current : studio | details | documents | page | send
 */
function pro_creation_steps(string $current, string $publicId = '', array $done = []): void
{
    $id = rawurlencode($publicId);
    $steps = [
        'studio' => ['Mon métier', $publicId !== '' ? module_url("business-onboarding.php?draft={$id}&step=template") : ''],
        'details' => ['Informations', $publicId !== '' ? module_url("business-onboarding.php?draft={$id}&step=details") : ''],
        'documents' => ['Documents légaux', $publicId !== '' ? module_url("business-verification.php?business={$id}#documents") : ''],
        'page' => ['Ma page', $publicId !== '' ? module_url("business-customization.php?business={$id}") : ''],
        'send' => ['Envoi', $publicId !== '' ? module_url("business-verification.php?business={$id}#envoi") : ''],
    ];
    echo '<nav class="onboarding-progress pro-steps" aria-label="' . te('Étapes de création') . '"><ol>';
    $n = 0;
    foreach ($steps as $key => [$label, $href]) {
        $n++;
        $isDone = in_array($key, $done, true) && $key !== $current;
        $inner = '<span>' . ($isDone ? '✓' : $n) . '</span><b>' . te($label) . '</b>';
        echo '<li class="' . ($key === $current ? 'is-active' : ($isDone ? 'is-complete' : '')) . '"' . ($key === $current ? ' aria-current="step"' : '') . '>'
            . ($href !== '' && $key !== $current || $key === 'page' ? '<a href="' . auth_h($href) . '">' . $inner . '</a>' : $inner) . '</li>';
    }
    echo '</ol></nav>';
}

/** Date lisible dans la langue choisie : « mar. 22 déc. », avec l'heure si besoin. */
function pro_date(DateTimeInterface $date, bool $withTime = false): string
{
    $days = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
    $months = [1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    return t($days[(int)$date->format('w')]) . ' ' . $date->format('j') . ' ' . t($months[(int)$date->format('n')]) . ($withTime ? ' · ' . $date->format('H:i') : '');
}

function pro_money(float $amount): string
{
    return number_format($amount, fmod($amount, 1.0) === 0.0 ? 0 : 2, ',', ' ') . ' MAD';
}
