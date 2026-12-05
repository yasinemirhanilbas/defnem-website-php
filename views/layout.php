<?php

function render_head(string $title, string $description, bool $withAlternates = true): string {
    // Dosyanın son değişim zamanı sürüm numarası olarak eklenir — CSS her güncellendiğinde
    // link adresi değişmiş olur, böylece tarayıcılar eski (önbellekteki) sürümü değil her
    // zaman güncel dosyayı indirir; kullanıcıların önbellek temizlemesine gerek kalmaz.
    $cssPath = BASE_DIR . '/assets/css/style.css';
    $cssVersion = is_file($cssPath) ? filemtime($cssPath) : time();
    $fontFamilies = is_rtl()
        ? 'Cairo:wght@400;500;600;700'
        : 'Playfair+Display:wght@600;700&family=Jost:wght@400;500;600;700';
    $alternates = $withAlternates ? "
" . render_lang_alternates() : '';

    return '<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>' . h($title) . '</title>
<meta name="description" content="' . h($description) . '">' . $alternates . '
<link rel="icon" href="/assets/img/logo.png" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=' . $fontFamilies . '&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css?v=' . $cssVersion . '">';
}

function render_header(string $active, array $contact): string {
    $link = function (string $href, string $key, string $label) use ($active) {
        $cls = $active === $key ? ' class="active"' : '';
        return "<li><a href=\"{$href}\"{$cls}>{$label}</a></li>";
    };
    $nav = $link(lurl('/'), 'anasayfa', th('nav.home'))
        . $link(lurl('/hakkimizda'), 'hakkimizda', th('nav.about'))
        . $link(lurl('/urunler'), 'urunler', th('nav.products'))
        . $link(lurl('/iletisim'), 'iletisim', th('nav.contact'));
    $wa = h(wa_link(contact_whatsapp($contact)));
    $logoHref = h(lurl('/'));
    $logoAlt = th('header.logoAlt');
    $waAria = th('header.waAria');
    $menuOpen = th('header.menuOpen');
    $langSwitcher = render_lang_switcher();

    return <<<HTML
<header class="site-header">
  <div class="container header-inner">
    <a href="{$logoHref}" class="logo">
      <img src="/assets/img/logo.png" alt="{$logoAlt}">
    </a>
    <nav class="main-nav">
      <ul>
        {$nav}
      </ul>
    </nav>
    <div class="header-actions">
      {$langSwitcher}
      <a href="{$wa}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm" aria-label="{$waAria}"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.472-.148-.67.15-.198.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.149-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.611-.916-2.206-.242-.579-.487-.5-.669-.51-.173-.008-.371-.008-.57-.008-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.626.712.226 1.36.194 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347M12.05 21.785h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741 1.379 1.359-3.585-.235-.375a9.845 9.845 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.885-9.885 9.885M20.463 3.488C18.24 1.24 15.24 0 12.05 0 5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413"/></svg>WhatsApp</a>
      <button class="nav-toggle" aria-label="{$menuOpen}"><span></span></button>
    </div>
  </div>
</header>
HTML;
}

function render_footer(array $contact, array $categories): string {
    $categoryLinks = '';
    foreach ($categories as $c) {
        $categoryLinks .= '<li><a href="' . h(lurl('/urunler?cat=' . rawurlencode($c['key']))) . '">' . tvh($c['label']) . '</a></li>';
    }
    // İki telefon varsa ikisi de alt alta listelenir; sağdan sola dilde de rakamlar soldan sağa okunur.
    $phoneLinks = implode('<br>', array_map(
        fn($p) => '<a href="tel:' . h($p) . '" dir="ltr" class="ltr">' . h(format_phone($p)) . '</a>',
        contact_phones($contact)
    ));
    $addressMain = h($contact['addressMain']);
    $email = h($contact['email']);
    $instagram = h($contact['instagram']);
    $logoAlt = th('footer.logoAlt');
    $aboutText = th('footer.about');
    $catHeading = th('footer.categories');
    $corpHeading = th('footer.corporate');
    $contactHeading = th('footer.contact');
    $tagline = th('footer.tagline');
    $homeLink = h(lurl('/'));
    $aboutLink = h(lurl('/hakkimizda'));
    $productsLink = h(lurl('/urunler'));
    $contactLink = h(lurl('/iletisim'));
    $catalogLink = h(lurl('/katalog'));
    $navHome = th('nav.home');
    $navAbout = th('nav.about');
    $navProducts = th('nav.products');
    $navContact = th('nav.contact');
    $catalogLabel = th('footer.catalog');
    // main.js değişince tarayıcı eski (önbellekteki) kopyayı değil yenisini indirsin
    $jsPath = BASE_DIR . '/assets/js/main.js';
    $jsVersion = is_file($jsPath) ? filemtime($jsPath) : time();
    $dataPath = BASE_DIR . '/data/products.json';
    $dataVersion = is_file($dataPath) ? filemtime($dataPath) : time();
    $bundleSrc = h(lurl('/assets/js/products.js')) . '?v=' . $dataVersion;

    return <<<HTML
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-about">
        <img src="/assets/img/logo.png" alt="{$logoAlt}">
        <p>{$aboutText}</p>
      </div>
      <div>
        <h4>{$catHeading}</h4>
        <ul class="footer-links">
          {$categoryLinks}
        </ul>
      </div>
      <div>
        <h4>{$corpHeading}</h4>
        <ul class="footer-links">
          <li><a href="{$homeLink}">{$navHome}</a></li>
          <li><a href="{$aboutLink}">{$navAbout}</a></li>
          <li><a href="{$productsLink}">{$navProducts}</a></li>
          <li><a href="{$contactLink}">{$navContact}</a></li>
          <li><a href="{$catalogLink}">{$catalogLabel}</a></li>
        </ul>
      </div>
      <div>
        <h4>{$contactHeading}</h4>
        <ul class="footer-contact">
          <li><span class="footer-ico">📍&#xFE0E;</span> <span dir="ltr" lang="tr">{$addressMain}</span></li>
          <li><span class="footer-ico">📞&#xFE0E;</span> <span>{$phoneLinks}</span></li>
          <li><span class="footer-ico">✉&#xFE0E;</span> <a href="mailto:{$email}" dir="ltr" class="ltr">{$email}</a></li>
          <li><span class="footer-ico"><svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 1.17.055 1.805.249 2.227.415.56.217.96.477 1.382.896.419.42.679.819.896 1.381.164.422.36 1.057.413 2.227.058 1.266.07 1.646.07 4.85s-.012 3.584-.07 4.85c-.055 1.17-.249 1.805-.413 2.227-.217.562-.477.96-.896 1.382a3.71 3.71 0 0 1-1.382.896c-.422.164-1.057.36-2.227.413-1.266.058-1.646.07-4.85.07s-3.584-.012-4.85-.07c-1.17-.055-1.805-.249-2.227-.413a3.71 3.71 0 0 1-1.382-.896 3.71 3.71 0 0 1-.896-1.382c-.164-.422-.36-1.057-.413-2.227-.058-1.266-.07-1.646-.07-4.85s.012-3.584.07-4.85c.055-1.17.249-1.805.413-2.227.217-.562.477-.96.896-1.382a3.71 3.71 0 0 1 1.382-.896c.422-.164 1.057-.36 2.227-.413 1.266-.058 1.646-.07 4.85-.07M12 0C8.741 0 8.332.014 7.052.072 5.775.13 4.905.333 4.14.63a5.87 5.87 0 0 0-2.126 1.384A5.87 5.87 0 0 0 .63 4.14C.333 4.905.131 5.775.072 7.052.014 8.332 0 8.741 0 12s.014 3.668.072 4.948c.058 1.277.261 2.148.558 2.913a5.9 5.9 0 0 0 1.384 2.126 5.9 5.9 0 0 0 2.126 1.384c.765.297 1.636.499 2.913.558 1.28.058 1.689.072 4.948.072s3.668-.014 4.948-.072c1.277-.058 2.148-.261 2.913-.558a5.9 5.9 0 0 0 2.126-1.384 5.9 5.9 0 0 0 1.384-2.126c.297-.765.499-1.636.558-2.913.058-1.28.072-1.689.072-4.948s-.014-3.668-.072-4.948c-.058-1.277-.261-2.148-.558-2.913a5.87 5.87 0 0 0-1.384-2.126A5.87 5.87 0 0 0 19.86.63c-.765-.297-1.636-.5-2.913-.558C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324M12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8m6.406-11.845a1.44 1.44 0 1 0 0 2.88 1.44 1.44 0 0 0 0-2.88"/></svg></span> <a href="{$instagram}" target="_blank" rel="noopener">@defnemtekstil</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <span id="year"></span> Defnem İç Giyim · İzara Çamaşır Tekstil San. Tic. Ltd. Şti.</span>
      <span>{$tagline}</span>
    </div>
  </div>
</footer>

<script src="{$bundleSrc}"></script>
<script src="/assets/js/main.js?v={$jsVersion}"></script>
HTML;
}
