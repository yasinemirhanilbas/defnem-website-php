<?php

function render_login(?string $error = null): string {
    $head = render_admin_head('Giriş');
    $banner = $error ? '<div class="admin-banner admin-banner-error">' . h($error) . '</div>' : '';
    $csrf = csrf_field();

    return <<<HTML
<!DOCTYPE html>
<html lang="tr">
<head>
{$head}
</head>
<body class="admin-body admin-login-body">
  <form method="POST" action="/admin/login" class="admin-login-card">
    {$csrf}
    <h1>Defnem Yönetim Paneli</h1>
    {$banner}
    <label>Kullanıcı Adı
      <input type="text" name="username" autocomplete="username" required autofocus>
    </label>
    <label>Şifre
      <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <button type="submit" class="admin-btn admin-btn-primary">Giriş Yap</button>
  </form>
</body>
</html>
HTML;
}
