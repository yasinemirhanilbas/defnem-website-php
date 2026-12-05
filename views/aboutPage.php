<?php

function render_about_page(array $db, array $content): string {
    $contact = $content['contact'];
    $about = $content['about'];

    $paras = array_filter(array_map('trim', preg_split('/\n\s*\n/', $about['bodyText'])));
    $bodyParagraphs = implode("\n    ", array_map(fn($p) => '<p>' . tvh($p) . '</p>', $paras));

    $head = render_head(t('about.title'), t('about.desc'));
    $header = render_header('hakkimizda', $contact);
    $footer = render_footer($contact, $db['categories']);

    $introEyebrow = tvh($about['introEyebrow']);
    $introTitle = tvh($about['introTitle']);
    $introText = tvh($about['introText']);
    $feature1Title = tvh($about['feature1Title']);
    $feature1Text = tvh($about['feature1Text']);
    $feature2Title = tvh($about['feature2Title']);
    $feature2Text = tvh($about['feature2Text']);
    $feature3Title = tvh($about['feature3Title']);
    $feature3Text = tvh($about['feature3Text']);
    $ctaTitle = tvh($about['ctaTitle']);
    $ctaText = tvh($about['ctaText']);
    $phone = h($contact['phone']);
    $htmlAttrs = html_attrs();
    $heading = th('about.heading');
    $crumbHome = th('crumb.home');
    $homeHref = h(lurl('/'));
    $productsHref = h(lurl('/urunler'));
    $imgAlt = th('about.imgAlt');
    $whyEyebrow = th('about.whyEyebrow');
    $whyTitle = th('about.whyTitle');
    $callNow = th('cta.callNow');
    $viewProducts = th('cta.viewProducts');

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
  <div class="container">
    <div class="split">
      <div class="media"><img src="/assets/img/products-v2/8163.jpg" alt="{$imgAlt}"></div>
      <div class="content">
        <span class="eyebrow">{$introEyebrow}</span>
        <h2>{$introTitle}</h2>
        <p>{$introText}</p>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container about-body">
    {$bodyParagraphs}
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">{$whyEyebrow}</span>
      <h2>{$whyTitle}</h2>
    </div>
    <div class="feature-list" style="grid-template-columns: repeat(3,1fr); display:grid; gap:28px;">
      <div class="feature-item">
        <div class="feature-icon">✓</div>
        <div><h4>{$feature1Title}</h4><p>{$feature1Text}</p></div>
      </div>
      <div class="feature-item">
        <div class="feature-icon">✓</div>
        <div><h4>{$feature2Title}</h4><p>{$feature2Text}</p></div>
      </div>
      <div class="feature-item">
        <div class="feature-icon">✓</div>
        <div><h4>{$feature3Title}</h4><p>{$feature3Text}</p></div>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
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
