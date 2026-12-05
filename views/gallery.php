<?php

function build_gallery(array $product): array {
    $extra = $product['gallery'] ?? [];
    $slides = [
        ['id' => "slide-{$product['slug']}-0", 'img' => $product['img']],
    ];
    foreach ($extra as $i => $g) {
        $slides[] = ['id' => "slide-{$product['slug']}-" . ($i + 1), 'img' => $g['img']];
    }
    $colorToSlideId = [];
    foreach ($extra as $i => $g) {
        if (!empty($g['color']) && !isset($colorToSlideId[$g['color']])) {
            $colorToSlideId[$g['color']] = "slide-{$product['slug']}-" . ($i + 1);
        }
    }
    return ['slides' => $slides, 'colorToSlideId' => $colorToSlideId];
}

// Önceki/sonraki oklar. Sağdan sola dilde ilk görsel sağdadır; oklar ve işaretleri CSS/JS ile ters çalışır,
// burada sadece işaret karakterleri dile göre seçilir.
function render_gallery_arrows(int $slideCount): string {
    if ($slideCount <= 1) return '';
    [$prevGlyph, $nextGlyph] = is_rtl() ? ['›', '‹'] : ['‹', '›'];
    return '<button type="button" class="gallery-arrow gallery-prev" aria-label="' . th('gallery.prev') . '">' . $prevGlyph . '</button>'
        . '<button type="button" class="gallery-arrow gallery-next" aria-label="' . th('gallery.next') . '">' . $nextGlyph . '</button>';
}
