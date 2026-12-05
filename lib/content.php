<?php

function content_path(): string {
    return DATA_DIR . '/content.json';
}

function &content_cache_ref(): array {
    static $content = null;
    if ($content === null) {
        $raw = @file_get_contents(content_path());
        $decoded = $raw === false ? null : json_decode($raw, true);
        if (!is_array($decoded) && is_file(content_path())) {
            error_log('defnem: content.json okunamadi veya bozuk');
        }
        $content = is_array($decoded) ? $decoded : [];
        migrate_contact_2026($content);
    }
    return $content;
}

// Dosyayı önce geçici dosyaya yazıp yeniden adlandırır: yarım yazılmış content.json oluşmaz.
function content_write_atomic(array $content): bool {
    $json = json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return false;
    $tmp = content_path() . '.tmp' . getmypid();
    if (file_put_contents($tmp, $json . "
", LOCK_EX) === false) { @unlink($tmp); return false; }
    if (!rename($tmp, content_path())) { @unlink($tmp); return false; }
    return true;
}

// Tek seferlik: canlı sitedeki iletişim verisini yeni yapıya taşır (WhatsApp ayrı numara, iki telefon,
// tek şube). Kilit altında, dosya yeniden okunarak çalışır; yedek ve yazma başarısız olursa hiçbir şey
// değişmez (bir sonraki istekte yeniden denenir). İşaret anahtarı yazıldıktan sonra bir daha çalışmaz,
// admin panelinden yapılan değişiklikler ezilmez.
function migrate_contact_2026(array &$content): void {
    if (!empty($content['migrations']['contact2026']) || !isset($content['contact'])) return;
    $lock = @fopen(DATA_DIR . '/.migrate.lock', 'c');
    // Engelleyici olmayan kilit: başka bir istek taşıma yapıyorsa bu istek beklemeden devam eder.
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { if ($lock) fclose($lock); return; }
    try {
        $fresh = json_decode((string) @file_get_contents(content_path()), true);
        if (!is_array($fresh) || !isset($fresh['contact'])) return;
        if (!empty($fresh['migrations']['contact2026'])) { $content = $fresh; return; }
        $c = &$fresh['contact'];
        $c['whatsapp'] = '05323644258';
        $c['phone'] = '05321784058';
        $c['phone2'] = '05324903258';
        $c['addressBranch'] = 'Sururi, Yeşildirek Bakkal Sokak No:6, 34120 Fatih/İstanbul';
        unset($c['addressBranch2']);
        unset($c);
        $fresh['migrations']['contact2026'] = true;
        if (!function_exists('backup_before_write')) return;
        backup_before_write(content_path(), 'content');
        if (content_write_atomic($fresh)) $content = $fresh;
        else error_log('defnem: iletisim tasimasi yazilamadi (data/ izinlerini kontrol edin)');
    } catch (Throwable $e) {
        error_log('defnem: iletisim tasimasi hatasi: ' . $e->getMessage());
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function get_content(): array {
    return content_cache_ref();
}

function content_persist(array $content): void {
    backup_before_write(content_path(), 'content');
    $json = json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    file_put_contents(content_path(), $json . "\n");
    $ref = &content_cache_ref();
    $ref = $content;
}

function update_contact(array $fields): array {
    $content = get_content();
    $content['contact'] = array_merge($content['contact'], $fields);
    unset($content['contact']['addressBranch2']); // eski ikinci şube alanı artık yok
    content_persist($content);
    return $content['contact'];
}

function update_home(array $fields): array {
    $content = get_content();
    $content['home'] = array_merge($content['home'], $fields);
    content_persist($content);
    return $content['home'];
}

function update_about(array $fields): array {
    $content = get_content();
    $content['about'] = array_merge($content['about'], $fields);
    content_persist($content);
    return $content['about'];
}

function format_phone(string $phone): string {
    return preg_replace('/^(\d{4})(\d{3})(\d{2})(\d{2})$/', '$1 $2 $3 $4', $phone);
}

function wa_link(string $phone): string {
    return 'https://wa.me/90' . preg_replace('/^0/', '', $phone);
}

// WhatsApp numarası ayrı tutulur; eski kayıtlarda yoksa ana telefona düşer.
function contact_whatsapp(array $contact): string {
    return $contact['whatsapp'] ?? $contact['phone'];
}

// Boş olmayan telefon numaraları (ikinci telefon isteğe bağlıdır).
function contact_phones(array $contact): array {
    return array_values(array_filter([$contact['phone'] ?? '', $contact['phone2'] ?? '']));
}
