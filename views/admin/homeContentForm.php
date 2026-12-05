<?php

function render_home_content_form(array $home, ?string $error = null, ?string $success = null): string {
    $v = [];
    foreach ($home as $k => $val) $v[$k] = h($val);
    $csrf = csrf_field();

    $body = <<<HTML

    <form method="POST" action="/admin/content/home" class="admin-form admin-form-wide">
      {$csrf}
      <fieldset class="admin-form-section">
        <legend>Sayfanın en üstü — büyük başlık ve video bölümü</legend>
        <label>Başlığın üstündeki küçük yazı (örn: "2017'den beri güvenle")
          <input type="text" name="heroEyebrow" value="{$v['heroEyebrow']}" required>
        </label>
        <label>Büyük ana başlık
          <input type="text" name="heroTitle" value="{$v['heroTitle']}" required>
        </label>
        <label>Ana başlığın altındaki açıklama paragrafı
          <textarea name="heroLead" rows="3" required>{$v['heroLead']}</textarea>
        </label>
        <label>"Ürünleri İncele" butonunun altındaki 1. sayı kutusu — sayı (örn: 2017)
          <input type="text" name="heroStat1Value" value="{$v['heroStat1Value']}" required>
        </label>
        <label>1. sayı kutusu — alt yazısı (örn: Kuruluş Yılı)
          <input type="text" name="heroStat1Label" value="{$v['heroStat1Label']}" required>
        </label>
        <label>2. sayı kutusu — sayı (örn: 44+)
          <input type="text" name="heroStat2Value" value="{$v['heroStat2Value']}" required>
        </label>
        <label>2. sayı kutusu — alt yazısı (örn: Aktif Model)
          <input type="text" name="heroStat2Label" value="{$v['heroStat2Label']}" required>
        </label>
        <label>3. sayı kutusu — sayı (örn: %100)
          <input type="text" name="heroStat3Value" value="{$v['heroStat3Value']}" required>
        </label>
        <label>3. sayı kutusu — alt yazısı (örn: Yerli Üretim)
          <input type="text" name="heroStat3Label" value="{$v['heroStat3Label']}" required>
        </label>
      </fieldset>

      <fieldset class="admin-form-section">
        <legend>"Hikayemiz" bölümü — Öne Çıkan Ürünler'in hemen altında, fotoğrafın yanındaki metin</legend>
        <label>Başlığın üstündeki küçük yazı (örn: "Hikayemiz")
          <input type="text" name="storyEyebrow" value="{$v['storyEyebrow']}" required>
        </label>
        <label>Bu bölümün başlığı
          <input type="text" name="storyTitle" value="{$v['storyTitle']}" required>
        </label>
        <label>Bu bölümün açıklama metni
          <textarea name="storyText" rows="4" required>{$v['storyText']}</textarea>
        </label>
      </fieldset>

      <fieldset class="admin-form-section">
        <legend>"Hikayemiz" bölümünün altındaki pembe/renkli 4'lü sayı şeridi</legend>
        <label>1. kutu — sayı (örn: 2017)
          <input type="text" name="infoStat1Value" value="{$v['infoStat1Value']}" required>
        </label>
        <label>1. kutu — alt yazısı (örn: Kuruluş)
          <input type="text" name="infoStat1Label" value="{$v['infoStat1Label']}" required>
        </label>
        <label>2. kutu — sayı (örn: 44+)
          <input type="text" name="infoStat2Value" value="{$v['infoStat2Value']}" required>
        </label>
        <label>2. kutu — alt yazısı (örn: Ürün Modeli)
          <input type="text" name="infoStat2Label" value="{$v['infoStat2Label']}" required>
        </label>
        <label>3. kutu — sayı (örn: 7)
          <input type="text" name="infoStat3Value" value="{$v['infoStat3Value']}" required>
        </label>
        <label>3. kutu — alt yazısı (örn: Kategori)
          <input type="text" name="infoStat3Label" value="{$v['infoStat3Label']}" required>
        </label>
        <label>4. kutu — sayı/değer (örn: İstanbul)
          <input type="text" name="infoStat4Value" value="{$v['infoStat4Value']}" required>
        </label>
        <label>4. kutu — alt yazısı (örn: Merkez)
          <input type="text" name="infoStat4Label" value="{$v['infoStat4Label']}" required>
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

      <p style="font-size:13px;color:#888;margin:0;">"Öne Çıkan Ürünler" bölümü buradan değil, Ürünler listesindeki "Öne Çıkan" işaretinden otomatik oluşur.</p>
      <button type="submit" class="admin-btn admin-btn-primary">Kaydet</button>
    </form>
HTML;

    return render_admin_shell('Anasayfa İçeriği', 'anasayfa-icerik', $body, $error, $success);
}
