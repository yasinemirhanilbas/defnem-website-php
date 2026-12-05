<?php

const BACKUP_KEEP_DAYS = 30;

function backup_dir(): string {
    return DATA_DIR . '/backups';
}

function backup_ensure_dir(): void {
    $dir = backup_dir();
    if (!is_dir($dir)) mkdir($dir, 0755, true);
}

function backup_today_stamp(): string {
    return date('Y-m-d');
}

// Değişiklikten hemen önceki hâli günde bir kez yedekler — aynı gün içindeki
// sonraki değişiklikler o günün yedeğini ezmez, bir sonraki gün yeni dosya açılır.
function backup_before_write(string $sourcePath, string $label): void {
    if (!is_file($sourcePath)) return;
    backup_ensure_dir();
    $destPath = backup_dir() . "/{$label}-" . backup_today_stamp() . '.json';
    if (is_file($destPath)) return;
    copy($sourcePath, $destPath);
    backup_prune_old($label);
}

function backup_prune_old(string $label): void {
    $cutoff = time() - BACKUP_KEEP_DAYS * 24 * 60 * 60;
    foreach (glob(backup_dir() . "/{$label}-*.json") ?: [] as $filePath) {
        if (filemtime($filePath) < $cutoff) unlink($filePath);
    }
}
