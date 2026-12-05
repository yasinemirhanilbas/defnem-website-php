<?php

function render_card(array $db, array $p): string {
    ['slides' => $slides, 'colorToSlideId' => $colorToSlideId] = build_gallery($p);

    $gallerySlides = '';
    foreach ($slides as $s) {
        $gallerySlides .= '<div class="gallery-slide" id="' . h($s['id']) . '"><img src="/assets/img/products-v2/'
            . h($s['img']) . '" alt="' . tvh($p['name']) . ' ' . h($p['code']) . '" loading="lazy"></div>';
    }

    $galleryArrows = render_gallery_arrows(count($slides));

    $dots = '';
    foreach ($p['colors'] as $c) {
        $col = $db['colors'][$c] ?? ['label' => $c, 'hex' => '#ccc'];
        $colLabel = tvh($col['label']);
        $slideId = $colorToSlideId[$c] ?? null;
        if ($slideId) {
            $dots .= '<a href="#' . h($slideId) . '" class="color-dot swatch-link" data-slide="' . h($slideId)
                . '" style="background:' . h($col['hex']) . '" title="' . $colLabel . '"></a>';
        } else {
            $dots .= '<span class="color-dot" style="background:' . h($col['hex']) . '" title="' . $colLabel . '"></span>';
        }
    }

    $catLabel = category_short_label(get_category_label($db, $p['cat']));
    $comingSoonBadge = !empty($p['comingSoon']) ? '<span class="product-tag-soon">' . th('card.soon') . '</span>' : '';
    $codeLabel = th('card.code');
    $detailLabel = th('card.viewDetail');
    $detailHref = h(lurl('/urun/' . $p['slug']));

    return '
    <div class="product-card">
      <div class="product-media">
        <span class="product-tag">' . h($catLabel) . '</span>
        ' . $comingSoonBadge . '
        <div class="product-gallery">' . $gallerySlides . '</div>
        ' . $galleryArrows . '
      </div>
      <div class="product-body">
        <h3>' . tvh($p['name']) . '</h3>
        <span class="code">' . $codeLabel . ': ' . h($p['code']) . ' · ' . tvh($p['fabric']) . '</span>
        <div class="color-dots">' . $dots . '</div>
        <a class="btn btn-primary btn-block btn-sm" href="' . $detailHref . '">' . $detailLabel . '</a>
      </div>
    </div>';
}
