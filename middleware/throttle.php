<?php

// Node sürümündeki in-memory Map, süreç yeniden başlayınca sıfırlanıyordu; PHP'de
// istekler arası paylaşılan bellek olmadığı için eşdeğerini data/throttle.json + flock
// ile dosya tabanlı tutuyoruz. Aynı limitler: 15 dakikalık pencere, 10 deneme.

const LOGIN_THROTTLE_WINDOW_MS = 15 * 60 * 1000;
const LOGIN_THROTTLE_MAX_ATTEMPTS = 10;

function throttle_path(): string {
    return DATA_DIR . '/throttle.json';
}

function throttle_now_ms(): float {
    return round(microtime(true) * 1000);
}

// null döner => geçebilir. String döner => 429 ile gösterilecek hata mesajı.
function login_throttle_check(string $ip): ?string {
    $fp = fopen(throttle_path(), 'c+');
    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $data = $raw ? json_decode($raw, true) : [];
    if (!is_array($data)) $data = [];

    $now = throttle_now_ms();
    $entry = $data[$ip] ?? null;
    $blocked = null;

    if (!$entry || ($now - $entry['firstAttemptAt']) > LOGIN_THROTTLE_WINDOW_MS) {
        $data[$ip] = ['count' => 1, 'firstAttemptAt' => $now];
    } elseif ($entry['count'] >= LOGIN_THROTTLE_MAX_ATTEMPTS) {
        $blocked = 'Çok fazla başarısız deneme yapıldı. 15 dakika sonra tekrar deneyin.';
    } else {
        $data[$ip]['count'] = $entry['count'] + 1;
    }

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data));
    flock($fp, LOCK_UN);
    fclose($fp);

    return $blocked;
}

function login_throttle_reset(string $ip): void {
    $fp = fopen(throttle_path(), 'c+');
    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $data = $raw ? json_decode($raw, true) : [];
    if (!is_array($data)) $data = [];
    unset($data[$ip]);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data));
    flock($fp, LOCK_UN);
    fclose($fp);
}
