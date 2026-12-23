<?php
declare(strict_types=1);

/** Lecture et contrôle de ce qui est envoyé par les formulaires. */

/* ---------------------------------------------------------------------
 * Identifiants
 * ------------------------------------------------------------------- */

/** UUID v4 aléatoire, utilisé comme public_id. */
function module_uuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

function module_is_uuid(mixed $value): bool
{
    return is_string($value)
        && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $value) === 1;
}

/* ---------------------------------------------------------------------
 * Lecture et validation des entrées
 * Toutes ces fonctions refusent les tableaux (?x[]=1) et ajoutent un
 * message dans $errors au lieu de lancer une exception, pour afficher
 * toutes les erreurs d'un formulaire en une fois.
 * ------------------------------------------------------------------- */

function module_input(array $source, string $key): ?string
{
    $value = $source[$key] ?? null;
    return is_string($value) ? $value : null;
}

function module_text(array $source, string $key, string $label, int $maxLength, bool $required, array &$errors): string
{
    $raw = $source[$key] ?? '';
    if (!is_string($raw)) { $errors[] = "Le champ « {$label} » est invalide."; return ''; }
    $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $raw) ?? '');
    if ($required && $value === '') $errors[] = "Le champ « {$label} » est obligatoire.";
    if (mb_strlen($value) > $maxLength) $errors[] = "Le champ « {$label} » ne doit pas dépasser {$maxLength} caractères.";
    return $value;
}

function module_int(array $source, string $key, string $label, int $min, int $max, bool $required, array &$errors): ?int
{
    $raw = $source[$key] ?? '';
    if (!is_string($raw) && !is_int($raw)) { $errors[] = "Le champ « {$label} » est invalide."; return null; }
    if ((string)$raw === '') {
        if ($required) $errors[] = "Le champ « {$label} » est obligatoire.";
        return null;
    }
    $value = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($value === false) { $errors[] = "Le champ « {$label} » doit être un nombre entre {$min} et {$max}."; return null; }
    return $value;
}

/** Montant décimal positif renvoyé sous forme de chaîne « 123.45 » (jamais de float pour l'argent). */
function module_money(array $source, string $key, string $label, bool $required, array &$errors, string $max = '99999999.99'): ?string
{
    $raw = $source[$key] ?? '';
    if (!is_string($raw)) { $errors[] = "Le champ « {$label} » est invalide."; return null; }
    $raw = str_replace([' ', ','], ['', '.'], trim($raw));
    if ($raw === '') {
        if ($required) $errors[] = "Le champ « {$label} » est obligatoire.";
        return null;
    }
    if (preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/D', $raw) !== 1 || bccomp_safe($raw, $max) > 0) {
        $errors[] = "Le champ « {$label} » doit être un montant valide (ex. 150 ou 150.50).";
        return null;
    }
    return number_format((float)$raw, 2, '.', '');
}

/** Comparaison de deux montants « 12.34 » sans dépendre de l'extension bcmath. */
function bccomp_safe(string $a, string $b): int
{
    return (int)round((float)$a * 100) <=> (int)round((float)$b * 100);
}

/** Date « AAAA-MM-JJ » ou « AAAA-MM-JJTHH:MM » (champ datetime-local) → « AAAA-MM-JJ HH:MM:SS ». */
function module_datetime(array $source, string $key, string $label, bool $required, array &$errors): ?string
{
    $raw = $source[$key] ?? '';
    if (!is_string($raw)) { $errors[] = "Le champ « {$label} » est invalide."; return null; }
    $raw = trim($raw);
    if ($raw === '') {
        if ($required) $errors[] = "Le champ « {$label} » est obligatoire.";
        return null;
    }
    foreach (['Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
        $date = DateTimeImmutable::createFromFormat('!' . $format, $raw, new DateTimeZone('UTC'));
        if ($date !== false && $date->format($format) === $raw) return $date->format('Y-m-d H:i:s');
    }
    $errors[] = "Le champ « {$label} » doit être une date valide.";
    return null;
}

function module_choice(array $source, string $key, array $allowed, string $default): string
{
    $value = $source[$key] ?? null;
    return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
}

function module_page_number(array $source): int
{
    $page = filter_var($source['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
    return $page === false ? 1 : $page;
}

/** Lit un corps JSON (max 8 Ko) pour les petites API des modules. */
function module_read_json_body(int $maxBytes = 8192): array
{
    $contentType = strtolower(trim(explode(';', (string)(request()->header('Content-Type') ?? ''))[0]));
    if ($contentType !== 'application/json') throw new ModuleException('Envoyez la requête au format JSON.', 415);
    $body = request()->getContent();
    if (!is_string($body) || strlen($body) > $maxBytes) throw new ModuleException('Requête trop volumineuse.', 413);
    try {
        $data = json_decode($body, true, 8, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new ModuleException('JSON invalide.', 400);
    }
    if (!is_array($data)) throw new ModuleException('JSON invalide.', 400);
    return $data;
}

/** Valeur entière positive d'un identifiant envoyé en POST (sinon null). */
function module_post_id(string $key): ?int
{
    $id = filter_var(request()->post($key) ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}
