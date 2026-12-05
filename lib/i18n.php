<?php
// Çok dilli site altyapısı. Türkçe varsayılan dildir ve adresleri değişmez; İngilizce
// /en/..., Arapça /ar/... altında açılır. Dil, istek adresinin ön ekinden belirlenir
// (admin paneli ve /assets gibi ön eksiz adresler her zaman Türkçedir).

const SUPPORTED_LANGS = ['tr', 'en', 'ar'];
const DEFAULT_LANG = 'tr';

function lang_meta(): array {
    return [
        'tr' => ['name' => 'Türkçe', 'dir' => 'ltr', 'locale' => 'tr'],
        'en' => ['name' => 'English', 'dir' => 'ltr', 'locale' => 'en'],
        'ar' => ['name' => 'العربية', 'dir' => 'rtl', 'locale' => 'ar'],
    ];
}

function request_path(): string {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = is_string($path) ? urldecode($path) : '/';
    return $path === '' ? '/' : $path;
}

function detect_lang(): string {
    if (preg_match('#^/(en|ar)(?:/|$)#', request_path(), $m)) return $m[1];
    return DEFAULT_LANG;
}

function current_lang(): string {
    return defined('LANG') ? LANG : DEFAULT_LANG;
}

function is_rtl(): bool {
    return lang_meta()[current_lang()]['dir'] === 'rtl';
}

function lang_prefix(?string $lang = null): string {
    $lang = $lang ?? current_lang();
    return $lang === DEFAULT_LANG ? '' : '/' . $lang;
}

// Türkçe (ön eksiz) bir site yolunu verilen dile çevirir: '/' -> '/en', '/urunler?cat=x' -> '/en/urunler?cat=x'
function lurl(string $path, ?string $lang = null): string {
    $prefix = lang_prefix($lang);
    if ($prefix === '') return $path;
    if ($path === '/') return $prefix;
    if ($path !== '' && $path[0] === '?') return $prefix . $path;
    return $prefix . $path;
}

// Geçerli sayfanın dil ön eki ve sondaki "/" olmadan Türkçe yolu; dil değiştirici ve
// hreflang/canonical bu yolu kullanır.
function current_page_path(): string {
    $path = preg_replace('#^/(en|ar)(?=/|$)#', '', request_path());
    $path = '/' . trim($path, '/');
    return $path === '' ? '/' : $path;
}

function current_page_query(): string {
    // Sadece sitenin bilinen filtre parametresi taşınır.
    $cat = $_GET['cat'] ?? null;
    return is_string($cat) && $cat !== '' ? '?cat=' . rawurlencode($cat) : '';
}

function site_origin(): string {
    $configured = env('SITE_URL');
    if ($configured) return rtrim($configured, '/');
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (!preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host)) $host = 'localhost';
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https://' : 'http://') . $host;
}

function lang_strings(string $lang): array {
    static $cache = [];
    if (!isset($cache[$lang])) {
        $file = BASE_DIR . '/lang/' . $lang . '.php';
        $cache[$lang] = is_file($file) ? require $file : [];
    }
    return $cache[$lang];
}

// Arayüz metni: geçerli dilde yoksa Türkçeye düşer; {ad} yer tutucuları $vars ile doldurulur.
function t(string $key, array $vars = []): string {
    $text = lang_strings(current_lang())['ui'][$key]
        ?? lang_strings(DEFAULT_LANG)['ui'][$key]
        ?? $key;
    if ($vars) {
        $pairs = [];
        foreach ($vars as $k => $v) $pairs['{' . $k . '}'] = (string) $v;
        $text = strtr($text, $pairs);
    }
    return $text;
}

function th(string $key, array $vars = []): string {
    return h(t($key, $vars));
}

// Veri değeri (kategori, renk, ürün adı, kumaş, anasayfa/hakkımızda metni, "Kapalı" vb.):
// Türkçe değer sözlükte varsa çevirisi, yoksa olduğu gibi Türkçesi gösterilir.
function tv($turkish): string {
    $turkish = (string) $turkish;
    $lang = current_lang();
    if ($lang === DEFAULT_LANG || $turkish === '') return $turkish;
    return lang_strings($lang)['values'][$turkish] ?? $turkish;
}

function tvh($turkish): string {
    return h(tv($turkish));
}

// Telefon, e-posta, saat, "44+" gibi değerler sağdan sola (Arapça) sayfada da soldan sağa okunur.
function ltr($text, string $extraAttrs = ''): string {
    return '<span dir="ltr" class="ltr"' . $extraAttrs . '>' . h($text) . '</span>';
}

function html_attrs(): string {
    $meta = lang_meta()[current_lang()];
    return 'lang="' . h($meta['locale']) . '" dir="' . h($meta['dir']) . '"';
}

// Kategori etiketi sonundaki "Modelleri" ekini kaldırıp çevirir (kart üzerindeki kısa etiket).
function category_short_label(string $turkishLabel): string {
    $short = trim(str_replace(' Modelleri', '', $turkishLabel));
    return tv($short);
}

function category_label_loc(array $db, string $key): string {
    return tv(get_category_label($db, $key));
}

// Bayrak (SVG) — emoji değil. Aynı sayfada birden fazla çizilebildiği için clipPath id'leri benzersizdir.
function flag_svg(string $lang): string {
    static $n = 0;
    $n++;
    $attrs = 'class="flag" viewBox="0 0 24 16" width="24" height="16" aria-hidden="true" focusable="false"';
    if ($lang === 'tr') {
        return '<svg ' . $attrs . '><rect width="24" height="16" fill="#E30A17"/>'
            . '<circle cx="9" cy="8" r="4" fill="#fff"/><circle cx="10.2" cy="8" r="3.2" fill="#E30A17"/>'
            . '<polygon fill="#fff" points="12.30,8.00 13.83,7.44 13.89,5.81 14.89,7.10 16.46,6.65 15.55,8.00 16.46,9.35 14.89,8.90 13.89,10.19 13.83,8.56"/></svg>';
    }
    if ($lang === 'en') {
        $id = 'uk' . $n;
        return '<svg class="flag" viewBox="0 0 60 30" width="24" height="16" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">'
            . '<clipPath id="' . $id . 's"><path d="M0,0 v30 h60 v-30 z"/></clipPath>'
            . '<clipPath id="' . $id . 't"><path d="M30,15 h30 v15 z v15 h-30 z h-30 v-15 z v-15 h30 z"/></clipPath>'
            . '<g clip-path="url(#' . $id . 's)"><path d="M0,0 v30 h60 v-30 z" fill="#012169"/>'
            . '<path d="M0,0 L60,30 M60,0 L0,30" stroke="#fff" stroke-width="6"/>'
            . '<path d="M0,0 L60,30 M60,0 L0,30" clip-path="url(#' . $id . 't)" stroke="#C8102E" stroke-width="4"/>'
            . '<path d="M30,0 v30 M0,15 h60" stroke="#fff" stroke-width="10"/>'
            . '<path d="M30,0 v30 M0,15 h60" stroke="#C8102E" stroke-width="6"/></g></svg>';
    }
    // Arapça: BAE bayrağı
    return '<svg ' . $attrs . '><rect width="24" height="16" fill="#fff"/><rect width="24" height="5.34" fill="#00732F"/>'
        . '<rect y="10.66" width="24" height="5.34" fill="#000"/><rect width="6.4" height="16" fill="#FF0000"/></svg>';
}

function render_lang_switcher(): string {
    $meta = lang_meta();
    $current = current_lang();
    $path = current_page_path() . current_page_query();
    $items = '';
    foreach (SUPPORTED_LANGS as $code) {
        $href = h(lurl($path, $code));
        $isCurrent = $code === $current;
        $items .= '<li><a href="' . $href . '" hreflang="' . $code . '" lang="' . $code . '"'
            . ($isCurrent ? ' aria-current="true"' : '') . '>' . flag_svg($code)
            . '<span>' . h($meta[$code]['name']) . '</span></a></li>';
    }
    $label = h(t('lang.label'));
    $chevron = '<svg class="lang-chev" viewBox="0 0 12 12" width="12" height="12" aria-hidden="true" focusable="false"><path d="M2 4l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    return '<div class="lang-switch" data-lang-switch>'
        . '<button type="button" class="lang-btn" aria-haspopup="true" aria-expanded="false" aria-controls="lang-menu" aria-label="' . $label . ': ' . h($meta[$current]['name']) . '">'
        . flag_svg($current) . '<span class="lang-name">' . h($meta[$current]['name']) . '</span>' . $chevron . '</button>'
        . '<ul class="lang-menu" id="lang-menu">' . $items . '</ul></div>';
}

// <head> içine: canonical + hreflang (tr, en, ar, x-default).
function render_lang_alternates(): string {
    $origin = site_origin();
    $path = current_page_path();
    $out = '<link rel="canonical" href="' . h($origin . lurl($path)) . '">' . "\n";
    foreach (SUPPORTED_LANGS as $code) {
        $out .= '<link rel="alternate" hreflang="' . $code . '" href="' . h($origin . lurl($path, $code)) . '">' . "\n";
    }
    $out .= '<link rel="alternate" hreflang="x-default" href="' . h($origin . lurl($path, DEFAULT_LANG)) . '">';
    return $out;
}
