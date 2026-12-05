<?php

function render_settings(?string $error = null, ?string $success = null): string {
    $csrf = csrf_field();
    $body = <<<HTML

    <form method="POST" action="/admin/settings/password" class="admin-form">
      {$csrf}
      <label>Mevcut Şifre
        <input type="password" name="currentPassword" required autocomplete="current-password">
      </label>
      <label>Yeni Şifre
        <input type="password" name="newPassword" required minlength="8" autocomplete="new-password">
      </label>
      <label>Yeni Şifre (Tekrar)
        <input type="password" name="newPasswordConfirm" required minlength="8" autocomplete="new-password">
      </label>
      <button type="submit" class="admin-btn admin-btn-primary">Şifreyi Güncelle</button>
    </form>
HTML;

    return render_admin_shell('Ayarlar', 'ayarlar', $body, $error, $success);
}
