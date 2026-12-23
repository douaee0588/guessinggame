<?php
declare(strict_types=1);

/** Chef à domicile : plats, compositions et photos des menus. */

/* ---------------------------------------------------------------------
 * Plats du chef (photo et composition)
 * ------------------------------------------------------------------- */

/** Photos de plats proposées au chef : fichiers de assets/chef/dishes. @return list<string> */
function chef_dish_photo_options(): array
{
    $files = glob(public_path() . '/assets/chef/dishes/*.webp') ?: [];
    sort($files);
    return array_map(static fn(string $f): string => 'assets/chef/dishes/' . basename($f), $files);
}

/** @return list<array{id:int,name:string,composition:?string,photo_path:?string,is_active:int}> */
function chef_dishes(PDO $db, int $businessId, bool $onlyActive = true): array
{
    try {
        $q = $db->prepare('SELECT id, name, composition, photo_path, is_active FROM chef_dishes WHERE business_id = ?'
            . ($onlyActive ? ' AND is_active = 1' : '') . ' ORDER BY sort_order, id');
        $q->execute([$businessId]);
        return array_map(static fn(array $dish): array => ['photo_path' => business_media_offer('chef_dish', $dish['id']) ?? $dish['photo_path']] + $dish, $q->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException) {
        return [];
    }
}

function chef_add_dish(PDO $db, int $businessId, array $input, ?int $editId = null): int
{
    $errors = [];
    $name = module_text($input, 'dish_name', 'Nom du plat', 120, true, $errors);
    $composition = module_text($input, 'composition', 'Composition', 500, false, $errors);
    $photo = module_input($input, 'photo_path') ?? '';
    if ($photo !== '' && !in_array($photo, chef_dish_photo_options(), true)) $errors[] = 'Choisissez une photo de la liste.';
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $exists = $db->prepare('SELECT 1 FROM chef_dishes WHERE business_id = ? AND name = ? AND id <> ?');
    $exists->execute([$businessId, $name, $editId ?? 0]);
    if ($exists->fetchColumn()) throw new ModuleException("« {$name} » est déjà dans vos plats.");
    if ($editId !== null) return module_update_row($db, 'chef_dishes', $businessId, $editId, ['name' => $name, 'composition' => $composition ?: null, 'photo_path' => $photo ?: null]);
    $db->prepare('INSERT INTO chef_dishes (business_id, name, composition, photo_path, sort_order)
        SELECT ?, ?, ?, ?, COALESCE(MAX(sort_order), 0) + 1 FROM chef_dishes WHERE business_id = ?')
        ->execute([$businessId, $name, $composition ?: null, $photo ?: null, $businessId]);
    return (int)$db->lastInsertId();
}

function chef_toggle_dish(PDO $db, int $businessId, int $dishId): void
{
    $q = $db->prepare('UPDATE chef_dishes SET is_active = 1 - is_active WHERE id = ? AND business_id = ?');
    $q->execute([$dishId, $businessId]);
    if ($q->rowCount() === 0) throw new ModuleException('Plat introuvable.', 404);
}

/** Le plat du chef cité par une ligne de menu (« Bœuf Wellington » ou « Bœuf Wellington et purée »), ou null. */
function chef_course_dish(string $course, array $dishes): ?array
{
    $line = mb_strtolower(trim($course));
    foreach ($dishes as $dish) {
        $name = mb_strtolower((string)$dish['name']);
        if ($name !== '' && str_starts_with($line, $name)) return $dish;
    }
    return null;
}

/** Photo d'un menu d'après son nom et sa description. */
function chef_menu_photo(string $title, string $description = '', ?string $businessId = null): string
{
    $own = $businessId !== null ? (CHEF_BUSINESS_PHOTOS[$businessId] ?? null) : null;
    if ($own !== null) {
        foreach ($own['menus'] as [$photo, $pattern]) if (preg_match($pattern, $title) && is_file(public_path() . '/' . $photo)) return $photo;
    }
    foreach (CHEF_PHOTOS as [$photo, $pattern]) if (preg_match($pattern, $title . ' ' . $description)) return $photo;
    return $own['cover'] ?? CHEF_PHOTO_DEFAULT;
}

/**
 * Photo de chaque menu actif de tous les chefs (public_id du menu => chemin, ou null) :
 * une photo ne sert qu'une fois sur tout le site. Les photos propres à un chef passent d'abord,
 * les photos d'occasion vont au premier menu qui les demande, les autres menus restent sans photo.
 */
function chef_menu_photo_map(PDO $db): array
{
    static $map = null;
    if ($map !== null) return $map;
    $rows = $db->query('SELECT m.id, m.public_id, m.title, m.description, b.public_id AS business
        FROM chef_menus m JOIN businesses b ON b.id = m.business_id WHERE m.is_active = 1 ORDER BY m.business_id, m.price_per_guest, m.id')->fetchAll(PDO::FETCH_ASSOC);
    $used = array_values(array_filter(array_map(static fn(array $c): ?string => $c['cover'] ?? null, CHEF_BUSINESS_PHOTOS)));
    $wanted = [];
    $map = [];
    foreach ($rows as $row) {
        if (($sent = business_media_offer('menu', $row['id'])) !== null) { $map[$row['public_id']] = $sent; continue; }
        if (!business_media_uses_library((string)$row['business'])) { $map[$row['public_id']] = null; continue; }
        $photo = chef_menu_photo((string)$row['title'], (string)$row['description'], (string)$row['business']);
        $own = in_array($photo, array_column(CHEF_BUSINESS_PHOTOS[(string)$row['business']]['menus'] ?? [], 0), true);
        $wanted[$row['public_id']] = [$photo, $own];
        $map[$row['public_id']] = null;
    }
    foreach ([true, false] as $pass) {
        foreach ($wanted as $id => [$photo, $own]) {
            if ($own !== $pass || $map[$id] !== null || in_array($photo, $used, true)) continue;
            $map[$id] = $photo;
            $used[] = $photo;
        }
    }
    return $map;
}
