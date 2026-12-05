<?php

function render_contact_content_form(array $contact, ?string $error = null, ?string $success = null): string {
    $v = [];
    foreach ($contact as $k => $val) $v[$k] = h($val);
    // Eski kayıtlarda bu alanlar olmayabilir.
    $v['whatsapp'] = $v['whatsapp'] ?? h($contact['phone'] ?? '');
    $v['phone2'] = $v['phone2'] ?? '';
    $csrf = csrf_field();

    $body = <<<HTML

    <form method="POST" action="/admin/content/contact" class="admin-form">
      {$csrf}
      <label>WhatsApp (sadece rakam, başında 0 ile, örn: 05323644258)
        <input type="text" name="whatsapp" value="{$v['whatsapp']}" required pattern="0[0-9]{10}" placeholder="05323644258">
      </label>
      <label>Telefon (sadece rakam, başında 0 ile, örn: 05321784058)
        <input type="text" name="phone" value="{$v['phone']}" required pattern="0[0-9]{10}" placeholder="05321784058">
      </label>
      <label>İkinci Telefon (isteğe bağlı — boş bırakılırsa gösterilmez)
        <input type="text" name="phone2" value="{$v['phone2']}" pattern="0[0-9]{10}" placeholder="05324903258">
      </label>
      <label>E-posta
        <input type="text" name="email" value="{$v['email']}" required>
      </label>
      <label>Merkez Adres
        <textarea name="addressMain" rows="2" required>{$v['addressMain']}</textarea>
      </label>
      <label>Şube Adres
        <textarea name="addressBranch" rows="2" required>{$v['addressBranch']}</textarea>
      </label>
      <label>Çalışma Saatleri — Pazartesi–Cuma
        <input type="text" name="hoursWeekday" value="{$v['hoursWeekday']}" required>
      </label>
      <label>Çalışma Saatleri — Cumartesi
        <input type="text" name="hoursSaturday" value="{$v['hoursSaturday']}" required>
      </label>
      <label>Çalışma Saatleri — Pazar
        <input type="text" name="hoursSunday" value="{$v['hoursSunday']}" required>
      </label>
      <label>Facebook Adresi
        <input type="text" name="facebook" value="{$v['facebook']}" required>
      </label>
      <label>Instagram Adresi
        <input type="text" name="instagram" value="{$v['instagram']}" required>
      </label>
      <button type="submit" class="admin-btn admin-btn-primary">Kaydet</button>
    </form>
HTML;

    return render_admin_shell('İletişim Bilgileri', 'iletisim-icerik', $body, $error, $success);
}
