<?php

function render_product_form(array $db, ?array $product = null, ?string $error = null): string {
    $isEdit = $product !== null;
    $p = $product ?? ['code' => '', 'name' => '', 'cat' => '', 'fabric' => '', 'sizes' => '', 'colors' => [], 'img' => '', 'description' => '', 'featured' => false, 'comingSoon' => false];
    $csrf = csrf_field();

    $categoryOptions = '';
    foreach ($db['categories'] as $c) {
        $sel = $c['key'] === $p['cat'] ? ' selected' : '';
        $categoryOptions .= '<option value="' . h($c['key']) . "\"{$sel}>" . h($c['label']) . '</option>';
    }

    $colorCheckboxes = '';
    foreach ($db['colors'] as $key => $col) {
        $checked = in_array($key, $p['colors'], true) ? ' checked' : '';
        $colorCheckboxes .= '<label class="admin-color-check">
        <input type="checkbox" name="colors[]" value="' . h($key) . "\"{$checked}>
        <span class=\"color-dot\" style=\"background:" . h($col['hex']) . '"></span>' . h($col['label']) . '
      </label>';
    }

    $currentImagePreview = '';
    if ($isEdit) {
        $currentImagePreview = '<div class="admin-current-image">
        <span class="admin-current-image-wrap"><img src="/assets/img/products-v2/' . h($p['img']) . '" alt=""></span>
        <span>Mevcut görsel — değiştirmek için yeni bir dosya seçin, boş bırakırsanız aynı kalır.</span>
      </div>';
    }

    $galleryItems = '';
    foreach (($p['gallery'] ?? []) as $i => $g) {
        $col = !empty($g['color']) ? ($db['colors'][$g['color']] ?? null) : null;
        $colorLabel = !empty($g['color']) ? ($col ? $col['label'] : $g['color']) : 'Genel (renksiz)';
        $galleryItems .= '<div class="admin-gallery-item">
        <span class="admin-thumb-wrap"><img class="admin-thumb" src="/assets/img/products-v2/' . h($g['img']) . '" alt=""></span>
        <span>' . h($colorLabel) . '</span>
        <form method="POST" action="/admin/products/' . $p['slug'] . '/gallery/' . $i . '/delete" onsubmit="return confirm(\'Bu görsel silinsin mi?\');">
          ' . $csrf . '
          <button type="submit" class="admin-btn admin-btn-sm admin-btn-danger">Sil</button>
        </form>
      </div>';
    }

    $galleryColorOptions = '';
    foreach ($p['colors'] as $key) {
        $col = $db['colors'][$key] ?? null;
        $galleryColorOptions .= '<option value="' . h($key) . '">' . h($col ? $col['label'] : $key) . '</option>';
    }

    $gallerySection = '';
    if ($isEdit) {
        $galleryItemsOrEmpty = $galleryItems ?: '<p style="font-size:13px;color:#888;margin:0;">Henüz ek görsel eklenmedi.</p>';
        $gallerySection = <<<HTML
<div class="admin-form admin-form-wide" style="margin-top:24px;">
        <fieldset class="admin-form-section">
          <legend>Renk Varyant Görselleri (ürün sayfasında kaydırmalı galeride görünür)</legend>
          <div class="admin-gallery-list">
            {$galleryItemsOrEmpty}
          </div>
          <form method="POST" action="/admin/products/{$p['slug']}/gallery" enctype="multipart/form-data" class="admin-gallery-add">
            {$csrf}
            <label>Yeni Görsel
              <input type="file" name="galleryImage" accept="image/jpeg,image/png,image/webp" required>
            </label>
            <label>Bağlı Renk (opsiyonel)
              <select name="color">
                <option value="">— Renk seçilmedi (genel görsel) —</option>
                {$galleryColorOptions}
              </select>
            </label>
            <button type="submit" class="admin-btn admin-btn-primary">Görsel Ekle</button>
          </form>
        </fieldset>
      </div>
HTML;
    }

    $slugField = $isEdit
        ? '<label>Ürün Adresi (değiştirilemez)
              <input type="text" value="' . h($p['slug']) . '" disabled>
            </label>'
        : '';

    $formAction = $isEdit ? '/admin/products/' . $p['slug'] : '/admin/products';
    $catSelected = $p['cat'] ? '' : ' selected';
    $code = h($p['code']);
    $name = h($p['name']);
    $fabric = h($p['fabric']);
    $sizes = h($p['sizes']);
    $description = h($p['description'] ?? '');
    $featuredChecked = !empty($p['featured']) ? ' checked' : '';
    $comingSoonChecked = !empty($p['comingSoon']) ? ' checked' : '';
    $imageLabel = $isEdit ? 'Yeni Görsel (opsiyonel)' : 'Görsel';
    $imageRequired = $isEdit ? '' : ' required';
    $submitLabel = $isEdit ? 'Kaydet' : 'Ürünü Ekle';

    $body = <<<HTML

    <form method="POST" action="{$formAction}" enctype="multipart/form-data" class="admin-form">
      {$csrf}
      {$slugField}
      <label>Ürün Kodu
        <input type="text" name="code" value="{$code}" required>
      </label>
      <label>Ürün Adı
        <input type="text" name="name" value="{$name}" required>
      </label>
      <label>Kategori
        <select name="cat" required>
          <option value="" disabled{$catSelected}>Seçin</option>
          {$categoryOptions}
        </select>
      </label>
      <label>Kumaş
        <input type="text" name="fabric" value="{$fabric}" required>
      </label>
      <label>Bedenler
        <input type="text" name="sizes" value="{$sizes}" required placeholder="Örn: M-L-XL-2XL">
      </label>
      <label>Ürün Açıklaması
        <textarea name="description" rows="4" placeholder="Ürün hakkında kısa bir açıklama yazın (opsiyonel)">{$description}</textarea>
      </label>
      <fieldset class="admin-color-grid">
        <legend>Renkler</legend>
        {$colorCheckboxes}
      </fieldset>
      <label class="admin-color-check">
        <input type="checkbox" name="featured"{$featuredChecked}>
        Anasayfada "Öne Çıkan Ürünler" bölümünde göster
      </label>
      <label class="admin-color-check">
        <input type="checkbox" name="comingSoon"{$comingSoonChecked}>
        Anasayfada "Yeni Çıkacak Ürünler" bölümünde göster
      </label>
      {$currentImagePreview}
      <label>{$imageLabel}
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp"{$imageRequired}>
      </label>
      <button type="submit" class="admin-btn admin-btn-primary">{$submitLabel}</button>
    </form>
    {$gallerySection}
HTML;

    return render_admin_shell($isEdit ? 'Ürünü Düzenle' : 'Yeni Ürün Ekle', 'urunler', $body, $error);
}
