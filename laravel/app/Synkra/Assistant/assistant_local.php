<?php
declare(strict_types=1);

/**
 * Moteur gratuit de l'assistant SYNKRA : comprend la question et répond avec les données du site.
 * Aucun service externe, aucun paiement. Ouvert à tous les visiteurs.
 *
 * La langue de la question est reconnue dans assistant_language.php.
 * Ordre : politesse → sujets hors plateforme → fonctionnement du site → plats et santé → une entreprise précise → recherche (ville, budget, prix).
 */

/** Texte sans accents ni majuscules, pour comparer. */
function assistant_plain(string $text): string
{
    return strtr(mb_strtolower($text), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c', 'œ' => 'oe', '’' => "'"]);
}

/** Questions sur le site : [mots cherchés, réponse, lien facultatif]. */
function assistant_site_answers(): array
{
    return [
        ['/annul|cancel|الغاء|إلغاء/u', 'Ouvrez « Mes réservations » ou la page de votre commande, puis annulez. Faites-le le plus tôt possible : l’entreprise est prévenue.', ['Mes réservations', route('reservations')]],
        ['/\b(rappel|oubli\w*|reminder)\b|تذكير/u', 'La veille de votre commande ou réservation, vous recevez un rappel sur le site et par e-mail.', null],
        ['/(cre|ouvr|ajout|inscri|publi)\w* .{0,25}(entreprise|boutique|restaurant|business|societe|page|activite)|devenir pro|create .{0,15}business|إنشاء مقاول|أنشئ/u', 'Choisissez votre métier, remplissez vos informations, ajoutez vos documents légaux et au moins 2 photos, puis envoyez le dossier. Après l’accord de SYNKRA, vous publiez votre page. C’est gratuit.', ['Créer une entreprise', route('business.onboarding')]],
        ['/\b(documents?|papiers?|registre|ice|cin|legal\w*|legaux)\b|وثائق/u', 'Il faut une carte nationale, un registre de commerce ou une carte d’auto-entrepreneur, un document fiscal avec l’ICE et une vraie photo. Chaque papier est contrôlé tout de suite, puis SYNKRA donne la réponse finale.', ['Créer une entreprise', route('business.onboarding')]],
        ['/mot de passe|password|كلمة المرور/u', 'Sur la page de connexion, cliquez sur « Mot de passe oublié ». Vous recevez un lien par e-mail.', ['Se connecter', route('login')]],
        ['/(cre|ouvr)\w* .{0,12}compte|m.inscri|sign ?up|إنشاء حساب/u', 'Créer un compte est gratuit : votre nom, votre e-mail et un mot de passe suffisent.', ['Créer mon compte', route('login') . '?theme=platform&mode=signup']],
        ['/\b(pay\w*|paiement|carte bancaire|especes|cash|commission)\b|الدفع/u', 'Vous choisissez au moment de commander : payer sur place ou à la livraison, ou payer en ligne. Le paiement en ligne est pour l’instant une démonstration : aucun argent réel n’est pris. Le site est gratuit pour les clients.', null],
        ['/comment .{0,25}(reserv|command|marche|fonctionn|achet)|how .{0,20}(book|order|work)|كيف .{0,20}(أحجز|احجز|أطلب|تعمل)/u', 'Choisissez un service, une entreprise et une date, puis envoyez votre demande. L’entreprise accepte ou refuse, et vous recevez sa réponse sur le site et par e-mail.', ['Tous les services', route('services.index')]],
        ['/(repons|confirm|accept|statut|suivre|suivi|ou est ma|where is my)/u', 'La réponse de l’entreprise arrive dans vos notifications et par e-mail. Vous suivez aussi chaque étape sur la page de votre commande.', ['Mes notifications', route('notifications.index')]],
        ['/\b(avis|note[rz]?|commentaire|review)\b|تقييم/u', 'Après votre commande, vous pouvez laisser une note et un commentaire dans « Mes avis ».', ['Mes avis', route('reviews.mine')]],
    ];
}

/** @return list<array> plats en vente dont le nom est dans la question (ou tous si $all) */
function assistant_dishes(PDO $db): array
{
    try {
        return $db->query("SELECT d.id, d.name, d.price, d.ingredients, d.allergens, d.health_flags, d.spice_level, d.is_vegetarian, b.public_id FROM food_dishes d
            INNER JOIN businesses b ON b.id=d.business_id WHERE d.is_available=1 AND b.verification_status='approved' AND b.operational_status='active' ORDER BY d.price LIMIT 1500")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return [];
    }
}

/** Allergie, maladie ou régime cité dans la question : clé de food_health_advice(), « vegetarian », ou null. */
function assistant_health_topic(string $plain): ?string
{
    foreach (['allergy:gluten' => 'gluten|غلوتين', 'celiac' => 'coeliaque|celiac', 'allergy:milk' => 'lactose|lait\b|laitier|milk|dairy|حليب', 'allergy:eggs' => 'oeufs?\b|eggs?\b|بيض', 'allergy:peanuts' => 'arachide|cacahuete|peanut|فول سوداني',
        'allergy:nuts' => 'fruits? a coque|amande|noix|\bnuts?\b|لوز', 'allergy:sesame' => 'sesame|سمسم', 'allergy:crustaceans' => 'crustace|crevette|shrimp', 'allergy:molluscs' => 'mollusque|calamar', 'allergy:fish' => 'poisson|\bfish|سمك',
        'diabetes' => 'diabet|sucre\b|سكري', 'hypertension' => 'hypertension|tension|\bsel\b|ضغط', 'favism' => 'favisme|g6pd', 'kidney' => '\brein', 'cholesterol' => 'cholesterol|coeur', 'gout' => '\bgoutte|acide urique', 'stomach' => 'estomac|reflux|ulcere',
        'vegetarian' => 'vegetarien|vegan|sans viande|vegetarian|نباتي'] as $key => $pattern) {
        if (preg_match('/' . $pattern . '/u', $plain) === 1) return $key;
    }
    return null;
}

/** La composition écrite cite-t-elle l'aliment, même si la cuisine a oublié de cocher l'allergène ? */
function assistant_mentions(string $topic, string $text): bool
{
    $gluten = 'ble\b|farine|semoule|couscous|vermicelle|pain|khobz|orge|seigle|warqa|feuillete|msemen|baghrir|pate|biscuit|briouat|pastilla|chebakia';
    $patterns = ['allergy:gluten' => $gluten, 'celiac' => $gluten, 'allergy:milk' => 'lait|beurre|smen|fromage|creme|yaourt|jben', 'allergy:eggs' => 'oeuf|mayonnaise|meringue',
        'allergy:peanuts' => 'arachide|cacahuete', 'allergy:nuts' => 'amande|noix|noisette|pistache|cajou|amlou', 'allergy:sesame' => 'sesame|tahin', 'allergy:fish' => 'poisson|sardine|anchois|thon|dorade|saumon|chermoula de mer',
        'allergy:crustaceans' => 'crevette|crabe|langoust|homard', 'allergy:molluscs' => 'calamar|moule|poulpe|escargot|babbouche|seiche', 'favism' => 'feve|bissara', 'diabetes' => 'sucre|miel|sirop|datte|confit'];
    return isset($patterns[$topic]) && preg_match('/' . $patterns[$topic] . '/u', assistant_plain($text)) === 1;
}

/** Réponses sur les plats : composition, allergies, maladies. */
function assistant_food_answer(PDO $db, array $catalog, string $question, array $words): ?array
{
    $plain = assistant_plain($question);
    $asksContent = preg_match('/contien|contenu|ingredient|compos|dedans|prepar\w* avec|what.s in|مكونات|يحتوي/u', $plain) === 1;
    $asksHealth = preg_match('/allerg|maladi|regime|\bsans\b|intoleran|diabet|coeliaque|hypertension|cholesterol|favisme|vegeta|vegan|without|free\b|contien|convien|puis.je manger|peut manger|حساسية|بدون/u', $plain) === 1;
    if (!$asksContent && !$asksHealth) return null;
    $topic = assistant_health_topic($plain);
    $shops = array_column($catalog, null, 'public_id');
    $dishes = array_values(array_filter(assistant_dishes($db), static fn(array $d): bool => isset($shops[$d['public_id']])));
    // Dans « allergique aux amandes, la pastilla convient ? », le plat est la pastilla, pas les amandes.
    $dishWords = $topic === null ? $words : array_values(array_filter($words, static fn(string $w): bool => assistant_health_topic($w) === null && !assistant_mentions($topic, $w . ' ') || in_array($w, ['couscou', 'pastilla', 'chebakia', 'bissara', 'babbouche', 'briouate', 'msemen', 'baghrir'], true)));
    $named = [];
    foreach ($dishes as $dish) {
        $hits = count(array_intersect($dishWords, assistant_words((string)$dish['name'])));
        if ($hits > 0) $named[] = ['hits' => $hits] + $dish;
    }
    usort($named, static fn(array $a, array $b): int => $b['hits'] <=> $a['hits']);
    $warning = t('Prévenez toujours l’entreprise de votre allergie ou maladie avant de commander.');
    $advice = static fn(array $dish): ?array => food_health_advice($dish)[$topic] ?? null;
    $link = static fn(array $dish): array => [(string)$shops[$dish['public_id']]['display_name'], (string)$shops[$dish['public_id']]['url']];
    $isList = preg_match('/quel|plats|liste|sans |cherche|which|without/u', $plain) === 1 && preg_match('/contien|convien/u', $plain) !== 1;

    if ($named !== [] && !($isList && $topic !== null)) {
        $best = array_slice(array_filter($named, static fn(array $d): bool => $d['hits'] === $named[0]['hits']), 0, 3);
        $lines = [];
        foreach ($best as $dish) {
            $line = $dish['name'] . ' — ' . $shops[$dish['public_id']]['display_name'];
            if ($topic !== null && $topic !== 'vegetarian') {
                $found = $advice($dish);
                $line .= ' : ' . ($found === null ? t(assistant_mentions($topic, $dish['name'] . ' ' . $dish['ingredients']) ? 'déconseillé : la composition en contient peut-être' : 'rien de signalé pour ce point, à confirmer avec la cuisine') : t($found['level'] === 'avoid' ? 'déconseillé' : 'avec modération') . ' (' . implode(', ', array_map('t', $found['reasons'])) . ')');
            } elseif ($topic === 'vegetarian') {
                $line .= ' : ' . t((int)$dish['is_vegetarian'] === 1 ? 'végétarien' : 'pas végétarien');
            } else {
                $line .= ' : ' . ($dish['ingredients'] ? mb_substr((string)$dish['ingredients'], 0, 320) : t('composition non indiquée, demandez à l’entreprise'));
            }
            $lines[] = $line;
        }
        return ['text' => implode("\n", $lines) . "\n" . $warning, 'links' => array_values(array_unique(array_map($link, $best), SORT_REGULAR))];
    }
    if ($topic === null) return null;
    // « Quels plats sans gluten ? » : seulement les plats dont la composition est connue.
    $cityWords = array_intersect($words, assistant_words(implode(' ', array_column($catalog, 'city'))));
    $safe = array_values(array_filter($named !== [] ? $named : $dishes, static function (array $d) use ($topic, $advice, $shops, $cityWords): bool {
        if ($cityWords !== [] && array_intersect($cityWords, assistant_words((string)$shops[$d['public_id']]['city'])) === []) return false;
        return $topic === 'vegetarian' ? (int)$d['is_vegetarian'] === 1 : trim((string)$d['ingredients']) !== '' && $advice($d) === null && !assistant_mentions($topic, $d['name'] . ' ' . $d['ingredients']);
    }));
    if ($safe === []) return ['text' => t('Je ne trouve pas de plat sûr pour ce point. Demandez directement à l’entreprise.'), 'links' => []];
    $lines = [];
    $links = [];
    $seen = [];
    foreach ($safe as $dish) {
        if (isset($seen[$dish['name']]) || count($lines) === 5) continue;
        $seen[$dish['name']] = true;
        $lines[] = $dish['name'] . ' : ' . round((float)$dish['price']) . ' MAD — ' . $shops[$dish['public_id']]['display_name'] . ' (' . $shops[$dish['public_id']]['city'] . ')';
        $links[] = $link($dish);
    }
    return ['text' => t('Ces plats semblent convenir, d’après la composition écrite par les cuisines :') . "\n" . implode("\n", $lines) . "\n" . $warning, 'links' => array_slice(array_values(array_unique($links, SORT_REGULAR)), 0, 4)];
}

/** L'entreprise nommée dans la question, ou null. */
function assistant_named_business(array $catalog, string $question): ?array
{
    $plain = ' ' . preg_replace('/[^\p{L}\p{N}]+/u', ' ', assistant_plain($question)) . ' ';
    $best = null;
    foreach ($catalog as $b) {
        $full = trim((string)preg_replace('/[^\p{L}\p{N}]+/u', ' ', assistant_plain((string)$b['display_name'])));
        $short = $b['type_key'] === 'coworking' ? $full : implode(' ', array_slice(explode(' ', $full), 0, 2));
        foreach ([$full, $short] as $name) {
            if (mb_strlen($name) >= 6 && str_contains($plain, ' ' . $name . ' ') && mb_strlen($name) > ($best['length'] ?? 0)) $best = ['length' => mb_strlen($name), 'business' => $b];
        }
    }
    return $best['business'] ?? null;
}

/** Horaires, adresse, contact ou prestations d'une entreprise précise. */
function assistant_business_answer(PDO $db, array $b, string $question): array
{
    $plain = assistant_plain($question);
    $links = [[(string)$b['display_name'], (string)$b['url']]];
    if (preg_match('/horaire|heure|ouver|ouvre|ferm|open|clos|hours|أوقات|مفتوح/u', $plain) === 1) {
        $query = $db->prepare('SELECT weekday, is_closed, opens_at, closes_at FROM business_hours WHERE business_id=? ORDER BY weekday');
        $query->execute([(int)$b['id']]);
        $days = [1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
        $lines = [];
        foreach ($query as $row) $lines[] = t($days[(int)$row['weekday']] ?? '') . ' : ' . ((int)$row['is_closed'] === 1 || $row['opens_at'] === null ? t('fermé') : substr((string)$row['opens_at'], 0, 5) . ' – ' . substr((string)$row['closes_at'], 0, 5));
        return ['text' => $b['display_name'] . "\n" . ($lines !== [] ? implode("\n", $lines) : t('Les horaires ne sont pas indiqués.')), 'links' => $links];
    }
    if (preg_match('/adresse|ou se trouve|ou est|situe|telephone|numero|contact|appeler|joindre|where|address|phone|عنوان|هاتف/u', $plain) === 1) {
        $query = $db->prepare('SELECT address_line_1, city FROM businesses WHERE id=?');
        $query->execute([(int)$b['id']]);
        $row = $query->fetch(PDO::FETCH_ASSOC) ?: [];
        return ['text' => $b['display_name'] . "\n" . implode(', ', array_filter([$row['address_line_1'] ?? '', $row['city'] ?? ''])) . (empty($row['address_line_1']) ? "\n" . t('Demandez l’adresse exacte à l’entreprise.') : ''), 'links' => $links];
    }
    $words = assistant_words($question);
    $offers = array_values(array_filter($b['offers'], static fn(array $o): bool => array_intersect($words, array_diff(assistant_words($o['name']), assistant_words((string)$b['display_name']))) !== [])) ?: $b['offers'];
    return ['text' => $b['display_name'] . ' (' . $b['city'] . ")\n" . (implode("\n", array_map('assistant_offer_line', array_slice($offers, 0, 6))) ?: t('Pas encore de prestation.')), 'links' => $links];
}

/** Nom d'un métier dans la langue de la réponse. */
function assistant_label(string $name): string
{
    $lang = (string)request()->attributes->get('answer_lang', 'fr');
    $lang = $lang === 'dar' ? 'ar' : $lang;
    return in_array($lang, ['en', 'ar'], true) ? page_translate($name, $lang) ?? $name : $name;
}

function assistant_offer_line(array $o): string
{
    return $o['name'] . ' : ' . number_format($o['price'], 0, ',', ' ') . ' MAD' . ($o['unit'] !== '' ? ' / ' . t($o['unit']) : '');
}

/** Budget maximum écrit dans la question (« moins de 300 dh », « 200 MAD max »), ou null. */
function assistant_budget(string $plain): ?float
{
    $number = '(\d{1,3}(?:[ .]\d{3})+|\d{1,6})';
    if (preg_match('/(?:moins de|moins que|max(?:imum)?|budget(?: de)?|jusqu.?a|pas plus de|under|below|less than|up to|أقل من)\s*:?\s*' . $number . '/u', $plain, $m) === 1
        || preg_match('/' . $number . '\s*(?:dh|dhs|mad|dirhams?|درهم)?\s*(?:max|maximum|au plus)/u', $plain, $m) === 1) return (float)preg_replace('/\D/', '', $m[1]);
    return null;
}

/** Corrige une petite faute de frappe avec les mots du site (« couscouss », « tajin »). */
function assistant_correct(array $words, array $vocabulary): array
{
    return array_map(static function (string $word) use ($vocabulary): string {
        if (isset($vocabulary[$word]) || strlen($word) < 5 || preg_match('/[^a-z]/', $word) === 1) return $word;
        foreach (array_keys($vocabulary) as $known) {
            $known = (string)$known;
            if (strlen($known) >= 5 && $known[0] === $word[0] && abs(strlen($known) - strlen($word)) <= 1 && levenshtein($word, $known) === 1) return $known;
        }
        return $word;
    }, $words);
}

/**
 * Réponse gratuite à une question libre, ou null si elle ne concerne pas les services du site.
 * @param list<array{role:string,content:string}> $history
 * @return array{text:string,links:list<array{0:string,1:string}>,sure?:bool}|null
 */
function assistant_free_answer(PDO $db, array $catalog, string $question, array $history = []): ?array
{
    $question = strtr($question, ['الدار البيضاء' => ' Casablanca ', 'كازا' => ' Casablanca ', 'مراكش' => ' Marrakech ', 'الرباط' => ' Rabat ', 'فاس' => ' Fès ', 'طنجة' => ' Tanger ', 'أكادير' => ' Agadir ', 'اكادير' => ' Agadir ', 'الصويرة' => ' Essaouira ', 'شفشاون' => ' Chefchaouen ', 'تطوان' => ' Tétouan ', 'مرزوكة' => ' Merzouga ', 'ورزازات' => ' Ouarzazate ', 'الداخلة' => ' Dakhla ', 'الحسيمة' => ' Al Hoceima ', 'تمارة' => ' Témara ']);
    $plain = trim(assistant_plain($question));
    $sure = static fn(string $text, array $links = []): array => ['text' => $text, 'links' => $links, 'sure' => true];
    $talk = assistant_small_talk($plain);
    if ($talk !== null) return $sure($talk);
    // « Salut, je cherche… » : la salutation ne fait pas partie de la question.
    $language = (string)request()->attributes->get('answer_lang', 'fr');
    $question = (string)preg_replace('/\A\s*(?:bonjour|bonsoir|salut|slt|salam|slm|hello|hi|hey|السلام عليكم|سلام|مرحبا)[\s,!.،]+/iu', '', $question);
    $question = assistant_to_french($question, $language);
    foreach ($history as $i => $turn) if ($turn['role'] === 'user') $history[$i]['content'] = assistant_to_french($turn['content'], assistant_question_language($turn['content'], 'fr'));
    $plain = trim(assistant_plain($question));
    if (assistant_is_off_topic($plain)) return assistant_off_topic();
    if (preg_match('/(quels?|quelles|liste|tous|what|which).{0,20}services|qu.est.ce que (vous|tu) (propos|fai)|الخدمات|\Aservices?\z|(quels?|quelles) .{0,12}\bservices/u', trim((string)preg_replace('/\b(homa|dyalkom|dyalkoum|li|les|vos|your|our)\b|[?؟.!]/u', '', $plain))) === 1) {
        return $sure(t('Voici nos services :') . "\n" . implode("\n", array_map('assistant_label', array_unique(array_column($catalog, 'type_name')))), [[t('Tous les services'), route('services.index')]]);
    }
    if (preg_match('/(quelles?|liste|which).{0,12}(villes?|cities)|المدن/u', $plain) === 1) return $sure(t('Nos entreprises sont dans ces villes :') . ' ' . implode(', ', array_unique(array_filter(array_column($catalog, 'city')))) . '.');

    $business = assistant_named_business($catalog, $question);
    $words = assistant_words($question);
    if ($business === null) {
        foreach (assistant_site_answers() as [$pattern, $text, $link]) {
            if (preg_match($pattern, $plain) === 1) return $sure(t($text), $link !== null ? [[t($link[0]), $link[1]]] : []);
        }
    }
    $food = assistant_food_answer($db, $catalog, $question, $words);
    if ($food !== null) return ['sure' => true] + $food;
    if ($business !== null) return ['sure' => true] + assistant_business_answer($db, $business, $question);

    $answer = assistant_local_answer($catalog, $question);
    // « Et à Fès ? », « et moins cher ? » : la question continue la précédente.
    $follows = preg_match('/^(et|ok|mais|and|و)\b/u', $plain) === 1 || $words === [];
    if ($follows) {
        $cities = assistant_words(implode(' ', array_column($catalog, 'city')));
        // Dernière question qui nommait un sujet, et dernière ville citée.
        $previous = '';
        $lastCity = [];
        foreach ($history as $turn) {
            if ($turn['role'] !== 'user') continue;
            $said = assistant_words($turn['content']);
            if (array_diff($said, $cities) !== []) $previous = $turn['content'];
            $lastCity = array_intersect($said, $cities) ?: $lastCity;
        }
        $subject = array_diff(assistant_words($previous), $cities);
        $sameTopic = array_diff($words, $cities) === [] || $answer === null;
        if ($subject !== [] && $sameTopic) {
            $keep = array_intersect($words, $cities) === [] ? $lastCity : [];
            $answer = assistant_local_answer($catalog, implode(' ', [...$subject, ...$keep]) . ' ' . $question) ?? $answer;
        }
    }
    return $answer;
}
