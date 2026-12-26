<?php
declare(strict_types=1);

/**
 * Langue de l'interface : français (par défaut), anglais, arabe.
 * Choix par ?lang=fr|en|ar, gardé un an dans le cookie « synkra_lang ».
 * Les textes sont écrits en français dans les pages ; t() renvoie la traduction
 * trouvée dans lang/synkra/<langue>.php, ou le français si elle manque.
 */

const SYNKRA_LANGS = ['fr' => 'Français', 'en' => 'English', 'ar' => 'العربية'];

function synkra_lang(): string
{
    $lang = request()->attributes->get('synkra_lang');
    if (is_string($lang)) return $lang;
    $asked = is_string(request()->query('lang')) ? strtolower(request()->query('lang')) : '';
    if (isset(SYNKRA_LANGS[$asked])) {
        $lang = $asked;
        Illuminate\Support\Facades\Cookie::queue(cookie('synkra_lang', $lang, 525600, '/', null, request()->isSecure(), false, false, 'lax'));
        request()->attributes->set('synkra_lang', $lang);
        return $lang;
    }
    $cookie = (string)request()->cookie('synkra_lang', '');
    $lang = isset(SYNKRA_LANGS[$cookie]) ? $cookie : 'fr';
    request()->attributes->set('synkra_lang', $lang);
    return $lang;
}

function synkra_dir(): string
{
    return synkra_lang() === 'ar' ? 'rtl' : 'ltr';
}

if (!function_exists('t')) {
function t(string $fr): string
{
    // L'assistant répond dans la langue de la question, même si la page est dans une autre langue.
    $answer = request()->attributes->get('answer_lang');
    if ($answer === 'dar' || $answer === 'daz') {
        static $darija = null;
        $darija ??= (array)require lang_path('synkra/darija.php');
        if (isset($darija[$fr])) return $darija[$fr][$answer === 'dar' ? 0 : 1];
    }
    static $dict = [];
    $lang = is_string($answer) ? ['dar' => 'ar', 'daz' => 'fr'][$answer] ?? $answer : synkra_lang();
    if ($lang === 'fr') return $fr;
    if (!isset($dict[$lang])) {
        $file = lang_path('synkra/' . $lang . '.php');
        $dict[$lang] = is_file($file) ? (array)require $file : [];
        // Pages professionnelles : un seul fichier, français => [anglais, arabe].
        foreach ((array)require lang_path('synkra/pro.php') as $source => $pair) $dict[$lang][$source] ??= $pair[$lang === 'en' ? 0 : 1];
    }
    return $dict[$lang][$fr] ?? page_translate($fr, $lang) ?? $fr;
}
}

/** Lien vers la page actuelle dans une autre langue (les autres paramètres sont gardés). */
function synkra_lang_url(string $lang): string
{
    $query = request()->query();
    $query['lang'] = $lang;
    return url()->current() . '?' . http_build_query($query);
}

/** Petit sélecteur de langue (liens simples, fonctionne sans JavaScript). */
function synkra_lang_switch(string $class = 'lang-switch', bool $theme = true): string
{
    $html = '<nav class="' . htmlspecialchars($class, ENT_QUOTES) . '" aria-label="' . htmlspecialchars(t('Langue'), ENT_QUOTES) . '">';
    foreach (SYNKRA_LANGS as $code => $label) {
        $current = $code === synkra_lang();
        $html .= '<a href="' . htmlspecialchars(synkra_lang_url($code), ENT_QUOTES) . '" lang="' . $code . '" hreflang="' . $code . '"'
            . ($current ? ' aria-current="true" class="is-current"' : '') . '>' . htmlspecialchars($label, ENT_QUOTES) . '</a>';
    }
    return $html . ($theme ? synkra_theme_button() : '') . '</nav>';
}

/** Affichage choisi : « light » (par défaut) ou « dark », gardé un an dans le cookie « synkra_theme ». */
function synkra_theme(): string
{
    return request()->cookie('synkra_theme') === 'dark' ? 'dark' : 'light';
}

/** Bouton clair / sombre (js/theme.js). */
function synkra_theme_button(): string
{
    $label = htmlspecialchars(t('Passer en mode sombre ou clair'), ENT_QUOTES);
    return '<button type="button" class="theme-switch" data-theme-switch aria-pressed="' . (synkra_theme() === 'dark' ? 'true' : 'false') . '" aria-label="' . $label . '" title="' . $label . '">'
        . '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path class="theme-moon" d="M20 14.5A8.5 8.5 0 1 1 9.5 4a7 7 0 0 0 10.5 10.5z"/><g class="theme-sun"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></g></svg></button>'
        . '<script defer src="' . asset('js/theme.js') . '?v=1"></script>';
}
