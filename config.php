<?php
// Merkezi bootstrap: .env yükleme, yol sabitleri, oturum başlatma.

// Beklenmedik bir hata durumunda sunucudaki tam dosya yollarının/kodun ziyaretçilere
// sızmaması için — hatalar yine de sunucunun standart PHP error log'una düşer.
ini_set('display_errors', '0');
error_reporting(E_ALL);

// Sunucunun PHP sürümünü/mimarisini saldırganlara açık etmesin.
header_remove('X-Powered-By');

// Temel tarayıcı güvenlik başlıkları: MIME sniffing kapatılıyor, sayfanın başka bir
// sitenin iframe'inde açılması (clickjacking) engelleniyor, referrer bilgisi sınırlanıyor.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

define('BASE_DIR', __DIR__);
define('DATA_DIR', BASE_DIR . '/data');
define('IMG_DIR', BASE_DIR . '/assets/img/products-v2');

function load_env(string $path): array {
    $env = [];
    if (!is_file($path)) return $env;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $env[trim($key)] = trim($value);
    }
    return $env;
}

// .env, mümkünse public_html'in TAMAMEN DIŞINDA (bir üst dizinde, ör. ~/.env) aranır —
// bu sayede Apache'nin docroot'u sadece public_html olduğu için dosya HİÇBİR ŞEKİLDE
// web'den servis edilemez; .htaccess kuralına bağımlı kalınmaz. O dizin yoksa (ör. yerel
// test ortamı) BASE_DIR içindeki .env'e geri düşülür.
define('ENV_PATH', is_file(dirname(BASE_DIR) . '/.env') ? dirname(BASE_DIR) . '/.env' : BASE_DIR . '/.env');
$GLOBALS['ENV'] = load_env(ENV_PATH);

function env(string $key, ?string $default = null): ?string {
    return $GLOBALS['ENV'][$key] ?? $default;
}

// Node sürümündeki "trust proxy: 1" ayarının eşdeğeri: cPanel/Apache önünde bir
// reverse proxy (nginx) var ve tek bir güvenilir hop olarak kabul ediliyor. Bu yüzden
// X-Forwarded-For zincirinin İLK değeri değil, SON değeri okunuyor — ilk değer
// istemcinin kendisi tarafından serbestçe sahtelenebilir (giriş limitini atlatmak için
// "X-Forwarded-For: 1.2.3.4" gönderip her seferinde farklı IP'ymiş gibi görünebilir);
// zincirin sonuna eklenen değer ise bizim proxy'mizin gördüğü gerçek bağlantı adresidir.
function client_ip(): string {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $last = trim(end($parts));
        if ($last !== '') return $last;
    }
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

if (session_status() === PHP_SESSION_NONE) {
    session_name('defnem_sid');
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 8 * 60 * 60,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);
    session_start();
}

require_once BASE_DIR . '/views/escapeHtml.php';
// Site dili istek adresinin ön ekinden (/en, /ar) belirlenir; admin her zaman Türkçedir.
require_once BASE_DIR . '/lib/i18n.php';
define('LANG', detect_lang());
require_once BASE_DIR . '/lib/backup.php';
require_once BASE_DIR . '/lib/content.php';
require_once BASE_DIR . '/lib/data.php';
require_once BASE_DIR . '/lib/loginlog.php';
require_once BASE_DIR . '/middleware/auth.php';
require_once BASE_DIR . '/middleware/throttle.php';
require_once BASE_DIR . '/middleware/upload.php';
require_once BASE_DIR . '/middleware/csrf.php';
require_once BASE_DIR . '/views/layout.php';
require_once BASE_DIR . '/views/gallery.php';
require_once BASE_DIR . '/views/card.php';
require_once BASE_DIR . '/views/notFound.php';
require_once BASE_DIR . '/views/homePage.php';
require_once BASE_DIR . '/views/aboutPage.php';
require_once BASE_DIR . '/views/contactPage.php';
require_once BASE_DIR . '/views/urunlerPage.php';
require_once BASE_DIR . '/views/katalogPage.php';
require_once BASE_DIR . '/views/productPage.php';
require_once BASE_DIR . '/views/admin/adminLayout.php';
require_once BASE_DIR . '/views/admin/login.php';
require_once BASE_DIR . '/views/admin/dashboard.php';
require_once BASE_DIR . '/views/admin/productForm.php';
require_once BASE_DIR . '/views/admin/categoryList.php';
require_once BASE_DIR . '/views/admin/categoryForm.php';
require_once BASE_DIR . '/views/admin/colorList.php';
require_once BASE_DIR . '/views/admin/colorForm.php';
require_once BASE_DIR . '/views/admin/settings.php';
require_once BASE_DIR . '/views/admin/homeContentForm.php';
require_once BASE_DIR . '/views/admin/aboutContentForm.php';
require_once BASE_DIR . '/views/admin/contactContentForm.php';
require_once BASE_DIR . '/views/admin/loginLogList.php';
