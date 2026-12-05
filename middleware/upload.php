<?php

const UPLOAD_ALLOWED_MIME = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];
const UPLOAD_MAX_BYTES = 5 * 1024 * 1024;

// $fieldName alanında dosya yoksa: required=false ise null döner, required=true ise hata fırlatır.
// Geçersiz tür/boyutta hata fırlatır. Başarılıysa üretilen dosya adını döner (assets/img/products-v2 içine taşınmış olur).
function handle_upload(string $fieldName, bool $required): ?string {
    $file = $_FILES[$fieldName] ?? null;

    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) throw new Exception('Görsel seçmelisiniz.');
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Dosya yüklenirken bir hata oluştu.');
    }

    if ($file['size'] > UPLOAD_MAX_BYTES) {
        throw new Exception('Dosya boyutu 5MB\'ı geçemez.');
    }

    // Tarayıcının bildirdiği Content-Type kolayca sahtelenebilir (ör. bir betiği
    // "image/jpeg" olarak işaretleyip yüklemek), bu yüzden gerçek türü dosya
    // içeriğinin ilk baytlarından (magic bytes) tespit ediyoruz.
    $realMime = @mime_content_type($file['tmp_name']);
    if ($realMime === false || !isset(UPLOAD_ALLOWED_MIME[$realMime])) {
        throw new Exception('Sadece JPG, PNG veya WEBP formatında görsel yükleyebilirsiniz.');
    }
    if (@getimagesize($file['tmp_name']) === false) {
        throw new Exception('Dosya geçerli bir görsel değil.');
    }

    $ext = UPLOAD_ALLOWED_MIME[$realMime];
    $filename = 'img-' . round(microtime(true) * 1000) . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = IMG_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new Exception('Dosya kaydedilemedi.');
    }

    return $filename;
}
