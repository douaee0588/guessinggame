<?php
declare(strict_types=1);

/** Prestations : la plus réservée, modification et photo. */

/**
 * Les plus demandés d'une entreprise : environ 5 % de son catalogue (au moins 1),
 * et chacun au moins 2 fois. $countedSql renvoie l'id de l'article, filtré par
 * « business_id = ? » et groupé par article. Renvoie [id => true].
 */
function module_popular_ids(PDO $db, string $countedSql, int $businessId, int $itemCount): array
{
    if ($itemCount < 1) return [];
    $limit = max(1, (int)round($itemCount * 0.05));
    try {
        $query = $db->prepare($countedSql . ' HAVING COUNT(*) >= 2 ORDER BY COUNT(*) DESC, 1 LIMIT ' . $limit);
        $query->execute([$businessId]);
    } catch (PDOException) {
        return [];
    }
    return array_fill_keys(array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN)), true);
}

/** Marque « popular » les lignes les plus demandées. */
function module_popular_mark(PDO $db, array $rows, string $countedSql, int $businessId, string $idKey = 'id'): array
{
    $popular = module_popular_ids($db, $countedSql, $businessId, count($rows));
    foreach ($rows as &$row) $row['popular'] = isset($popular[(int)$row[$idKey]]);
    return $rows;
}

/** Petite étiquette dorée « Le plus réservé », ou rien. */
function module_popular_badge(array $row, string $label = 'Le plus réservé'): string
{
    return empty($row['popular']) ? '' : '<span class="module-popular-badge">' . module_icon('star') . module_h($label) . '</span>';
}

/* ---------------------------------------------------------------------
 * Fiches des prestations : modifier et ajouter une photo
 * ------------------------------------------------------------------- */

/** La fiche à modifier (?edit=…), si elle appartient à l'entreprise. $table est une constante du code. */
function module_edit_row(PDO $db, string $table, int $businessId, ?string $id): ?array
{
    if ($id === null || !ctype_digit($id)) return null;
    $query = $db->prepare("SELECT * FROM {$table} WHERE id = ? AND business_id = ?");
    $query->execute([(int)$id, $businessId]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Enregistre une fiche modifiée. $values : colonne => valeur ; les noms viennent du code, jamais du formulaire. */
function module_update_row(PDO $db, string $table, int $businessId, int $id, array $values): int
{
    if (module_edit_row($db, $table, $businessId, (string)$id) === null) throw new ModuleException('Cette fiche est introuvable.', 404);
    $set = implode(', ', array_map(static fn(string $column): string => "{$column} = ?", array_keys($values)));
    $db->prepare("UPDATE {$table} SET {$set} WHERE id = ? AND business_id = ?")->execute([...array_values($values), $id, $businessId]);
    return $id;
}

/** Champ « photo » d'une fiche, avec la photo actuelle. */
function module_photo_field(?string $current = null, string $id = 'photo'): string
{
    return '<div class="module-photo-field">' . ($current ? '<img src="' . module_h(module_url($current)) . '" alt="Photo actuelle">' : '')
        . '<div><label for="' . module_h($id) . '">' . ($current ? 'Changer la photo' : 'Votre photo') . ' <span class="module-optional">(JPG, PNG ou WebP)</span></label>'
        . '<input id="' . module_h($id) . '" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-photo-input></div></div>';
}

/** Enregistre la photo jointe à une fiche. La fiche reste enregistrée si la photo est refusée. */
function module_save_photo(PDO $db, array $business, string $kind, int $offerId): void
{
    if (!business_media_has_upload(uploaded_file_array('photo'))) return;
    try {
        business_media_save($db, (int)$business['id'], (string)$business['public_id'], $kind, $offerId, uploaded_file_array('photo'));
    } catch (BusinessMediaException $e) {
        module_flash('error', 'Fiche enregistrée, mais pas la photo. ' . $e->getMessage());
    }
}

/** Image d'une carte dans l'espace pro, ou l'icône du métier. */
function module_offer_art(?string $photo, string $icon, string $label): string
{
    return '<div class="module-favorite-art' . ($photo ? ' has-photo' : '') . '" aria-hidden="true">'
        . ($photo ? '<img src="' . module_h(module_url($photo)) . '" alt="" loading="lazy">' : module_icon($icon))
        . '<span class="module-art-label">' . module_h($label) . '</span></div>';
}

function module_edit_link(array $business, int $id, string $anchor = 'ajouter', string $param = 'edit'): string
{
    return '<a class="module-button module-button-small" href="?' . module_h(http_build_query(['business' => $business['public_id'], $param => $id])) . '#' . module_h($anchor) . '">'
        . module_icon('sliders') . 'Modifier</a>';
}
