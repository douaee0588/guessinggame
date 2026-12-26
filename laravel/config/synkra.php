<?php

/** Réglages propres à SYNKRA. Les valeurs viennent du fichier .env. */
return [
    // Dossier privé des justificatifs des entreprises (jamais dans public/).
    'PRIVATE_DOCUMENTS_PATH' => env('PRIVATE_DOCUMENTS_PATH', ''),
    // Cloudflare Turnstile (anti-robots).
    'TURNSTILE_SITE_KEY' => env('TURNSTILE_SITE_KEY', ''),
    'TURNSTILE_SECRET_KEY' => env('TURNSTILE_SECRET_KEY', ''),
    // 1 derrière un proxy de confiance qui termine le HTTPS.
    'TRUST_PROXY' => env('TRUST_PROXY', '0'),
    // Assistant : vide = réponses gratuites de SYNKRA, sans aucun service payant.
    'ASSISTANT_API_KEY' => env('ASSISTANT_API_KEY', ''),
    'ASSISTANT_API_URL' => env('ASSISTANT_API_URL', ''),
    'ASSISTANT_MODEL' => env('ASSISTANT_MODEL', ''),
    'ASSISTANT_DAILY_LIMIT' => env('ASSISTANT_DAILY_LIMIT', ''),
];
