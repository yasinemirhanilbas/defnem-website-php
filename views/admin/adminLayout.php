<?php

function render_admin_head(string $title): string {
    $cssPath = BASE_DIR . '/assets/css/admin.css';
    $cssVersion = is_file($cssPath) ? filemtime($cssPath) : time();

    return "<meta charset=\"UTF-8\">
<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
<title>{$title} | Defnem Yönetim Paneli</title>
<meta name=\"robots\" content=\"noindex, nofollow\">
<link rel=\"stylesheet\" href=\"/assets/css/admin.css?v={$cssVersion}\">";
}

function render_admin_nav(string $active): string {
    $link = function (string $href, string $key, string $label) use ($active) {
        $cls = $active === $key ? ' class="active"' : '';
        return "<a href=\"{$href}\"{$cls}>{$label}</a>";
    };
    $links = $link('/admin', 'urunler', 'Ürünler')
        . $link('/admin/categories', 'kategoriler', 'Kategoriler')
        . $link('/admin/colors', 'renkler', 'Renkler')
        . $link('/admin/content/home', 'anasayfa-icerik', 'Anasayfa')
        . $link('/admin/content/about', 'hakkimizda-icerik', 'Hakkımızda')
        . $link('/admin/content/contact', 'iletisim-icerik', 'İletişim')
        . $link('/admin/settings', 'ayarlar', 'Ayarlar')
        . $link('/admin/login-log', 'giris-kayitlari', 'Giriş Kayıtları');
    $csrf = csrf_field();

    return <<<HTML
<nav class="admin-nav">
    <div class="admin-nav-brand">Defnem Yönetim Paneli</div>
    <button type="button" class="admin-nav-toggle" aria-label="Menüyü aç"><span></span></button>
    <div class="admin-nav-links">
      {$links}
      <form method="POST" action="/admin/logout" class="admin-logout-form">
        {$csrf}
        <button type="submit">Çıkış Yap</button>
      </form>
    </div>
  </nav>
  <script>
    (function () {
      var toggle = document.querySelector('.admin-nav-toggle');
      var links = document.querySelector('.admin-nav-links');
      if (toggle && links) {
        toggle.addEventListener('click', function () { links.classList.toggle('open'); });
      }
    })();
  </script>
HTML;
}

// Node sürümü bu mesajları escape etmeden basıyordu; bazı hata mesajları
// (örn. "Bilinmeyen kategori: ...") doğrudan $_POST değerini içerdiğinden bu,
// admin panelinde bir XSS açığıydı. Görünen metin aynı kalsın diye burada escape
// ediyoruz — mesajlar zaten hiçbir zaman kasıtlı olarak HTML içermiyor.
function render_admin_shell(string $title, string $active, string $body, ?string $error = null, ?string $success = null): string {
    $banner = '';
    if ($error) {
        $banner = '<div class="admin-banner admin-banner-error">' . h($error) . '</div>';
    } elseif ($success) {
        $banner = '<div class="admin-banner admin-banner-success">' . h($success) . '</div>';
    }
    $head = render_admin_head($title);
    $nav = render_admin_nav($active);

    return <<<HTML
<!DOCTYPE html>
<html lang="tr">
<head>
{$head}
</head>
<body class="admin-body">
{$nav}
<main class="admin-main">
  <h1>{$title}</h1>
  {$banner}
  {$body}
</main>
</body>
</html>
HTML;
}
