<?php

function render_category_form(?array $category = null, ?string $error = null): string {
    $isEdit = $category !== null;
    $c = $category ?? ['key' => '', 'label' => '', 'img' => ''];

    $currentImagePreview = ($isEdit && !empty($c['img']))
        ? '<div class="admin-current-image">
        <span class="admin-current-image-wrap"><img src="/assets/img/products-v2/' . h($c['img']) . '" alt=""></span>
        <span>Mevcut görsel — değiştirmek için yeni bir dosya seçin, boş bırakırsanız aynı kalır.</span>
      </div>'
        : '';

    $formAction = $isEdit ? '/admin/categories/' . rawurlencode($c['key']) : '/admin/categories';
    $key = h($c['key']);
    $label = h($c['label']);
    $keyAttr = $isEdit ? 'disabled' : 'required';
    $imageRequired = $isEdit ? '' : ' required';
    $submitLabel = $isEdit ? 'Kaydet' : 'Kategori Ekle';
    $csrf = csrf_field();

    $body = <<<HTML

    <form method="POST" action="{$formAction}" enctype="multipart/form-data" class="admin-form">
      {$csrf}
      <label>Anahtar (URL'lerde kullanılır, değiştirilemez)
        <input type="text" name="key" value="{$key}" placeholder="orn: atlet" {$keyAttr}>
      </label>
      <label>Etiket
        <input type="text" name="label" value="{$label}" required placeholder="Örn: Atlet Modelleri">
      </label>
      <label>Kart Görseli (anasayfadaki kategori kartında gösterilir)
        {$currentImagePreview}
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp"{$imageRequired}>
      </label>
      <button type="submit" class="admin-btn admin-btn-primary">{$submitLabel}</button>
    </form>
HTML;

    return render_admin_shell($isEdit ? 'Kategoriyi Düzenle' : 'Yeni Kategori', 'kategoriler', $body, $error);
}
