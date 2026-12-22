<?php
declare(strict_types=1);

/**
 * Informations d'une entreprise marocaine : régions, villes et champs obligatoires.
 * Le pays est toujours le Maroc : le professionnel choisit sa région puis sa ville, il ne les écrit pas.
 */

require_once __DIR__ . '/i18n.php';

/** Les douze régions du Maroc et leurs villes. */
const MOROCCO_REGIONS = [
    'Tanger-Tétouan-Al Hoceima' => ['Tanger', 'Tétouan', 'Al Hoceima', 'Chefchaouen', 'Larache', 'Ksar El Kébir', 'Asilah', 'Fnideq', 'M’diq', 'Martil', 'Ouezzane', 'Imzouren', 'Bni Bouayach', 'Targuist', 'Oued Laou', 'Gueznaia'],
    'L’Oriental' => ['Oujda', 'Nador', 'Berkane', 'Taourirt', 'Jerada', 'Guercif', 'Driouch', 'Figuig', 'Bouarfa', 'Saïdia', 'Ahfir', 'Zaïo', 'Al Aroui', 'Selouane', 'Midar', 'El Aïoun Sidi Mellouk', 'Ras El Ma'],
    'Fès-Meknès' => ['Fès', 'Meknès', 'Taza', 'Sefrou', 'Ifrane', 'Azrou', 'El Hajeb', 'Moulay Yacoub', 'Taounate', 'Boulemane', 'Missour', 'Moulay Idriss Zerhoun', 'Imouzzer Kandar', 'Outat El Haj', 'Tahla', 'Bhalil'],
    'Rabat-Salé-Kénitra' => ['Rabat', 'Salé', 'Témara', 'Kénitra', 'Skhirat', 'Khémisset', 'Tiflet', 'Sidi Kacem', 'Sidi Slimane', 'Souk El Arbaa', 'Mehdia', 'Sidi Yahya El Gharb', 'Mechra Bel Ksiri', 'Moulay Bousselham', 'Rommani', 'Bouknadel'],
    'Béni Mellal-Khénifra' => ['Béni Mellal', 'Khouribga', 'Khénifra', 'Fquih Ben Salah', 'Azilal', 'Kasba Tadla', 'Oued Zem', 'Souk Sebt Oulad Nemma', 'Demnate', 'Boujniba', 'Bejaâd', 'M’rirt', 'El Ksiba', 'Afourer', 'Zaouiat Cheikh'],
    'Casablanca-Settat' => ['Casablanca', 'Mohammédia', 'El Jadida', 'Settat', 'Berrechid', 'Benslimane', 'Bouskoura', 'Médiouna', 'Nouaceur', 'Dar Bouazza', 'Azemmour', 'Sidi Bennour', 'Bouznika', 'Tit Mellil', 'Aïn Harrouda', 'Had Soualem', 'Ben Ahmed', 'El Borouj', 'Zemamra', 'Oualidia', 'Deroua'],
    'Marrakech-Safi' => ['Marrakech', 'Safi', 'Essaouira', 'El Kelâa des Sraghna', 'Youssoufia', 'Benguerir', 'Chichaoua', 'Tahannaout', 'Amizmiz', 'Aït Ourir', 'Imintanoute', 'Tamansourt', 'Ourika', 'Chemaïa', 'Sidi Bou Othmane'],
    'Drâa-Tafilalet' => ['Errachidia', 'Ouarzazate', 'Zagora', 'Tinghir', 'Midelt', 'Merzouga', 'Erfoud', 'Rissani', 'Kelâat M’Gouna', 'Boumalne Dadès', 'Skoura', 'Rich', 'Goulmima', 'Tinejdad', 'Agdz', 'M’hamid El Ghizlane', 'Taznakht'],
    'Souss-Massa' => ['Agadir', 'Inezgane', 'Aït Melloul', 'Dcheira El Jihadia', 'Taroudant', 'Tiznit', 'Biougra', 'Oulad Teïma', 'Tata', 'Taghazout', 'Tafraout', 'Taliouine', 'Aoulouz', 'Belfaa', 'Mirleft'],
    'Guelmim-Oued Noun' => ['Guelmim', 'Tan-Tan', 'Sidi Ifni', 'Assa', 'Zag', 'Bouizakarne', 'El Ouatia'],
    'Laâyoune-Sakia El Hamra' => ['Laâyoune', 'Boujdour', 'Tarfaya', 'Es-Semara', 'El Marsa'],
    'Dakhla-Oued Ed-Dahab' => ['Dakhla', 'Aousserd', 'Bir Gandouz', 'El Argoub'],
];

const BUSINESS_DRAFT_NAME = 'New business draft';

/** Région d'une ville de la liste, ou null si la ville n'existe pas dans la liste. */
function morocco_region_of(string $city): ?string
{
    foreach (MOROCCO_REGIONS as $region => $cities) if (in_array($city, $cities, true)) return $region;
    return null;
}

/** Options du menu des villes, groupées par région. Une ville déjà enregistrée hors liste reste visible si $keepUnknown. */
function morocco_city_options(string $selected = '', bool $keepUnknown = false): string
{
    $h = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    $html = '<option value="">' . $h(t('Choisissez une ville')) . '</option>';
    if ($keepUnknown && $selected !== '' && morocco_region_of($selected) === null) $html .= '<option selected>' . $h($selected) . '</option>';
    foreach (MOROCCO_REGIONS as $region => $cities) {
        $html .= '<optgroup label="' . $h(t($region)) . '" data-region="' . $h($region) . '">';
        foreach ($cities as $city) $html .= '<option value="' . $h($city) . '"' . ($city === $selected ? ' selected' : '') . '>' . $h($city) . '</option>';
        $html .= '</optgroup>';
    }
    return $html;
}

/** Numéro marocain : 06…, 05…, +212 6…, 00212 6…, avec ou sans espaces. */
function morocco_phone_is_valid(string $phone): bool
{
    return preg_match('/\A(?:(?:\+|00)212(?:\(?0\)?)?|0)[5-8]\d{8}\z/D', preg_replace('/[\s.\-]+/', '', $phone) ?? '') === 1;
}

/**
 * Contrôle les informations saisies : tous les champs sont obligatoires.
 * @return array<string,string> champ => message (vide si tout est bon)
 */
/** Un vrai nom : plus de 2 caractères, avec des lettres, et pas la même lettre répétée. Renvoie le message d'erreur ou null. */
function business_name_error(string $name): ?string
{
    $letters = preg_replace('/[^\p{L}]/u', '', $name) ?? '';
    if (mb_strlen(trim($name)) > 2 && mb_strlen($letters) >= 2 && preg_match('/\A(.)\1*\z/iu', $letters) !== 1) return null;
    return t('Écrivez un vrai nom : 3 caractères au minimum, avec des lettres différentes.');
}

function business_details_errors(array $v): array
{
    $fields = ['display_name' => [2, 150], 'legal_name' => [2, 190], 'description' => [20, 5000], 'address_line_1' => [5, 190], 'contact_email' => [5, 190], 'contact_phone' => [9, 30]];
    $errors = [];
    foreach ($fields as $key => [$min, $max]) {
        $value = trim((string)($v[$key] ?? ''));
        $length = mb_strlen($value);
        if ($value === '' || $value === BUSINESS_DRAFT_NAME) $errors[$key] = t('Ce champ est obligatoire.');
        elseif ($length < $min) $errors[$key] = sprintf(t('Écrivez au moins %d caractères.'), $min);
        elseif ($length > $max) $errors[$key] = sprintf(t('Écrivez %d caractères au maximum.'), $max);
    }
    foreach (['display_name', 'legal_name'] as $key) {
        if (($errors[$key] ?? '') === t('Ce champ est obligatoire.')) continue;
        if (($problem = business_name_error((string)($v[$key] ?? ''))) !== null) $errors[$key] = $problem;
    }
    if (!isset($errors['contact_email']) && !filter_var($v['contact_email'], FILTER_VALIDATE_EMAIL)) $errors['contact_email'] = t('Cette adresse e-mail n’est pas valide.');
    if (!isset($errors['contact_phone']) && !morocco_phone_is_valid((string)$v['contact_phone'])) $errors['contact_phone'] = t('Écrivez un numéro marocain, par exemple 06 12 34 56 78.');
    $city = (string)($v['city'] ?? '');
    if (morocco_region_of($city) === null) $errors['city'] = t('Choisissez votre ville dans la liste.');
    return $errors;
}

/** Les informations de l'entreprise sont-elles complètes ? Sinon les pages suivantes restent fermées. */
function business_details_complete(array $business): bool
{
    return business_details_errors($business) === [];
}
