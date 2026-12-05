<?php

function render_urunler_page(array $db, array $content): string {
    $contact = $content['contact'];

    $filterButtons = '';
    foreach ($db['categories'] as $c) {
        $filterButtons .= '<button class="filter-btn" data-filter="' . h($c['key']) . '">' . tvh($c['label']) . '</button>' . "\n      ";
    }

    $head = render_head(t('products.title'), t('products.desc'));
    $header = render_header('urunler', $contact);
    $footer = render_footer($contact, $db['categories']);
    $phone = h($contact['phone']);
    $htmlAttrs = html_attrs();
    $heading = th('products.heading');
    $crumbHome = th('crumb.home');
    $crumbProducts = th('nav.products');
    $homeHref = h(lurl('/'));
    $catalogHref = h(lurl('/katalog'));
    $contactHref = h(lurl('/iletisim'));
    $bannerTitle = th('products.bannerTitle');
    $bannerText = th('products.bannerText');
    $pdfCatalog = th('home.pdfCatalog');
    $allLabel = th('products.all');
    $sortLabel = th('products.sort');
    $sortCategory = th('products.sortCategory');
    $sortName = th('products.sortName');
    $sortCode = th('products.sortCode');
    $ctaTitle = th('products.ctaTitle');
    $ctaText = th('products.ctaText');
    $callNow = th('cta.callNow');
    $contactInfo = th('cta.contactInfo');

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
    <div class="crumbs"><a href="{$homeHref}">{$crumbHome}</a> / {$crumbProducts}</div>
  </div>
</div>

<section class="section">
  <div class="container">
    <div class="catalog-banner">
      <div class="catalog-banner-text">
        <div class="catalog-banner-icon">📄</div>
        <div>
          <h3>{$bannerTitle}</h3>
          <p>{$bannerText}</p>
        </div>
      </div>
      <a href="{$catalogHref}" class="btn btn-primary">{$pdfCatalog}</a>
    </div>
    <div class="filter-bar" id="filter-bar">
      <button class="filter-btn active" data-filter="all">{$allLabel}</button>
      {$filterButtons}
    </div>
    <div class="sort-bar">
      <label for="sort-select">{$sortLabel}</label>
      <select id="sort-select">
        <option value="category" selected>{$sortCategory}</option>
        <option value="name">{$sortName}</option>
        <option value="code">{$sortCode}</option>
      </select>
    </div>
    <div class="product-grid" id="catalog-grid"></div>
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
        <a href="{$contactHref}" class="btn btn-outline" style="border-color:#fff;color:#fff;">{$contactInfo}</a>
      </div>
    </div>
  </div>
</section>

{$footer}
</body>
</html>
HTML;
}
