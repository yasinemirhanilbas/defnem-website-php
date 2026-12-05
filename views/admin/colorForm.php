<?php

function render_color_form(?string $colorKey = null, ?array $color = null, ?string $error = null): string {
    $isEdit = $colorKey !== null;
    $c = $color ?? ['label' => '', 'hex' => '#cccccc'];

    $formAction = $isEdit ? '/admin/colors/' . rawurlencode($colorKey) : '/admin/colors';
    $keyVal = h($colorKey ?? '');
    $label = h($c['label']);
    $hex = h($c['hex']);
    $keyAttr = $isEdit ? 'disabled' : 'required';
    $submitLabel = $isEdit ? 'Kaydet' : 'Renk Ekle';
    $csrf = csrf_field();

    $body = <<<HTML

    <form method="POST" action="{$formAction}" class="admin-form">
      {$csrf}
      <label>Anahtar (değiştirilemez)
        <input type="text" name="key" value="{$keyVal}" placeholder="orn: acik-yesil" {$keyAttr}>
      </label>
      <label>Etiket
        <input type="text" name="label" value="{$label}" required placeholder="Örn: Açık Yeşil">
      </label>
      <label>Renk
        <input type="color" name="hex" value="{$hex}">
      </label>
      <button type="submit" class="admin-btn admin-btn-primary">{$submitLabel}</button>
    </form>
HTML;

    return render_admin_shell($isEdit ? 'Rengi Düzenle' : 'Yeni Renk', 'renkler', $body, $error);
}
