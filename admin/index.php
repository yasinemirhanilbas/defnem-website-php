<?php
require_once __DIR__ . '/../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$route = trim($_GET['_route'] ?? '', '/');
$segments = $route === '' ? [] : explode('/', $route);
$clientIp = client_ip();

// Login/logout dahil TÜM admin POST istekleri için tek noktadan CSRF doğrulaması.
if ($method === 'POST') {
    verify_csrf();
}

function admin_update_password_hash(string $newHash): void {
    $path = ENV_PATH;
    $content = file_get_contents($path);
    if (preg_match('/^ADMIN_PASSWORD_HASH=.*$/m', $content)) {
        // preg_replace_callback kullanılıyor: bcrypt hash'i "$2y$10$..." gibi $ işaretleri
        // içeriyor ve preg_replace'in DEĞİŞTİRME dizesinde $1/$2... geri referans olarak
        // yorumlanıyor — normal preg_replace kullanılsaydı hash sessizce bozulur ve admin
        // hesaptan tamamen kilitlenirdi.
        $updated = preg_replace_callback(
            '/^ADMIN_PASSWORD_HASH=.*$/m',
            fn() => 'ADMIN_PASSWORD_HASH=' . $newHash,
            $content
        );
    } else {
        $updated = rtrim($content) . "\nADMIN_PASSWORD_HASH={$newHash}\n";
    }
    file_put_contents($path, $updated);
    $GLOBALS['ENV']['ADMIN_PASSWORD_HASH'] = $newHash;
}

function admin_post_bool(string $key): bool {
    return isset($_POST[$key]) && $_POST[$key] !== '';
}

// ---------------------------------------------------------------------
// Kimlik doğrulama gerektirmeyen rotalar
// ---------------------------------------------------------------------

if ($segments === ['login'] && $method === 'GET') {
    echo render_login();
    exit;
}

if ($segments === ['login'] && $method === 'POST') {
    $blocked = login_throttle_check($clientIp);
    if ($blocked !== null) {
        http_response_code(429);
        echo render_login($blocked);
        exit;
    }
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $validUser = $username === env('ADMIN_USERNAME');
    $validPass = $validUser && password_verify($password, (string) env('ADMIN_PASSWORD_HASH'));
    log_attempt($clientIp, $username, $validPass);
    if (!$validPass) {
        http_response_code(401);
        echo render_login('Kullanıcı adı veya şifre hatalı.');
        exit;
    }
    login_throttle_reset($clientIp);
    // Oturum sabitleme (session fixation) saldırılarına karşı: giriş öncesi bilinen
    // bir session ID varsa, girişten sonra yeni bir ID'ye geçilir.
    session_regenerate_id(true);
    $_SESSION['isAdmin'] = true;
    header('Location: /admin');
    exit;
}

if ($segments === ['logout'] && $method === 'POST') {
    $_SESSION = [];
    session_destroy();
    header('Location: /admin/login');
    exit;
}

// ---------------------------------------------------------------------
// Bundan sonrası oturum ister
// ---------------------------------------------------------------------
require_auth();

if ($segments === [] && $method === 'GET') {
    echo render_dashboard(get_db());
    exit;
}

if ($segments === ['images', 'backup'] && $method === 'GET') {
    $date = date('Y-m-d');
    $tmpZip = tempnam(sys_get_temp_dir(), 'defnem-gorseller-');
    $zip = new ZipArchive();
    $zip->open($tmpZip, ZipArchive::OVERWRITE);
    foreach (glob(IMG_DIR . '/*') ?: [] as $file) {
        if (is_file($file)) $zip->addFile($file, basename($file));
    }
    $zip->close();
    header('Content-Type: application/zip');
    header("Content-Disposition: attachment; filename=\"defnem-gorseller-{$date}.zip\"");
    header('Content-Length: ' . filesize($tmpZip));
    readfile($tmpZip);
    unlink($tmpZip);
    exit;
}

// ---- Ürünler ----

if ($segments === ['products', 'new'] && $method === 'GET') {
    echo render_product_form(get_db());
    exit;
}

if ($segments === ['products'] && $method === 'POST') {
    try {
        $img = handle_upload('image', true);
        $product = add_product([
            'img' => $img,
            'code' => $_POST['code'] ?? '',
            'cat' => $_POST['cat'] ?? '',
            'name' => $_POST['name'] ?? '',
            'fabric' => $_POST['fabric'] ?? '',
            'sizes' => $_POST['sizes'] ?? '',
            'colors' => $_POST['colors'] ?? [],
            'description' => $_POST['description'] ?? '',
            'featured' => admin_post_bool('featured'),
            'comingSoon' => admin_post_bool('comingSoon'),
        ]);
        header('Location: /admin/products/' . $product['slug'] . '/edit');
        exit;
    } catch (Exception $e) {
        http_response_code(400);
        echo render_product_form(get_db(), null, $e->getMessage());
        exit;
    }
}

if (count($segments) === 3 && $segments[0] === 'products' && $segments[2] === 'edit' && $method === 'GET') {
    $db = get_db();
    $product = get_by_slug($db, $segments[1]);
    if (!$product) {
        http_response_code(404);
        echo render_dashboard($db, 'Ürün bulunamadı.');
        exit;
    }
    echo render_product_form($db, $product);
    exit;
}

if (count($segments) === 2 && $segments[0] === 'products' && $method === 'POST') {
    $slug = $segments[1];
    $db = get_db();
    $existing = get_by_slug($db, $slug);
    if (!$existing) {
        http_response_code(404);
        echo render_dashboard($db, 'Ürün bulunamadı.');
        exit;
    }
    try {
        $img = handle_upload('image', false);
        $fields = [
            'code' => $_POST['code'] ?? null,
            'cat' => $_POST['cat'] ?? null,
            'name' => $_POST['name'] ?? null,
            'fabric' => $_POST['fabric'] ?? null,
            'sizes' => $_POST['sizes'] ?? null,
            'description' => $_POST['description'] ?? null,
        ];
        if ($img !== null) $fields['img'] = $img;
        // Node sürümü renkleri her zaman bir dizi olarak gönderir (hiç seçilmemişse boş dizi) —
        // bu yüzden burada da isset() kontrolü yapmadan her zaman set ediyoruz: tüm renkler
        // kaldırılıp kaydedilirse ürünün renk listesi gerçekten boşalır.
        $fields['colors'] = $_POST['colors'] ?? [];
        // Node sürümündeki gibi: checkbox işaretlenmemişse (form alanı hiç gelmezse)
        // mevcut değer korunur — kapatmak için dashboard'daki "toggle" butonları kullanılır.
        if (isset($_POST['featured'])) $fields['featured'] = true;
        if (isset($_POST['comingSoon'])) $fields['comingSoon'] = true;

        update_product($slug, $fields);
        header('Location: /admin/products/' . $slug . '/edit');
        exit;
    } catch (Exception $e) {
        http_response_code(400);
        echo render_product_form($db, $existing, $e->getMessage());
        exit;
    }
}

if (count($segments) === 3 && $segments[0] === 'products' && $segments[2] === 'delete' && $method === 'POST') {
    delete_product($segments[1]);
    header('Location: /admin');
    exit;
}

if (count($segments) === 3 && $segments[0] === 'products' && $segments[2] === 'toggle-featured' && $method === 'POST') {
    toggle_featured($segments[1]);
    header('Location: /admin');
    exit;
}

if (count($segments) === 3 && $segments[0] === 'products' && $segments[2] === 'toggle-coming-soon' && $method === 'POST') {
    toggle_coming_soon($segments[1]);
    header('Location: /admin');
    exit;
}

if (count($segments) === 3 && $segments[0] === 'products' && $segments[2] === 'toggle-active' && $method === 'POST') {
    toggle_active($segments[1]);
    header('Location: /admin');
    exit;
}

if (count($segments) === 3 && $segments[0] === 'products' && $segments[2] === 'gallery' && $method === 'POST') {
    $slug = $segments[1];
    $db = get_db();
    $product = get_by_slug($db, $slug);
    if (!$product) {
        http_response_code(404);
        echo render_dashboard($db, 'Ürün bulunamadı.');
        exit;
    }
    try {
        $img = handle_upload('galleryImage', true);
        add_gallery_image($slug, $img, $_POST['color'] ?? null);
        header('Location: /admin/products/' . $slug . '/edit');
        exit;
    } catch (Exception $e) {
        http_response_code(400);
        echo render_product_form($db, $product, $e->getMessage());
        exit;
    }
}

if (count($segments) === 5 && $segments[0] === 'products' && $segments[2] === 'gallery' && $segments[4] === 'delete' && $method === 'POST') {
    delete_gallery_image($segments[1], (int) $segments[3]);
    header('Location: /admin/products/' . $segments[1] . '/edit');
    exit;
}

// ---- Kategoriler ----

if ($segments === ['categories'] && $method === 'GET') {
    echo render_category_list(get_db());
    exit;
}

if ($segments === ['categories', 'new'] && $method === 'GET') {
    echo render_category_form();
    exit;
}

if ($segments === ['categories'] && $method === 'POST') {
    try {
        $img = handle_upload('image', false);
        add_category($_POST['key'] ?? '', $_POST['label'] ?? '', $img);
        header('Location: /admin/categories');
        exit;
    } catch (Exception $e) {
        http_response_code(400);
        echo render_category_form(['key' => $_POST['key'] ?? '', 'label' => $_POST['label'] ?? '', 'img' => null], $e->getMessage());
        exit;
    }
}

if (count($segments) === 3 && $segments[0] === 'categories' && $segments[2] === 'edit' && $method === 'GET') {
    $db = get_db();
    $key = rawurldecode($segments[1]);
    $cat = null;
    foreach ($db['categories'] as $c) if ($c['key'] === $key) { $cat = $c; break; }
    if (!$cat) {
        http_response_code(404);
        echo render_category_list($db, 'Kategori bulunamadı.');
        exit;
    }
    echo render_category_form($cat);
    exit;
}

if (count($segments) === 2 && $segments[0] === 'categories' && $method === 'POST') {
    $key = rawurldecode($segments[1]);
    try {
        $img = handle_upload('image', false);
        update_category($key, $_POST['label'] ?? '', $img);
        header('Location: /admin/categories');
        exit;
    } catch (Exception $e) {
        http_response_code(400);
        echo render_category_form(['key' => $key, 'label' => $_POST['label'] ?? ''], $e->getMessage());
        exit;
    }
}

if (count($segments) === 3 && $segments[0] === 'categories' && $segments[2] === 'delete' && $method === 'POST') {
    $key = rawurldecode($segments[1]);
    try {
        delete_category($key);
        header('Location: /admin/categories');
        exit;
    } catch (Exception $e) {
        http_response_code(400);
        echo render_category_list(get_db(), $e->getMessage());
        exit;
    }
}

// ---- Renkler ----

if ($segments === ['colors'] && $method === 'GET') {
    echo render_color_list(get_db());
    exit;
}

if ($segments === ['colors', 'new'] && $method === 'GET') {
    echo render_color_form();
    exit;
}

if ($segments === ['colors'] && $method === 'POST') {
    try {
        add_color($_POST['key'] ?? '', $_POST['label'] ?? '', $_POST['hex'] ?? '');
        header('Location: /admin/colors');
        exit;
    } catch (Exception $e) {
        http_response_code(400);
        echo render_color_form($_POST['key'] ?? '', ['label' => $_POST['label'] ?? '', 'hex' => $_POST['hex'] ?? ''], $e->getMessage());
        exit;
    }
}

if (count($segments) === 3 && $segments[0] === 'colors' && $segments[2] === 'edit' && $method === 'GET') {
    $db = get_db();
    $key = rawurldecode($segments[1]);
    $color = $db['colors'][$key] ?? null;
    if (!$color) {
        http_response_code(404);
        echo render_color_list($db, 'Renk bulunamadı.');
        exit;
    }
    echo render_color_form($key, $color);
    exit;
}

if (count($segments) === 2 && $segments[0] === 'colors' && $method === 'POST') {
    $key = rawurldecode($segments[1]);
    try {
        update_color($key, $_POST['label'] ?? '', $_POST['hex'] ?? '');
        header('Location: /admin/colors');
        exit;
    } catch (Exception $e) {
        http_response_code(400);
        echo render_color_form($key, ['label' => $_POST['label'] ?? '', 'hex' => $_POST['hex'] ?? ''], $e->getMessage());
        exit;
    }
}

if (count($segments) === 3 && $segments[0] === 'colors' && $segments[2] === 'delete' && $method === 'POST') {
    $key = rawurldecode($segments[1]);
    try {
        delete_color($key);
        header('Location: /admin/colors');
        exit;
    } catch (Exception $e) {
        http_response_code(400);
        echo render_color_list(get_db(), $e->getMessage());
        exit;
    }
}

// ---- Site İçeriği ----

if ($segments === ['content', 'home'] && $method === 'GET') {
    echo render_home_content_form(get_content()['home']);
    exit;
}

if ($segments === ['content', 'home'] && $method === 'POST') {
    $home = update_home([
        'heroEyebrow' => $_POST['heroEyebrow'] ?? '',
        'heroTitle' => $_POST['heroTitle'] ?? '',
        'heroLead' => $_POST['heroLead'] ?? '',
        'heroStat1Value' => $_POST['heroStat1Value'] ?? '',
        'heroStat1Label' => $_POST['heroStat1Label'] ?? '',
        'heroStat2Value' => $_POST['heroStat2Value'] ?? '',
        'heroStat2Label' => $_POST['heroStat2Label'] ?? '',
        'heroStat3Value' => $_POST['heroStat3Value'] ?? '',
        'heroStat3Label' => $_POST['heroStat3Label'] ?? '',
        'storyEyebrow' => $_POST['storyEyebrow'] ?? '',
        'storyTitle' => $_POST['storyTitle'] ?? '',
        'storyText' => $_POST['storyText'] ?? '',
        'infoStat1Value' => $_POST['infoStat1Value'] ?? '',
        'infoStat1Label' => $_POST['infoStat1Label'] ?? '',
        'infoStat2Value' => $_POST['infoStat2Value'] ?? '',
        'infoStat2Label' => $_POST['infoStat2Label'] ?? '',
        'infoStat3Value' => $_POST['infoStat3Value'] ?? '',
        'infoStat3Label' => $_POST['infoStat3Label'] ?? '',
        'infoStat4Value' => $_POST['infoStat4Value'] ?? '',
        'infoStat4Label' => $_POST['infoStat4Label'] ?? '',
        'ctaTitle' => $_POST['ctaTitle'] ?? '',
        'ctaText' => $_POST['ctaText'] ?? '',
    ]);
    echo render_home_content_form($home, null, 'Anasayfa içeriği güncellendi.');
    exit;
}

if ($segments === ['content', 'about'] && $method === 'GET') {
    echo render_about_content_form(get_content()['about']);
    exit;
}

if ($segments === ['content', 'about'] && $method === 'POST') {
    $about = update_about([
        'introEyebrow' => $_POST['introEyebrow'] ?? '',
        'introTitle' => $_POST['introTitle'] ?? '',
        'introText' => $_POST['introText'] ?? '',
        'bodyText' => $_POST['bodyText'] ?? '',
        'feature1Title' => $_POST['feature1Title'] ?? '',
        'feature1Text' => $_POST['feature1Text'] ?? '',
        'feature2Title' => $_POST['feature2Title'] ?? '',
        'feature2Text' => $_POST['feature2Text'] ?? '',
        'feature3Title' => $_POST['feature3Title'] ?? '',
        'feature3Text' => $_POST['feature3Text'] ?? '',
        'ctaTitle' => $_POST['ctaTitle'] ?? '',
        'ctaText' => $_POST['ctaText'] ?? '',
    ]);
    echo render_about_content_form($about, null, 'Hakkımızda içeriği güncellendi.');
    exit;
}

if ($segments === ['content', 'contact'] && $method === 'GET') {
    echo render_contact_content_form(get_content()['contact']);
    exit;
}

if ($segments === ['content', 'contact'] && $method === 'POST') {
    $whatsapp = trim($_POST['whatsapp'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $phone2 = trim($_POST['phone2'] ?? '');
    $phoneOk = fn(string $n) => (bool) preg_match('/^0\d{10}$/', $n);
    $phoneError = null;
    if (!$phoneOk($whatsapp)) $phoneError = 'WhatsApp numarası 0 ile başlayan 11 haneli bir numara olmalı (örn: 05323644258).';
    elseif (!$phoneOk($phone)) $phoneError = 'Telefon 0 ile başlayan 11 haneli bir numara olmalı (örn: 05321784058).';
    elseif ($phone2 !== '' && !$phoneOk($phone2)) $phoneError = 'İkinci telefon boş bırakılabilir; doluysa 0 ile başlayan 11 haneli bir numara olmalı (örn: 05324903258).';
    if ($phoneError !== null) {
        http_response_code(400);
        $preview = array_merge(get_content()['contact'], ['whatsapp' => $whatsapp, 'phone' => $phone, 'phone2' => $phone2]);
        echo render_contact_content_form($preview, $phoneError);
        exit;
    }
    $contact = update_contact([
        'whatsapp' => $whatsapp,
        'phone' => $phone,
        'phone2' => $phone2,
        'email' => $_POST['email'] ?? '',
        'addressMain' => $_POST['addressMain'] ?? '',
        'addressBranch' => $_POST['addressBranch'] ?? '',
        'hoursWeekday' => $_POST['hoursWeekday'] ?? '',
        'hoursSaturday' => $_POST['hoursSaturday'] ?? '',
        'hoursSunday' => $_POST['hoursSunday'] ?? '',
        'facebook' => $_POST['facebook'] ?? '',
        'instagram' => $_POST['instagram'] ?? '',
    ]);
    echo render_contact_content_form($contact, null, 'İletişim bilgileri güncellendi.');
    exit;
}

// ---- Ayarlar ----

if ($segments === ['settings'] && $method === 'GET') {
    echo render_settings();
    exit;
}

if ($segments === ['login-log'] && $method === 'GET') {
    echo render_login_log_list(login_log_read_recent(500));
    exit;
}

if ($segments === ['settings', 'password'] && $method === 'POST') {
    $currentPassword = $_POST['currentPassword'] ?? '';
    $newPassword = $_POST['newPassword'] ?? '';
    $newPasswordConfirm = $_POST['newPasswordConfirm'] ?? '';

    if (!password_verify($currentPassword, (string) env('ADMIN_PASSWORD_HASH'))) {
        http_response_code(400);
        echo render_settings('Mevcut şifre yanlış.');
        exit;
    }
    if (strlen($newPassword) < 8) {
        http_response_code(400);
        echo render_settings('Yeni şifre en az 8 karakter olmalı.');
        exit;
    }
    if ($newPassword !== $newPasswordConfirm) {
        http_response_code(400);
        echo render_settings('Yeni şifreler eşleşmiyor.');
        exit;
    }

    admin_update_password_hash(password_hash($newPassword, PASSWORD_BCRYPT));
    echo render_settings(null, 'Şifre güncellendi.');
    exit;
}

http_response_code(404);
echo render_dashboard(get_db(), 'Sayfa bulunamadı.');
