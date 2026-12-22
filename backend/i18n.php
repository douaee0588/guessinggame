<?php
declare(strict_types=1);

/**
 * Langue de l'interface : français (par défaut), anglais, arabe.
 * Choix par ?lang=fr|en|ar, gardé un an dans le cookie « synkra_lang ».
 * Les textes sont écrits en français dans les pages ; t() renvoie la traduction
 * trouvée dans backend/lang/<langue>.php, ou le français si elle manque.
 */

const SYNKRA_LANGS = ['fr' => 'Français', 'en' => 'English', 'ar' => 'العربية'];

function synkra_lang(): string
{
    static $lang = null;
    if ($lang !== null) return $lang;
    $asked = is_string($_GET['lang'] ?? null) ? strtolower($_GET['lang']) : '';
    if (isset(SYNKRA_LANGS[$asked])) {
        $lang = $asked;
        if (!headers_sent()) {
            setcookie('synkra_lang', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'httponly' => false,
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
        }
        return $lang;
    }
    $cookie = is_string($_COOKIE['synkra_lang'] ?? null) ? $_COOKIE['synkra_lang'] : '';
    return $lang = isset(SYNKRA_LANGS[$cookie]) ? $cookie : 'fr';
}

function synkra_dir(): string
{
    return synkra_lang() === 'ar' ? 'rtl' : 'ltr';
}

if (!function_exists('t')) {
function t(string $fr): string
{
    static $dict = [];
    $lang = synkra_lang();
    if ($lang === 'fr') return $fr;
    if (!isset($dict[$lang])) {
        $file = __DIR__ . '/lang/' . $lang . '.php';
        $dict[$lang] = is_file($file) ? (array)require $file : [];
        // Pages professionnelles : un seul fichier, français => [anglais, arabe].
        foreach ((array)require __DIR__ . '/lang/pro.php' as $source => $pair) $dict[$lang][$source] ??= $pair[$lang === 'en' ? 0 : 1];
    }
    return $dict[$lang][$fr] ?? $fr;
}
}

/** Lien vers la page actuelle dans une autre langue (les autres paramètres sont gardés). */
function synkra_lang_url(string $lang): string
{
    $query = $_GET;
    $query['lang'] = $lang;
    $path = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?') ?: '';
    return basename($path) . '?' . http_build_query($query);
}

/** Petit sélecteur de langue (liens simples, fonctionne sans JavaScript). */
function synkra_lang_switch(string $class = 'lang-switch'): string
{
    $html = '<nav class="' . htmlspecialchars($class, ENT_QUOTES) . '" aria-label="Langue">';
    foreach (SYNKRA_LANGS as $code => $label) {
        $current = $code === synkra_lang();
        $html .= '<a href="' . htmlspecialchars(synkra_lang_url($code), ENT_QUOTES) . '" lang="' . $code . '" hreflang="' . $code . '"'
            . ($current ? ' aria-current="true" class="is-current"' : '') . '>' . htmlspecialchars($label, ENT_QUOTES) . '</a>';
    }
    return $html . '</nav>';
}
