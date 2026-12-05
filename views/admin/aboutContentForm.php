<?php

function render_about_content_form(array $about, ?string $error = null, ?string $success = null): string {
    $v = [];
    foreach ($about as $k => $val) $v[$k] = h($val);
    $csrf = csrf_field();

    $body = <<<HTML

    <form method="POST" action="/admin/content/about" class="admin-form admin-form-wide">
      {$csrf}
      <fieldset class="admin-form-section">
        <legend>Sayfanın en üstü — atölye fotoğrafının yanındaki giriş metni</legend>
        <label>Başlığın üstündeki küçük yazı (örn: "2017'den beri")
          <input type="text" name="introEyebrow" value="{$v['introEyebrow']}" required>
        </label>
        <label>Giriş başlığı
          <input type="text" name="introTitle" value="{$v['introTitle']}" required>
        </label>
        <label>Giriş açıklama metni
          <textarea name="introText" rows="3" required>{$v['introText']}</textarea>
        </label>
      </fieldset>

      <fieldset class="admin-form-section">
        <legend>Giriş bölümünün altındaki gri arka planlı uzun hikaye metni</legend>
        <label>Paragraflar (her paragrafı ayırmak için aralarına boş bir satır bırakın)
          <textarea name="bodyText" rows="10" required>{$v['bodyText']}</textarea>
        </label>
      </fieldset>

      <fieldset class="admin-form-section">
        <legend>"Neden Biz — Defnem İç Giyim Farkı" bölümü — yan yana 3 kart</legend>
        <label>1. kart başlığı (örn: Kaliteli Kumaş)
          <input type="text" name="feature1Title" value="{$v['feature1Title']}" required>
        </label>
        <label>1. kart metni
          <input type="text" name="feature1Text" value="{$v['feature1Text']}" required>
        </label>
        <label>2. kart başlığı (örn: Uzman Ekip)
          <input type="text" name="feature2Title" value="{$v['feature2Title']}" required>
        </label>
        <label>2. kart metni
          <input type="text" name="feature2Text" value="{$v['feature2Text']}" required>
        </label>
        <label>3. kart başlığı (örn: Müşteri Odaklılık)
          <input type="text" name="feature3Title" value="{$v['feature3Title']}" required>
        </label>
        <label>3. kart metni
          <input type="text" name="feature3Text" value="{$v['feature3Text']}" required>
        </label>
      </fieldset>

      <fieldset class="admin-form-section">
        <legend>Sayfanın en altındaki koyu renkli çağrı bandı ("Hemen Arayın" butonlu)</legend>
        <label>Bandın başlığı
          <input type="text" name="ctaTitle" value="{$v['ctaTitle']}" required>
        </label>
        <label>Bandın açıklama metni
          <textarea name="ctaText" rows="2" required>{$v['ctaText']}</textarea>
        </label>
      </fieldset>

      <button type="submit" class="admin-btn admin-btn-primary">Kaydet</button>
    </form>
HTML;

    return render_admin_shell('Hakkımızda İçeriği', 'hakkimizda-icerik', $body, $error, $success);
}
