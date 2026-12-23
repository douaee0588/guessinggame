<?php
declare(strict_types=1);

/**
 * Informations des pages légales.
 * À COMPLÉTER avant la mise en ligne : remplacez les valeurs entre crochets par celles de votre société.
 */

const LEGAL_INFO = [
    'name' => 'SYNKRA',
    'company' => '[Raison sociale et forme juridique]',
    'address' => '[Adresse du siège]',
    'register' => '[RC / ICE / numéro d’immatriculation]',
    'email' => 'synkra7@gmail.com',
    'host' => '[Nom et adresse de l’hébergeur]',
    'cndp' => '[Numéro de déclaration ou d’autorisation CNDP]',
    'updated' => '16 décembre 2026',
];

const LEGAL_PAGES = [
    'terms' => 'Conditions d’utilisation',
    'privacy' => 'Politique de confidentialité',
    'cookies' => 'Cookies',
    'notice' => 'Mentions légales',
];

function legal_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function legal_info(string $key): string
{
    return legal_h(LEGAL_INFO[$key] ?? '');
}
