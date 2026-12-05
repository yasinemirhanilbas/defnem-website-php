<?php

function products_path(): string {
    return DATA_DIR . '/products.json';
}

function &db_cache_ref(): array {
    static $db = null;
    if ($db === null) {
        $db = json_decode(file_get_contents(products_path()), true);
    }
    return $db;
}

function get_db(): array {
    return db_cache_ref();
}

function db_persist(array $db): void {
    backup_before_write(products_path(), 'products');
    $json = json_encode($db, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    file_put_contents(products_path(), $json . "\n");
    $ref = &db_cache_ref();
    $ref = $db;
}

function product_is_active(array $p): bool {
    return !array_key_exists('active', $p) || $p['active'] !== false;
}

function slugify(string $str): string {
    $turkish = [
        'ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'İ' => 'i',
        'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u',
    ];
    $str = strtr($str, $turkish);
    $str = mb_strtolower($str, 'UTF-8');
    $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $str);
    if ($transliterated !== false) $str = $transliterated;
    $str = preg_replace('/[^a-z0-9]+/', '-', $str);
    return trim($str, '-');
}

function generate_product_slug(array $db, string $code, string $name): string {
    $base = $code . '-' . slugify($name);
    $candidate = $base;
    $n = 2;
    $slugs = array_column($db['products'], 'slug');
    while (in_array($candidate, $slugs, true)) {
        $candidate = $base . '-' . $n;
        $n++;
    }
    return $candidate;
}

function get_by_slug(array $db, string $slug): ?array {
    foreach ($db['products'] as $p) {
        if ($p['slug'] === $slug) return $p;
    }
    return null;
}

function get_product_index(array $db, string $slug): ?int {
    foreach ($db['products'] as $i => $p) {
        if ($p['slug'] === $slug) return $i;
    }
    return null;
}

function get_related(array $db, array $product, int $limit = 4): array {
    $out = [];
    foreach ($db['products'] as $p) {
        if ($p['cat'] === $product['cat'] && $p['slug'] !== $product['slug'] && product_is_active($p)) {
            $out[] = $p;
            if (count($out) >= $limit) break;
        }
    }
    return $out;
}

function get_category_label(array $db, string $key): string {
    foreach ($db['categories'] as $c) {
        if ($c['key'] === $key) return $c['label'];
    }
    return $key;
}

function build_products_js_bundle(array $db): string {
    $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    // Ad/kumaş/kategori/renk etiketleri geçerli dile çevrilmiş olarak istemciye gönderilir.
    $visible = array_map(function ($p) {
        $p['name'] = tv($p['name']);
        $p['fabric'] = tv($p['fabric']);
        return $p;
    }, array_values(array_filter($db['products'], 'product_is_active')));
    $colors = [];
    foreach ($db['colors'] as $key => $c) {
        $c['label'] = tv($c['label']);
        $colors[$key] = $c;
    }
    $categories = array_map(function ($c) {
        $c['short'] = category_short_label($c['label']);
        $c['label'] = tv($c['label']);
        return $c;
    }, $db['categories']);
    $i18n = [
        'lang' => current_lang(),
        'dir' => lang_meta()[current_lang()]['dir'],
        'locale' => lang_meta()[current_lang()]['locale'],
        'prefix' => lang_prefix(),
        'codeLabel' => t('card.code'),
        'viewDetail' => t('card.viewDetail'),
        'soon' => t('card.soon'),
        'prevImage' => t('gallery.prev'),
        'nextImage' => t('gallery.next'),
    ];

    return "// data/products.json'dan otomatik üretildi — elle düzenlemeyin
"
        . 'const I18N = ' . json_encode($i18n, $flags) . ";
"
        . 'const COLORS = ' . json_encode((object) $colors, $flags) . ";
"
        . 'const CATEGORIES = ' . json_encode($categories, $flags) . ";
"
        . 'const PRODUCTS = ' . json_encode($visible, $flags) . ";
";
}

function add_product(array $fields): array {
    $db = get_db();
    if (!in_array($fields['cat'], array_column($db['categories'], 'key'), true)) {
        throw new Exception("Bilinmeyen kategori: {$fields['cat']}");
    }
    foreach ($fields['colors'] as $c) {
        if (!isset($db['colors'][$c])) throw new Exception("Bilinmeyen renk: {$c}");
    }
    $slug = generate_product_slug($db, $fields['code'], $fields['name']);
    $product = [
        'img' => $fields['img'],
        'code' => $fields['code'],
        'cat' => $fields['cat'],
        'name' => $fields['name'],
        'fabric' => $fields['fabric'],
        'sizes' => $fields['sizes'],
        'colors' => array_values($fields['colors']),
        'description' => $fields['description'] ?? '',
        'featured' => (bool) ($fields['featured'] ?? false),
        'comingSoon' => (bool) ($fields['comingSoon'] ?? false),
        'active' => true,
        'slug' => $slug,
    ];
    $db['products'][] = $product;
    db_persist($db);
    return $product;
}

function update_product(string $slug, array $fields): ?array {
    $db = get_db();
    $idx = get_product_index($db, $slug);
    if ($idx === null) return null;
    $product = $db['products'][$idx];

    if (!empty($fields['cat']) && !in_array($fields['cat'], array_column($db['categories'], 'key'), true)) {
        throw new Exception("Bilinmeyen kategori: {$fields['cat']}");
    }
    if (!empty($fields['colors'])) {
        foreach ($fields['colors'] as $c) {
            if (!isset($db['colors'][$c])) throw new Exception("Bilinmeyen renk: {$c}");
        }
    }

    $product['img'] = $fields['img'] ?? $product['img'];
    $product['code'] = $fields['code'] ?? $product['code'];
    $product['cat'] = $fields['cat'] ?? $product['cat'];
    $product['name'] = $fields['name'] ?? $product['name'];
    $product['fabric'] = $fields['fabric'] ?? $product['fabric'];
    $product['sizes'] = $fields['sizes'] ?? $product['sizes'];
    $product['colors'] = isset($fields['colors']) ? array_values($fields['colors']) : $product['colors'];
    $product['description'] = $fields['description'] ?? ($product['description'] ?? '');
    $product['featured'] = array_key_exists('featured', $fields) ? (bool) $fields['featured'] : ($product['featured'] ?? false);
    $product['comingSoon'] = array_key_exists('comingSoon', $fields) ? (bool) $fields['comingSoon'] : ($product['comingSoon'] ?? false);

    $db['products'][$idx] = $product;
    db_persist($db);
    return $product;
}

function toggle_featured(string $slug): ?array {
    $db = get_db();
    $idx = get_product_index($db, $slug);
    if ($idx === null) return null;
    $db['products'][$idx]['featured'] = empty($db['products'][$idx]['featured']);
    db_persist($db);
    return $db['products'][$idx];
}

function toggle_coming_soon(string $slug): ?array {
    $db = get_db();
    $idx = get_product_index($db, $slug);
    if ($idx === null) return null;
    $db['products'][$idx]['comingSoon'] = empty($db['products'][$idx]['comingSoon']);
    db_persist($db);
    return $db['products'][$idx];
}

function toggle_active(string $slug): ?array {
    $db = get_db();
    $idx = get_product_index($db, $slug);
    if ($idx === null) return null;
    $db['products'][$idx]['active'] = !product_is_active($db['products'][$idx]);
    db_persist($db);
    return $db['products'][$idx];
}

function delete_product(string $slug): bool {
    $db = get_db();
    $idx = get_product_index($db, $slug);
    if ($idx === null) return false;
    array_splice($db['products'], $idx, 1);
    db_persist($db);
    return true;
}

function add_gallery_image(string $slug, string $img, ?string $color): ?array {
    $db = get_db();
    $idx = get_product_index($db, $slug);
    if ($idx === null) return null;
    $product = $db['products'][$idx];
    if ($color && !in_array($color, $product['colors'], true)) {
        throw new Exception("Bu ürünün renkleri arasında \"{$color}\" yok.");
    }
    if (!isset($product['gallery'])) $product['gallery'] = [];
    $product['gallery'][] = ['img' => $img, 'color' => $color ?: null];
    $db['products'][$idx] = $product;
    db_persist($db);
    return $product;
}

function delete_gallery_image(string $slug, int $index): bool {
    $db = get_db();
    $idx = get_product_index($db, $slug);
    if ($idx === null) return false;
    $product = $db['products'][$idx];
    if (empty($product['gallery']) || !isset($product['gallery'][$index])) return false;
    $removed = $product['gallery'][$index];
    array_splice($product['gallery'], $index, 1);
    $db['products'][$idx] = $product;
    db_persist($db);
    $filePath = IMG_DIR . '/' . $removed['img'];
    if (is_file($filePath)) unlink($filePath);
    return true;
}

function add_category(string $key, string $label, ?string $img): array {
    $db = get_db();
    foreach ($db['categories'] as $c) {
        if ($c['key'] === $key) throw new Exception("\"{$key}\" anahtarlı kategori zaten var.");
    }
    $category = ['key' => $key, 'label' => $label, 'img' => $img ?: null];
    $db['categories'][] = $category;
    db_persist($db);
    return $category;
}

function update_category(string $key, string $label, ?string $img): ?array {
    $db = get_db();
    foreach ($db['categories'] as $i => $c) {
        if ($c['key'] === $key) {
            $db['categories'][$i]['label'] = $label;
            $db['categories'][$i]['img'] = $img ?? ($c['img'] ?? null);
            db_persist($db);
            return $db['categories'][$i];
        }
    }
    return null;
}

function delete_category(string $key): bool {
    $db = get_db();
    foreach ($db['products'] as $p) {
        if ($p['cat'] === $key) throw new Exception('Bu kategori en az bir üründe kullanılıyor, silinemez.');
    }
    foreach ($db['categories'] as $i => $c) {
        if ($c['key'] === $key) {
            array_splice($db['categories'], $i, 1);
            db_persist($db);
            return true;
        }
    }
    return false;
}

function add_color(string $key, string $label, string $hex): array {
    $db = get_db();
    if (isset($db['colors'][$key])) throw new Exception("\"{$key}\" anahtarlı renk zaten var.");
    $db['colors'][$key] = ['label' => $label, 'hex' => $hex];
    db_persist($db);
    return $db['colors'][$key];
}

function update_color(string $key, string $label, string $hex): ?array {
    $db = get_db();
    if (!isset($db['colors'][$key])) return null;
    $db['colors'][$key] = ['label' => $label, 'hex' => $hex];
    db_persist($db);
    return $db['colors'][$key];
}

function delete_color(string $key): bool {
    $db = get_db();
    foreach ($db['products'] as $p) {
        if (in_array($key, $p['colors'], true)) {
            throw new Exception('Bu renk en az bir üründe kullanılıyor, silinemez.');
        }
    }
    if (!isset($db['colors'][$key])) return false;
    unset($db['colors'][$key]);
    db_persist($db);
    return true;
}
