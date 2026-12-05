<?php

function content_path(): string {
    return DATA_DIR . '/content.json';
}

function &content_cache_ref(): array {
    static $content = null;
    if ($content === null) {
        $content = json_decode(file_get_contents(content_path()), true);
    }
    return $content;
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
