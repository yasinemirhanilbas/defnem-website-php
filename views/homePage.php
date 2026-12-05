<?php

function render_home_page(array $db, array $content): string {
    $contact = $content['contact'];
    $home = $content['home'];

    $featuredCards = '';
    $featuredCount = 0;
    foreach ($db['products'] as $p) {
        if (!empty($p['featured']) && product_is_active($p)) {
            $featuredCards .= render_card($db, $p);
            $featuredCount++;
            if ($featuredCount >= 8) break;
        }
    }

    $comingSoonProducts = [];
    foreach ($db['products'] as $p) {
        if (!empty($p['comingSoon']) && product_is_active($p)) {
            $comingSoonProducts[] = $p;
            if (count($comingSoonProducts) >= 8) break;
        }
    }
    $comingSoonSection = '';
    if ($comingSoonProducts) {
        $cards = '';
        foreach ($comingSoonProducts as $p) $cards .= render_card($db, $p);
        $soonEyebrow = th('home.soonEyebrow');
        $soonTitle = th('home.soonTitle');
        $soonLead = th('home.soonLead');
        $comingSoonSection = <<<HTML
<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">{$soonEyebrow}</span>
      <h2>{$soonTitle}</h2>
      <p>{$soonLead}</p>
    </div>
    <div class="product-grid">{$cards}</div>
  </div>
</section>
HTML;
    }

    $categoryCards = '';
    foreach ($db['categories'] as $c) {
        $categoryCards .= '<a class="cat-card" href="' . h(lurl('/urunler?cat=' . rawurlencode($c['key']))) . '">'
            . '<img src="/assets/img/products-v2/' . h($c['img'] ?? '') . '" alt="' . tvh($c['label']) . '" loading="lazy">'
            . '<div class="overlay"><span>' . tvh($c['label']) . '</span></div></a>';
    }

    $head = render_head(t('home.title'), t('home.desc'));
    $header = render_header('anasayfa', $contact);
    $footer = render_footer($contact, $db['categories']);

    $heroEyebrow = tvh($home['heroEyebrow']);
    $heroTitle = tvh($home['heroTitle']);
    $heroLead = tvh($home['heroLead']);
    $heroStat1Value = ltr(tv($home['heroStat1Value']));
    $heroStat1Label = tvh($home['heroStat1Label']);
    $heroStat2Value = ltr(tv($home['heroStat2Value']));
    $heroStat2Label = tvh($home['heroStat2Label']);
    $heroStat3Value = ltr(tv($home['heroStat3Value']));
    $heroStat3Label = tvh($home['heroStat3Label']);
    $storyEyebrow = tvh($home['storyEyebrow']);
    $storyTitle = tvh($home['storyTitle']);
    $storyText = tvh($home['storyText']);
    $infoStat1Value = ltr(tv($home['infoStat1Value']));
    $infoStat1Label = tvh($home['infoStat1Label']);
    $infoStat2Value = ltr(tv($home['infoStat2Value']));
    $infoStat2Label = tvh($home['infoStat2Label']);
    $infoStat3Value = ltr(tv($home['infoStat3Value']));
    $infoStat3Label = tvh($home['infoStat3Label']);
    $infoStat4Value = ltr(tv($home['infoStat4Value']));
    $infoStat4Label = tvh($home['infoStat4Label']);
    $ctaTitle = tvh($home['ctaTitle']);
    $ctaText = tvh($home['ctaText']);
    $phone = h($contact['phone']);
    $htmlAttrs = html_attrs();
    $productsHref = h(lurl('/urunler'));
    $contactHref = h(lurl('/iletisim'));
    $catalogHref = h(lurl('/katalog'));
    $aboutHref = h(lurl('/hakkimizda'));
    $viewProducts = th('cta.viewProducts');
    $contactUs = th('cta.contactUs');
    $callNow = th('cta.callNow');
    $catEyebrow = th('home.catEyebrow');
    $catTitle = th('home.catTitle');
    $catLead = th('home.catLead');
    $featEyebrow = th('home.featEyebrow');
    $featTitle = th('home.featTitle');
    $featLead = th('home.featLead');
    $allProducts = th('home.allProducts');
    $pdfCatalog = th('home.pdfCatalog');
    $aboutImgAlt = th('home.aboutImgAlt');
    $f1Title = th('home.f1Title'); $f1Text = th('home.f1Text');
    $f2Title = th('home.f2Title'); $f2Text = th('home.f2Text');
    $f3Title = th('home.f3Title'); $f3Text = th('home.f3Text');
    $aboutMore = th('home.aboutMore');

    return <<<HTML
<!DOCTYPE html>
<html {$htmlAttrs}>
<head>
{$head}
</head>
<body>

{$header}

<section class="hero">
  <div class="container hero-inner">
    <div class="hero-copy">
      <span class="eyebrow">{$heroEyebrow}</span>
      <h1>{$heroTitle}</h1>
      <p class="lead">{$heroLead}</p>
      <div class="hero-actions">
        <a href="{$productsHref}" class="btn btn-primary">{$viewProducts}</a>
        <a href="{$contactHref}" class="btn btn-outline">{$contactUs}</a>
      </div>
      <div class="hero-stats">
        <div><strong>{$heroStat1Value}</strong><span>{$heroStat1Label}</span></div>
        <div><strong>{$heroStat2Value}</strong><span>{$heroStat2Label}</span></div>
        <div><strong>{$heroStat3Value}</strong><span>{$heroStat3Label}</span></div>
      </div>
    </div>
    <div class="hero-media">
      <div class="frame">
        <video src="/assets/video/hero.mp4" autoplay muted loop playsinline></video>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">{$catEyebrow}</span>
      <h2>{$catTitle}</h2>
      <p>{$catLead}</p>
    </div>
    <div class="cat-grid">{$categoryCards}</div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">{$featEyebrow}</span>
      <h2>{$featTitle}</h2>
      <p>{$featLead}</p>
    </div>
    <div class="product-grid" id="featured-grid">{$featuredCards}</div>
    <div class="text-center mt-40" style="display:flex; gap:14px; justify-content:center; flex-wrap:wrap;">
      <a href="{$productsHref}" class="btn btn-outline">{$allProducts}</a>
      <a href="{$catalogHref}" class="btn btn-primary">{$pdfCatalog}</a>
    </div>
  </div>
</section>

{$comingSoonSection}

<section class="section">
  <div class="container">
    <div class="split">
      <div class="media"><img src="/assets/img/products-v2/5256.jpg" alt="{$aboutImgAlt}"></div>
      <div class="content">
        <span class="eyebrow">{$storyEyebrow}</span>
        <h2>{$storyTitle}</h2>
        <p>{$storyText}</p>
        <div class="feature-list">
          <div class="feature-item">
            <div class="feature-icon">✓</div>
            <div><h4>{$f1Title}</h4><p>{$f1Text}</p></div>
          </div>
          <div class="feature-item">
            <div class="feature-icon">✓</div>
            <div><h4>{$f2Title}</h4><p>{$f2Text}</p></div>
          </div>
          <div class="feature-item">
            <div class="feature-icon">✓</div>
            <div><h4>{$f3Title}</h4><p>{$f3Text}</p></div>
          </div>
        </div>
        <a href="{$aboutHref}" class="btn btn-primary mt-40">{$aboutMore}</a>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="info-strip">
      <div class="info-item"><div class="num">{$infoStat1Value}</div><div class="label">{$infoStat1Label}</div></div>
      <div class="info-item"><div class="num">{$infoStat2Value}</div><div class="label">{$infoStat2Label}</div></div>
      <div class="info-item"><div class="num">{$infoStat3Value}</div><div class="label">{$infoStat3Label}</div></div>
      <div class="info-item"><div class="num">{$infoStat4Value}</div><div class="label">{$infoStat4Label}</div></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="cta-banner">
      <div>
        <h2>{$ctaTitle}</h2>
        <p>{$ctaText}</p>
      </div>
      <div class="cta-actions">
        <a href="tel:{$phone}" class="btn btn-light">{$callNow}</a>
        <a href="{$productsHref}" class="btn btn-outline" style="border-color:#fff;color:#fff;">{$viewProducts}</a>
      </div>
    </div>
  </div>
</section>

{$footer}
</body>
</html>
HTML;
}
