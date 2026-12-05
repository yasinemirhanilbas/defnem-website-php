<?php

// Admin panelindeki tüm POST formları bu token'ı taşımalı — aksi halde bir saldırganın
// hazırladığı sahte bir sayfa, giriş yapmış admin'in tarayıcısını kullanarak (CSRF)
// admin adına ürün silme/düzenleme gibi işlemler tetikleyebilirdi.

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void {
    $token = $_POST['_csrf'] ?? '';
    if ($token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Geçersiz istek (oturum süresi dolmuş olabilir). Lütfen sayfayı yenileyip tekrar deneyin.');
    }
}
