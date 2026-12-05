<?php

const LOGIN_LOG_MAX_ENTRIES = 500;

function login_log_path(): string {
    return DATA_DIR . '/login-log.jsonl';
}

function log_attempt(string $ip, string $username, bool $success): void {
    $entry = [
        'time' => gmdate('Y-m-d\TH:i:s.v\Z'),
        'ip' => $ip,
        'username' => $username,
        'success' => $success,
    ];
    file_put_contents(login_log_path(), json_encode($entry, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
    login_log_trim_if_needed();
}

// Dosya sınırı aşınca en eski kayıtları atıp baştan yazar — sınırsız büyümesin diye.
function login_log_trim_if_needed(): void {
    $path = login_log_path();
    if (!is_file($path)) return;
    $lines = array_values(array_filter(explode("\n", file_get_contents($path)), fn($l) => $l !== ''));
    if (count($lines) > LOGIN_LOG_MAX_ENTRIES) {
        $kept = array_slice($lines, -LOGIN_LOG_MAX_ENTRIES);
        file_put_contents($path, implode("\n", $kept) . "\n", LOCK_EX);
    }
}

function login_log_read_recent(int $limit = 50): array {
    $path = login_log_path();
    if (!is_file($path)) return [];
    $lines = array_values(array_filter(explode("\n", file_get_contents($path)), fn($l) => $l !== ''));
    $recent = array_reverse(array_slice($lines, -$limit));
    $out = [];
    foreach ($recent as $line) {
        $decoded = json_decode($line, true);
        if ($decoded !== null) $out[] = $decoded;
    }
    return $out;
}
