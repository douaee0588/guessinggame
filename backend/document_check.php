<?php
declare(strict_types=1);

/**
 * Contrôle automatique des documents légaux marocains.
 *
 * Le texte est lu dans le navigateur (js/document-reader.js : reconnaissance de texte français et arabe),
 * puis ce fichier cherche les mots-clés officiels de chaque document :
 *   mots-clés trouvés → document accepté ; sinon → document refusé, avec la raison.
 *
 * Limite : ce contrôle reconnaît le TYPE du document, il ne prouve pas qu'il est authentique, et le
 * texte vient du navigateur. L'équipe SYNKRA garde donc la décision finale dans l'administration.
 */

require_once __DIR__ . '/i18n.php';

const DOCUMENT_CHECK_MAX_TEXT = 20000;

/** Nombre de mots-clés différents à trouver (dont au moins un « propre au document »). */
const DOCUMENT_CHECK_MIN_KEYWORDS = 2;

/** Mots présents sur beaucoup de papiers officiels marocains : ils confirment, mais ne suffisent pas. */
const DOCUMENT_CHECK_COMMON = [
    'Royaume du Maroc' => ['royaume du maroc', 'المملكة المغربية'],
    'Maroc' => ['maroc', 'marocaine', 'المغرب'],
    'Ministère' => ['ministere', 'وزارة'],
    'Dirham' => ['dirhams', 'dhs'],
    'ICE' => ['identifiant commun de l entreprise', 'ice', 'التعريف الموحد للمقاولة'],
    'Raison sociale' => ['raison sociale', 'denomination', 'forme juridique'],
    'Activité' => ['activite', 'profession', 'النشاط'],
    'Siège ou adresse' => ['siege social', 'adresse', 'domicile', 'العنوان'],
    'Nom et prénom' => ['nom et prenom', 'prenom', 'الاسم'],
    'Date de naissance' => ['ne le', 'nee le', 'date de naissance', 'مزداد'],
];

/** type de document => [titre, à quoi il sert, exemples acceptés, obligatoire ?, mots-clés propres au document] */
const DOCUMENT_CHECK_TYPES = [
    'identity_card' => [
        'title' => 'Carte nationale (CIN) du responsable', 'required' => true,
        'help' => 'Photo nette ou scan du recto. La date de validité ne doit pas être dépassée.',
        'examples' => ['Carte nationale d’identité électronique', 'Carte de séjour marocaine'],
        'keywords' => [
            'Carte nationale d’identité' => ['carte nationale d identite', 'carte nationale', 'البطاقة الوطنية للتعريف', 'البطاقة الوطنية'],
            'Valable jusqu’au' => ['valable jusqu au', 'صالحة الى غاية', 'صالحة'],
            'Sûreté nationale' => ['surete nationale', 'الامن الوطني'],
            'Carte de séjour' => ['carte de sejour', 'titre de sejour', 'carte d immatriculation', 'بطاقة الاقامة'],
        ],
    ],
    'commercial_registration' => [
        'title' => 'Preuve de création de l’entreprise', 'required' => true,
        'help' => 'Le papier qui prouve que votre activité est enregistrée au Maroc. Un seul suffit, selon votre statut.',
        'examples' => ['Registre de commerce (modèle 7 ou modèle J)', 'Carte ou attestation d’auto-entrepreneur', 'Statuts ou récépissé (association, coopérative)'],
        'keywords' => [
            'Registre de commerce' => ['registre de commerce', 'registre du commerce', 'السجل التجاري'],
            'Tribunal' => ['tribunal de commerce', 'tribunal de premiere instance', 'المحكمة التجارية', 'المحكمة الابتدائية'],
            'Modèle J ou modèle 7' => ['modele j', 'modele 7', 'نموذج'],
            'Immatriculation' => ['numero d immatriculation', 'immatriculation', 'registre analytique', 'registre chronologique'],
            'Auto-entrepreneur' => ['auto entrepreneur', 'registre national de l auto entrepreneur', 'المقاول الذاتي'],
            'OMPIC' => ['ompic', 'office marocain de la propriete industrielle'],
            'Statuts' => ['statuts', 'الاساسي'],
            'Récépissé de déclaration' => ['recepisse', 'وصل'],
            'Association ou coopérative' => ['association', 'cooperative', 'الجمعية', 'التعاونية'],
        ],
    ],
    'tax_certificate' => [
        'title' => 'Document fiscal', 'required' => true,
        'help' => 'Le papier qui montre votre inscription aux impôts : taxe professionnelle, identifiant fiscal ou ICE.',
        'examples' => ['Attestation d’inscription à la taxe professionnelle (patente)', 'Attestation ICE', 'Bulletin de notification de l’identifiant fiscal'],
        'keywords' => [
            'Taxe professionnelle' => ['taxe professionnelle', 'patente', 'الرسم المهني', 'الضريبة المهنية'],
            'Direction générale des impôts' => ['direction generale des impots', 'direction des impots', 'المديرية العامة للضرائب', 'مديرية الضرائب'],
            'Identifiant fiscal' => ['identifiant fiscal', 'التعريف الضريبي'],
            'Identifiant commun de l’entreprise' => ['identifiant commun de l entreprise', 'التعريف الموحد للمقاولة'],
            'Attestation d’inscription' => ['attestation d inscription', 'شهادة التسجيل'],
        ],
    ],
    'professional_certificate' => [
        'title' => 'Autorisation du métier', 'required' => false,
        'help' => 'Conseillé si votre métier en demande une : elle aide l’équipe SYNKRA à décider plus vite.',
        'examples' => ['Agrément ou licence de transport', 'Autorisation sanitaire (ONSSA, commune)', 'Carte de guide, diplôme ou attestation professionnelle'],
        'keywords' => [
            'Autorisation' => ['autorisation', 'رخصة', 'ترخيص'],
            'Agrément ou licence' => ['agrement', 'licence', 'اعتماد'],
            'ONSSA' => ['onssa', 'office national de securite sanitaire', 'المكتب الوطني للسلامة الصحية'],
            'Diplôme ou attestation' => ['diplome', 'attestation', 'certificat', 'دبلوم', 'شهادة'],
            'Carte professionnelle' => ['carte professionnelle', 'guide touristique', 'guide de tourisme', 'البطاقة المهنية'],
            'Assurance professionnelle' => ['assurance responsabilite civile', 'responsabilite civile professionnelle'],
        ],
    ],
];

/** Mots de papiers d'autres pays : le document est refusé avec une explication claire. */
const DOCUMENT_CHECK_FOREIGN = [
    'République française' => ['republique francaise'], 'République algérienne' => ['republique algerienne', 'الجمهورية الجزائرية'],
    'République tunisienne' => ['republique tunisienne', 'الجمهورية التونسية'], 'Royaume d’Espagne' => ['reino de espana'],
    'Kbis (France)' => ['extrait kbis'], 'Belgique' => ['royaume de belgique'],
];

/** Autorisation souvent demandée selon le métier (à titre d'information pour le professionnel). */
const DOCUMENT_CHECK_TRADE_HINTS = [
    'car_rental' => 'Location de voitures : ajoutez votre autorisation d’exercer la location sans chauffeur.',
    'driver_service' => 'Chauffeur privé : ajoutez votre agrément ou votre licence de transport.',
    'desert_tours' => 'Excursions : ajoutez votre carte de guide ou votre licence d’agence de voyages.',
    'moroccan_kitchen' => 'Cuisine : ajoutez votre autorisation sanitaire (ONSSA ou commune).',
    'wedding_caterer' => 'Traiteur : ajoutez votre autorisation sanitaire (ONSSA ou commune).',
    'pastry_orders' => 'Pâtisserie : ajoutez votre autorisation sanitaire (ONSSA ou commune).',
    'private_chef' => 'Chef à domicile : ajoutez votre diplôme ou une attestation d’expérience.',
    'hammam_spa' => 'Hammam et spa : ajoutez votre autorisation communale d’ouverture.',
    'cooking_class' => 'Cours de cuisine : ajoutez votre diplôme ou une attestation d’expérience.',
];

/** Minuscules, sans accents ni ponctuation, lettres arabes unifiées, chiffres arabes convertis. */
function document_check_normalize(string $text): string
{
    if (!mb_check_encoding($text, 'UTF-8')) $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
    $text = mb_strtolower(mb_substr($text, 0, DOCUMENT_CHECK_MAX_TEXT), 'UTF-8');
    $text = strtr($text, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i',
        'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'œ' => 'oe', 'ñ' => 'n',
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ـ' => '',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
    $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{200E}\x{200F}\x{202A}-\x{202E}]/u', '', $text) ?? '';
    return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '');
}

/**
 * L'expression est-elle dans le texte ? Une petite erreur de lecture est tolérée
 * (environ une lettre sur sept) pour les expressions de huit lettres et plus.
 * @param list<string> $words mots du texte normalisé
 */
function document_check_contains(array $words, string $phrase): bool
{
    $parts = explode(' ', document_check_normalize($phrase));
    $target = implode('', $parts);
    $length = strlen($target);
    $arabic = preg_match('/\p{Arabic}/u', $target) === 1;
    if ($arabic && mb_strlen($target) >= 6) return str_contains(implode('', $words), $target);
    $tolerance = !$arabic && $length >= 8 ? intdiv($length, 7) : 0;
    $size = count($parts);
    $total = count($words);
    for ($i = 0; $i < $total; $i++) {
        // Un mot peut être coupé ou collé par la lecture : on essaie une fenêtre un peu plus courte ou plus longue.
        for ($n = max(1, $size - 1); $n <= $size + ($tolerance > 0 ? 1 : 0); $n++) {
            if ($i + $n > $total) break;
            $window = implode('', array_slice($words, $i, $n));
            if ($window === $target) return true;
            if ($tolerance > 0 && abs(strlen($window) - $length) <= $tolerance && levenshtein($window, $target) <= $tolerance) return true;
        }
    }
    return false;
}

/** @param array<string,list<string>> $groups @return list<string> libellés trouvés */
function document_check_find(array $words, array $groups): array
{
    $found = [];
    foreach ($groups as $label => $phrases) {
        foreach ($phrases as $phrase) {
            if (document_check_contains($words, $phrase)) {
                $found[] = $label;
                break;
            }
        }
    }
    return $found;
}

/** Numéros de 15 chiffres (ICE), même écrits avec des espaces. @return list<string> */
function document_check_ice_numbers(string $normalized): array
{
    preg_match_all('/(?<![0-9])(?:[0-9] ?){14}[0-9](?![0-9])/', $normalized, $m);
    return array_values(array_unique(array_map(static fn(string $n): string => str_replace(' ', '', $n), $m[0])));
}

/** Le numéro saisi est-il écrit en entier dans le texte (espaces ignorés) ? @param list<string> $words */
function document_check_has_number(array $words, string $number): bool
{
    // Seuls les chiffres comptent : « RC 45872 » et « 45872 » désignent le même numéro.
    $digits = preg_replace('/\D/', '', $number) ?? '';
    if (strlen($digits) < 3) return false;
    $total = count($words);
    for ($i = 0; $i < $total; $i++) {
        $joined = '';
        for ($n = $i; $n < min($total, $i + 5); $n++) {
            $part = preg_replace('/\D/', '', $words[$n]) ?? '';
            if ($part === '') break;
            $joined .= $part;
            if ($joined === $digits) return true;
            if (strlen($joined) > strlen($digits)) break;
        }
    }
    return false;
}

/**
 * Analyse un document. $declared : informations saisies (ice_identifier, registration_number, legal_name).
 * @return array{accepted:bool, reason:string, keywords:list<string>, notes:list<string>}
 */
function document_check_analyze(string $type, string $text, array $declared = [], ?DateTimeImmutable $today = null): array
{
    $spec = DOCUMENT_CHECK_TYPES[$type] ?? null;
    if ($spec === null) throw new InvalidArgumentException('Unknown document type.');
    $refuse = static fn(string $reason, array $keywords = []): array => ['accepted' => false, 'reason' => $reason, 'keywords' => $keywords, 'notes' => []];

    $normalized = document_check_normalize($text);
    if (mb_strlen(str_replace(' ', '', $normalized)) < 25) {
        return $refuse(t('Nous n’arrivons pas à lire ce document. Reprenez la photo bien à plat, en pleine lumière et sans reflet, ou envoyez le PDF d’origine.'));
    }
    $words = explode(' ', $normalized);
    $own = document_check_find($words, $spec['keywords']);
    $common = document_check_find($words, DOCUMENT_CHECK_COMMON);
    $found = array_values(array_unique(array_merge($own, $common)));

    $foreign = document_check_find($words, DOCUMENT_CHECK_FOREIGN);
    if ($foreign !== [] && !in_array('Royaume du Maroc', $common, true)) {
        return $refuse(sprintf(t('Ce document semble venir d’un autre pays (« %s »). SYNKRA accepte seulement les documents marocains.'), $foreign[0]), $found);
    }
    if ($own === [] || count($found) < DOCUMENT_CHECK_MIN_KEYWORDS) {
        // Le document ressemble-t-il à un autre papier de la liste ?
        foreach (DOCUMENT_CHECK_TYPES as $otherType => $other) {
            if ($otherType === $type || $otherType === 'professional_certificate') continue;
            if (count(document_check_find($words, $other['keywords'])) >= 2) {
                return $refuse(sprintf(t('Ce document ressemble plutôt à : « %s ». Envoyez-le dans la bonne case.'), t($other['title'])), $found);
            }
        }
        return $refuse(sprintf(t('Aucun mot-clé officiel trouvé pour « %s ». Documents acceptés : %s.'), t($spec['title']), implode(' ; ', array_map('t', $spec['examples']))), $found);
    }

    $notes = [];
    if ($type === 'identity_card' && preg_match('/(?:valable|jusqu)[a-z ]{0,14}([0-3][0-9]) ?([01][0-9]) ?(20[0-9]{2})/', $normalized, $m) === 1
        && checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
        $expires = new DateTimeImmutable("{$m[3]}-{$m[2]}-{$m[1]} 23:59:59");
        if ($expires < ($today ?? new DateTimeImmutable('now'))) return $refuse(sprintf(t('Cette carte n’est plus valable depuis le %s. Envoyez une carte en cours de validité.'), "{$m[1]}/{$m[2]}/{$m[3]}"), $found);
        $notes[] = "Carte valable jusqu’au {$m[1]}/{$m[2]}/{$m[3]}.";
    }
    if (in_array($type, ['commercial_registration', 'tax_certificate'], true)) {
        $ice = preg_replace('/\D/', '', (string)($declared['ice_identifier'] ?? '')) ?? '';
        $numbers = document_check_ice_numbers($normalized);
        $registration = str_replace(' ', '', document_check_normalize((string)($declared['registration_number'] ?? '')));
        $gap = strlen($ice) === 15 && $numbers !== [] ? min(array_map(static fn(string $n): int => levenshtein($n, $ice), $numbers)) : null;
        // Un ou deux chiffres mal lus restent possibles sur une photo : on le signale sans refuser.
        if ($gap !== null && $gap > 2) return $refuse(sprintf(t('L’ICE lu sur le document (%s) n’est pas celui que vous avez saisi (%s). Corrigez le numéro ou envoyez le bon document.'), $numbers[0], $ice), $found);
        $hasRegistration = document_check_has_number($words, $registration);
        // Le document doit porter au moins un des numéros saisis : un papier d'une autre entreprise est refusé.
        if ($gap === null && !$hasRegistration) {
            return $refuse(sprintf(t('Aucun de vos numéros n’est écrit sur ce document (ICE %s, enregistrement %s). Vérifiez vos numéros ou envoyez un papier qui les porte.'), $ice, (string)($declared['registration_number'] ?? '')), $found);
        }
        if ($gap !== null) $notes[] = $gap === 0 ? 'L’ICE du document est identique à l’ICE saisi.' : 'L’ICE lu diffère de ' . $gap . ' chiffre(s) de l’ICE saisi : à vérifier.';
        if ($type === 'commercial_registration') {
            $notes[] = $hasRegistration ? 'Le numéro d’enregistrement saisi est bien sur le document.' : 'Le numéro d’enregistrement saisi n’a pas été retrouvé sur le document : à vérifier.';
        }
    }
    $legalName = (string)($declared['legal_name'] ?? '');
    if ($type !== 'identity_card' && mb_strlen(document_check_normalize($legalName)) >= 4) {
        $notes[] = document_check_contains($words, $legalName)
            ? 'Le nom légal saisi est bien sur le document.' : 'Le nom légal saisi n’a pas été retrouvé sur le document : à vérifier.';
    }
    return ['accepted' => true, 'reason' => 'Document reconnu : ' . implode(', ', $own) . '.', 'keywords' => $found, 'notes' => $notes];
}

/** Types obligatoires pour envoyer un dossier. @return list<string> */
function document_check_required_types(): array
{
    return array_keys(array_filter(DOCUMENT_CHECK_TYPES, static fn(array $spec): bool => $spec['required']));
}

/**
 * Prépare la base si elle vient d'une version plus ancienne (deux types de documents et une table en plus).
 * Sans le droit ALTER/CREATE, importez database/documents_legaux.sql avec un compte autorisé.
 */
function document_check_ensure_schema(PDO $db): void
{
    static $ready = false;
    if ($ready) return;
    $type = $db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='business_documents' AND COLUMN_NAME='document_type'")->fetchColumn();
    $table = $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='business_document_checks'")->fetchColumn();
    if (!str_contains((string)$type, 'tax_certificate') || (int)$table === 0) {
        $sql = (string)file_get_contents(dirname(__DIR__) . '/database/documents_legaux.sql');
        foreach (preg_split('/;\s*$/m', preg_replace('/^--.*$/m', '', $sql) ?? '') ?: [] as $statement) {
            if (trim($statement) !== '') $db->exec($statement);
        }
    }
    $ready = true;
}
