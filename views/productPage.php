<?php

function render_product_page(array $db, array $content, array $product, array $related): string {
    $catLabel = category_label_loc($db, $product['cat']);
    $name = tv($product['name']);
    $fabric = tv($product['fabric']);
    $title = t('product.title', ['name' => $name, 'code' => $product['code']]);
    $description = t('product.desc', ['name' => $name, 'code' => $product['code'], 'fabric' => $fabric]);
    $descriptionParagraph = !empty($product['description'])
        ? '<p style="color:var(--text-light);">' . tvh($product['description']) . '</p>'
        : '';

    ['slides' => $slides, 'colorToSlideId' => $colorToSlideId] = build_gallery($product);

    $gallerySlides = '';
    foreach ($slides as $s) {
        $gallerySlides .= '<div class="gallery-slide" id="' . h($s['id']) . '"><img src="/assets/img/products-v2/'
            . h($s['img']) . '" alt="' . h($name) . ' ' . h($product['code']) . '"></div>';
    }

    $galleryArrows = render_gallery_arrows(count($slides));

    $swatches = '';
    foreach ($product['colors'] as $c) {
        $col = $db['colors'][$c] ?? ['label' => $c, 'hex' => '#ccc'];
        $dot = '<span class="color-dot" style="background:' . h($col['hex']) . '"></span>' . tvh($col['label']);
        $slideId = $colorToSlideId[$c] ?? null;
        $swatches .= $slideId
            ? '<li><a href="#' . h($slideId) . '" class="swatch-link" data-slide="' . h($slideId) . '">' . $dot . '</a></li>'
            : "<li>{$dot}</li>";
    }

    $orderCta = !empty($product['comingSoon'])
        ? '<p class="coming-soon-note mt-40">' . th('product.soonNote') . '</p>'
        : '<div class="cta-actions mt-40">
          <a href="' . h(lurl('/iletisim')) . '" class="btn btn-primary">' . th('product.order') . '</a>
        </div>';

    $relatedSection = '';
    if ($related) {
        $cards = '';
        foreach ($related as $p) $cards .= render_card($db, $p);
        $catLabelEsc = h($catLabel);
        $relatedTitle = th('product.related');
        $relatedSection = <<<HTML
<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">{$catLabelEsc}</span>
      <h2>{$relatedTitle}</h2>
    </div>
    <div class="product-grid">{$cards}</div>
  </div>
</section>
HTML;
    }

    $head = render_head($title, $description);
    $header = render_header('urunler', $content['contact']);
    $footer = render_footer($content['contact'], $db['categories']);

    $nameEsc = h($name);
    $catLabelEsc = h($catLabel);
    $code = h($product['code']);
    $fabricEsc = h($fabric);
    $htmlAttrs = html_attrs();
    $crumbHome = th('crumb.home');
    $crumbProducts = th('nav.products');
    $homeHref = h(lurl('/'));
    $productsHref = h(lurl('/urunler'));
    $catHref = h(lurl('/urunler?cat=' . rawurlencode($product['cat'])));
    $codeLabel = th('card.code');
    $sizesLabel = th('product.sizes');
    $colorsLabel = th('product.colors');
    $sizes = ltr($product['sizes']);
    $catKey = h($product['cat']);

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
    <h1>{$nameEsc}</h1>
    <div class="crumbs">
      <a href="{$homeHref}">{$crumbHome}</a> / <a href="{$productsHref}">{$crumbProducts}</a> / <a href="{$catHref}">{$catLabelEsc}</a> / {$nameEsc}
    </div>
  </div>
</div>

<section class="section">
  <div class="container">
    <div class="split product-detail">
      <div class="media">
        <div class="product-gallery">{$gallerySlides}</div>
        {$galleryArrows}
      </div>
      <div class="content">
        <span class="eyebrow">{$catLabelEsc}</span>
        <h2>{$nameEsc}</h2>
        <span class="code">{$codeLabel}: {$code} · {$fabricEsc}</span>
        <p style="color:var(--text-light);"><strong>{$sizesLabel}:</strong> {$sizes}</p>
        {$descriptionParagraph}
        <div>
          <strong style="display:block;margin-bottom:8px;">{$colorsLabel}</strong>
          <ul class="swatch-list">{$swatches}</ul>
        </div>
        {$orderCta}
      </div>
    </div>
  </div>
</section>

{$relatedSection}

{$footer}
</body>
</html>
HTML;
}
