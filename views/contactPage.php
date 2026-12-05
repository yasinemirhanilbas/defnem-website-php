<?php

function render_contact_page(array $db, array $content): string {
    $contact = $content['contact'];
    $mapQuery = rawurlencode($contact['addressMain']);
    $mapLinkMain = 'https://www.google.com/maps?q=' . rawurlencode($contact['addressMain']);
    $mapLinkBranch = 'https://www.google.com/maps?q=' . rawurlencode($contact['addressBranch']);

    $phones = contact_phones($contact);
    $head = render_head(
        t('contact.title'),
        t('contact.desc', [
            'address' => $contact['addressMain'],
            'phone' => implode(' / ', array_map('format_phone', $phones)),
            'email' => $contact['email'],
        ])
    );
    $header = render_header('iletisim', $contact);
    $footer = render_footer($contact, $db['categories']);

    // Adresler Türkçe yazılır; sağdan sola sayfada da düzgün görünsün diye soldan sağa işaretlenir.
    $addressMain = h($contact['addressMain']);
    $addressBranch = h($contact['addressBranch']);
    // İki telefon varsa alt alta, her biri tıklanınca arama başlatır.
    $phoneLinks = implode('<br>', array_map(
        fn($p) => '<a href="tel:' . h($p) . '" dir="ltr" class="ltr">' . h(format_phone($p)) . '</a>',
        $phones
    ));
    $callHref = h($contact['phone']);
    $email = h($contact['email']);
    $instagram = h($contact['instagram']);
    // Saat aralıkları (rakam içerenler) her dilde soldan sağa okunur; "Kapalı" gibi metinler çevrilir.
    $hoursCell = fn($v) => preg_match('/\d/', $v) ? ltr(tv($v)) : tvh($v);
    $hoursWeekday = $hoursCell($contact['hoursWeekday']);
    $hoursSaturday = $hoursCell($contact['hoursSaturday']);
    $hoursSunday = $hoursCell($contact['hoursSunday']);

    $htmlAttrs = html_attrs();
    $heading = th('contact.heading');
    $crumbHome = th('crumb.home');
    $homeHref = h(lurl('/'));
    $eyebrow = th('contact.eyebrow');
    $title2 = th('contact.title2');
    $lead = th('contact.lead');
    $lblMain = th('contact.main');
    $lblBranch = th('contact.branch');
    $lblPhone = th('contact.phone');
    $lblEmail = th('contact.email');
    $lblInstagram = th('contact.instagram');
    $lblHours = th('contact.hours');
    $lblMon = th('contact.mon');
    $lblSat = th('contact.sat');
    $lblSun = th('contact.sun');
    $callNow = th('cta.callNow');
    $mapTitle = th('contact.mapTitle');

    return <<<HTML
<!DOCTYPE html>
<html {$htmlAttrs}>
<head>
{$head}
</head>
<body>

{$header}

<div class="page-header">
  <div class="container">
    <h1>{$heading}</h1>
    <div class="crumbs"><a href="{$homeHref}">{$crumbHome}</a> / {$heading}</div>
  </div>
</div>

<section class="section">
  <div class="container contact-grid">
    <div>
      <span class="eyebrow">{$eyebrow}</span>
      <h2>{$title2}</h2>
      <p style="color:var(--text-light);margin-bottom:28px;">{$lead}</p>

      <div class="contact-cards">
        <div class="contact-card">
          <div class="feature-icon">📍</div>
          <div><h4>{$lblMain}</h4><p><a href="{$mapLinkMain}" target="_blank" rel="noopener" dir="ltr" lang="tr">{$addressMain}</a></p></div>
        </div>
        <div class="contact-card">
          <div class="feature-icon">📍</div>
          <div><h4>{$lblBranch}</h4><p><a href="{$mapLinkBranch}" target="_blank" rel="noopener" dir="ltr" lang="tr">{$addressBranch}</a></p></div>
        </div>
        <div class="contact-card">
          <div class="feature-icon">📞</div>
          <div><h4>{$lblPhone}</h4><p>{$phoneLinks}</p></div>
        </div>
        <div class="contact-card">
          <div class="feature-icon">✉</div>
          <div><h4>{$lblEmail}</h4><p><a href="mailto:{$email}" dir="ltr" class="ltr">{$email}</a></p></div>
        </div>
        <div class="contact-card">
          <div class="feature-icon"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 1.17.055 1.805.249 2.227.415.56.217.96.477 1.382.896.419.42.679.819.896 1.381.164.422.36 1.057.413 2.227.058 1.266.07 1.646.07 4.85s-.012 3.584-.07 4.85c-.055 1.17-.249 1.805-.413 2.227-.217.562-.477.96-.896 1.382a3.71 3.71 0 0 1-1.382.896c-.422.164-1.057.36-2.227.413-1.266.058-1.646.07-4.85.07s-3.584-.012-4.85-.07c-1.17-.055-1.805-.249-2.227-.413a3.71 3.71 0 0 1-1.382-.896 3.71 3.71 0 0 1-.896-1.382c-.164-.422-.36-1.057-.413-2.227-.058-1.266-.07-1.646-.07-4.85s.012-3.584.07-4.85c.055-1.17.249-1.805.413-2.227.217-.562.477-.96.896-1.382a3.71 3.71 0 0 1 1.382-.896c.422-.164 1.057-.36 2.227-.413 1.266-.058 1.646-.07 4.85-.07M12 0C8.741 0 8.332.014 7.052.072 5.775.13 4.905.333 4.14.63a5.87 5.87 0 0 0-2.126 1.384A5.87 5.87 0 0 0 .63 4.14C.333 4.905.131 5.775.072 7.052.014 8.332 0 8.741 0 12s.014 3.668.072 4.948c.058 1.277.261 2.148.558 2.913a5.9 5.9 0 0 0 1.384 2.126 5.9 5.9 0 0 0 2.126 1.384c.765.297 1.636.499 2.913.558 1.28.058 1.689.072 4.948.072s3.668-.014 4.948-.072c1.277-.058 2.148-.261 2.913-.558a5.9 5.9 0 0 0 2.126-1.384 5.9 5.9 0 0 0 1.384-2.126c.297-.765.499-1.636.558-2.913.058-1.28.072-1.689.072-4.948s-.014-3.668-.072-4.948c-.058-1.277-.261-2.148-.558-2.913a5.87 5.87 0 0 0-1.384-2.126A5.87 5.87 0 0 0 19.86.63c-.765-.297-1.636-.5-2.913-.558C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324M12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8m6.406-11.845a1.44 1.44 0 1 0 0 2.88 1.44 1.44 0 0 0 0-2.88"/></svg></div>
          <div><h4>{$lblInstagram}</h4><p><a href="{$instagram}" target="_blank" rel="noopener" dir="ltr" class="ltr">@defnemtekstil</a></p></div>
        </div>
      </div>

      <h4 style="margin-top:32px;">{$lblHours}</h4>
      <table class="hours-table">
        <tr><td>{$lblMon}</td><td>{$hoursWeekday}</td></tr>
        <tr><td>{$lblSat}</td><td>{$hoursSaturday}</td></tr>
        <tr><td>{$lblSun}</td><td>{$hoursSunday}</td></tr>
      </table>

      <a href="tel:{$callHref}" class="btn btn-primary mt-40">{$callNow}</a>
    </div>

    <div class="map-frame">
      <iframe
        src="https://www.google.com/maps?q={$mapQuery}&output=embed"
        allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
        title="{$mapTitle}"></iframe>
    </div>
  </div>
</section>

{$footer}
</body>
</html>
HTML;
}
