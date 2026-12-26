<?php
declare(strict_types=1);

/**
 * Traduction des pages entières en anglais ou en arabe.
 * Les pages sont écrites en français. Quand la personne choisit une autre langue, les textes connus
 * sont remplacés juste avant l'envoi. En français, rien n'est touché.
 * Ce que les entreprises et les clients écrivent (noms, descriptions, avis, plats) garde sa langue.
 * Dictionnaires : lang/synkra/{en,ar,pro,pages}.php ; phrases variables : lang/synkra/modeles.php.
 */

/** Forme commune pour comparer : espaces simples, même apostrophe, nombres remplacés par « # ». */
function page_text_key(string $text): string
{
    $text = trim((string)preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $text));
    return (string)preg_replace('/\d+/', '#', str_replace("'", '’', $text));
}

/** @return array<string,string> */
function page_dictionary(string $lang): array
{
    static $cache = [];
    if (isset($cache[$lang])) return $cache[$lang];
    $side = $lang === 'en' ? 0 : 1;
    $dictionary = [];
    foreach (['pro', 'pages'] as $file) foreach ((array)require lang_path('synkra/' . $file . '.php') as $fr => $pair) {
        if (($pair[$side] ?? null) !== null) $dictionary[page_text_key((string)$fr)] ??= page_text_mark((string)$pair[$side]);
    }
    foreach ((array)require lang_path('synkra/' . $lang . '.php') as $fr => $text) $dictionary[page_text_key((string)$fr)] = page_text_mark((string)$text);
    return $cache[$lang] = $dictionary;
}

function page_text_mark(string $text): string
{
    return (string)preg_replace('/\d+/', '#', $text);
}

/** @return list<array{0:string,1:string,2:string}> [début fixe, expression, traduction] */
function page_patterns(string $lang): array
{
    static $cache = [];
    if (isset($cache[$lang])) return $cache[$lang];
    $list = [];
    foreach ((array)require lang_path('synkra/modeles.php') as $fr => $pair) {
        $fr = (string)$fr;
        $regex = str_replace(['\*', '\#'], ['(.+?)', '(\d+)'], preg_quote($fr, '~'));
        $list[] = [substr($fr, 0, strcspn($fr, '*#')), '~\A' . $regex . '\z~u', (string)$pair[$lang === 'en' ? 0 : 1]];
    }
    return $cache[$lang] = $list;
}

/** Remet les nombres du texte d'origine à leur place dans la traduction. */
function page_numbers(string $translation, string $source): ?string
{
    if (!str_contains($translation, '#')) return $translation;
    preg_match_all('/\d+/', $source, $found);
    if (count($found[0]) !== substr_count($translation, '#')) return null;
    foreach ($found[0] as $number) $translation = (string)preg_replace('/#/', $number, $translation, 1);
    return $translation;
}

/** Traduction d'un texte, ou null s'il n'est pas connu. */
function page_translate(string $text, string $lang, int $depth = 0): ?string
{
    static $done = [];
    $text = trim((string)preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $text));
    if ($text === '' || preg_match('/\p{L}/u', $text) !== 1) return null;
    $slot = $lang . $depth . $text;
    if (!array_key_exists($slot, $done)) $done[$slot] = page_translate_new($text, $lang, $depth);
    return $done[$slot];
}

function page_translate_new(string $text, string $lang, int $depth): ?string
{
    $dictionary = page_dictionary($lang);
    $find = static function (string $part) use ($dictionary): ?string {
        $known = $dictionary[page_text_key($part)] ?? null;
        return $known === null ? null : page_numbers($known, $part);
    };
    if (($known = $find($text)) !== null) return $known;
    // Ponctuation ou signe autour d'un texte connu.
    if (preg_match('/\A([←→·+−✓✗×(]\s*)?(.+?)(\s*[.:·→…*!)]+)?\z/u', $text, $m) === 1 && ($m[1] !== '' || ($m[3] ?? '') !== '')) {
        if (($known = $find($m[2])) !== null) return $m[1] . $known . ($m[3] ?? '');
    }
    if (($known = $find($text . '.')) !== null) return rtrim($known, '.');
    $first = mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    if ($first !== $text && ($known = $find($first)) !== null) return mb_strtolower(mb_substr($known, 0, 1)) . mb_substr($known, 1);
    if ($depth > 3) return null;

    $typed = str_replace("'", '’', $text);
    foreach (page_patterns($lang) as [$start, $regex, $translation]) {
        if ($start !== '' && !str_starts_with($typed, $start)) continue;
        if (preg_match($regex, $typed, $m) !== 1) continue;
        $values = array_slice($m, 1);
        // Les parties gardées sont traduites à leur tour quand elles sont connues.
        $stars = [];
        $numbers = [];
        foreach ($values as $value) if (preg_match('/\A\d+\z/', $value) === 1) $numbers[] = $value; else $stars[] = page_translate($value, $lang, $depth + 1) ?? $value;
        if (count($numbers) !== substr_count($translation, '#')) {
            // Un nom fait seulement de chiffres (« * » = 250) : on suit l'ordre d'apparition.
            $all = $values;
            return (string)preg_replace_callback('/[*#]/', static function () use (&$all): string { return (string)array_shift($all); }, $translation);
        }
        return (string)preg_replace_callback('/[*#]/', static function (array $sign) use (&$stars, &$numbers): string {
            return (string)($sign[0] === '*' ? array_shift($stars) : array_shift($numbers));
        }, $translation);
    }
    // Plusieurs morceaux : « Marrakech · 4 avis », « Prix : 250 MAD ».
    foreach (['/(\s*[·|•→]\s+)/u', '/(\s+[—–]\s+)/u', '/(\s*:\s+)/u', '/(\.\s+)/u'] as $separator) {
        $parts = preg_split($separator, $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        if (count($parts) < 3) continue;
        $changed = false;
        foreach ($parts as $i => $part) if ($i % 2 === 0 && ($known = page_translate($part, $lang, $depth + 1)) !== null) {
            $parts[$i] = $known;
            $changed = true;
        }
        if ($changed) return implode('', $parts);
    }
    // Une liste avec des virgules : seulement si tous les morceaux sont connus.
    if (preg_match('/,\s/', $text) === 1) {
        $parts = array_map(static fn(string $part): ?string => preg_match('/\p{L}/u', $part) === 1 ? page_translate($part, $lang, 4) : $part, preg_split('/,\s+/u', $text) ?: []);
        if (!in_array(null, $parts, true)) return implode($lang === 'ar' ? '، ' : ', ', $parts);
    }
    if (preg_match('/\A(.+?) \((.+)\)\z/u', $text, $m) === 1) {
        $head = page_translate($m[1], $lang, $depth + 1);
        $inside = page_translate($m[2], $lang, $depth + 1);
        if ($head !== null || $inside !== null) return ($head ?? $m[1]) . ' (' . ($inside ?? $m[2]) . ')';
    }
    if ($lang === 'ar' && preg_match('/\A[−+-]?\d[\d\s.,]* MAD\z/u', $text) === 1) return str_replace('MAD', 'درهم', $text);
    return null;
}

/** Traduit les textes et les étiquettes d'une page HTML. Scripts, styles et champs remplis ne changent pas. */
function page_translate_html(string $html, string $lang): string
{
    $pieces = preg_split('~(<!--.*?-->|<(?:script|style|textarea|pre)\b.*?</(?:script|style|textarea|pre)>|<[a-zA-Z/!](?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>)~s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($pieces === false) return $html;
    $flags = ENT_QUOTES | ENT_HTML5;
    $say = static function (string $raw) use ($lang, $flags): string {
        if (preg_match('/\p{L}/u', $raw) !== 1) return $raw;
        $known = page_translate(html_entity_decode($raw, $flags, 'UTF-8'), $lang);
        if ($known === null) return $raw;
        preg_match('/\A(\s*).*?(\s*)\z/su', $raw, $m);
        return $m[1] . htmlspecialchars($known, ENT_QUOTES, 'UTF-8') . $m[2];
    };
    foreach ($pieces as $i => $piece) {
        if ($piece === '') continue;
        if ($i % 2 === 0) {
            // Un choix de liste sans valeur envoie son texte : la valeur française est gardée.
            if ($i > 0 && preg_match('/\A<option\b(?![^>]*\svalue=)([^>]*)>\z/i', $pieces[$i - 1], $m) === 1) {
                $pieces[$i - 1] = '<option value="' . htmlspecialchars(html_entity_decode(trim($piece), $flags, 'UTF-8'), ENT_QUOTES, 'UTF-8') . '"' . $m[1] . '>';
            }
            $pieces[$i] = $say($piece);
            // Un texte resté en lettres latines dans une page arabe garde sa ponctuation du bon côté.
            if ($lang === 'ar' && $i > 0 && $pieces[$i] === $piece && preg_match('/\p{L}[^\s]*\s+\S/u', $piece) === 1 && preg_match('/\p{Arabic}/u', $piece) !== 1 && preg_match('/\A<(?:p|h[1-4]|span|strong|li|dd|td|small|figcaption|div)\b/', $pieces[$i - 1]) === 1) $pieces[$i] = '<bdi>' . $piece . '</bdi>';
        } elseif (str_starts_with($piece, '<textarea')) {
            $pieces[$i] = (string)preg_replace_callback('~\bplaceholder="([^"]*)"~', static fn(array $m): string => 'placeholder="' . $say($m[1]) . '"', $piece, 1);
        } elseif (preg_match('~\A<(?:!|/|script|style|pre)~', $piece) !== 1 && preg_match('~\b(?:placeholder|aria-label|title|alt|data-confirm|data-title|data-label|data-tip|data-loading|content|value)=~', $piece) === 1) {
            $names = 'placeholder|aria-label|title|alt|data-confirm|data-title|data-label|data-tip|data-loading' . (preg_match('~\A<meta\b[^>]*name="description"~', $piece) === 1 ? '|content' : '') . (preg_match('~\A<input\b[^>]*type="(?:submit|button)"~', $piece) === 1 ? '|value' : '');
            $pieces[$i] = (string)preg_replace_callback('~(\s(?:' . $names . ')=")([^"]*)"~', static fn(array $m): string => $m[1] . $say($m[2]) . '"', $piece);
        }
    }
    $html = implode('', $pieces);
    return (string)preg_replace('~<html lang="fr"(?: dir="ltr")?~', '<html lang="' . $lang . '" dir="' . ($lang === 'ar' ? 'rtl' : 'ltr') . '"', $html, 1);
}
