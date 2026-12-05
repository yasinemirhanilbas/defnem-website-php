<?php

function render_dashboard(array $db, ?string $error = null, ?string $success = null): string {
    $csrf = csrf_field();
    $rows = '';
    foreach ($db['products'] as $p) {
        $nameEsc = h($p['name']);
        $confirmMsg = str_replace("'", "\\'", $nameEsc);
        $isActive = product_is_active($p);
        $rowClass = $isActive ? '' : ' class="admin-row-inactive"';
        $slug = $p['slug'];
        $img = h($p['img']);
        $code = h($p['code']);
        $catLabel = h(get_category_label($db, $p['cat']));
        $featuredCls = !empty($p['featured']) ? ' admin-btn-primary' : '';
        $featuredLabel = !empty($p['featured']) ? '★ Öne Çıkan' : '☆';
        $comingCls = !empty($p['comingSoon']) ? ' admin-btn-primary' : '';
        $comingLabel = !empty($p['comingSoon']) ? '⏳ Yakında' : '⏳';
        $activeCls = $isActive ? '' : ' admin-btn-danger';
        $activeLabel = $isActive ? 'Yayında' : 'Gizli';

        $rows .= <<<HTML
<tr{$rowClass}>
        <td><span class="admin-thumb-wrap"><img class="admin-thumb" src="/assets/img/products-v2/{$img}" alt=""></span></td>
        <td>{$code}</td>
        <td>{$nameEsc}</td>
        <td>{$catLabel}</td>
        <td>
          <form method="POST" action="/admin/products/{$slug}/toggle-featured">
            {$csrf}
            <button type="submit" class="admin-btn admin-btn-sm{$featuredCls}" title="Anasayfada öne çıkar">{$featuredLabel}</button>
          </form>
        </td>
        <td>
          <form method="POST" action="/admin/products/{$slug}/toggle-coming-soon">
            {$csrf}
            <button type="submit" class="admin-btn admin-btn-sm{$comingCls}" title="Anasayfada Yeni Çıkacak Ürünler'de göster">{$comingLabel}</button>
          </form>
        </td>
        <td>
          <form method="POST" action="/admin/products/{$slug}/toggle-active">
            {$csrf}
            <button type="submit" class="admin-btn admin-btn-sm{$activeCls}" title="Sitede göster/gizle">{$activeLabel}</button>
          </form>
        </td>
        <td><div class="admin-row-actions">
          <a href="/admin/products/{$slug}/edit" class="admin-btn admin-btn-sm">Düzenle</a>
          <form method="POST" action="/admin/products/{$slug}/delete" onsubmit="return confirm('{$confirmMsg} silinsin mi?');">
            {$csrf}
            <button type="submit" class="admin-btn admin-btn-sm admin-btn-danger">Sil</button>
          </form>
        </div></td>
      </tr>
HTML;
    }

    $count = count($db['products']);
    $body = <<<HTML

    <div class="admin-toolbar">
      <span>{$count} ürün</span>
      <div class="admin-row-actions">
        <a href="/admin/images/backup" class="admin-btn">Tüm Görselleri Yedekle</a>
        <a href="/admin/products/new" class="admin-btn admin-btn-primary">Yeni Ürün Ekle</a>
      </div>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th></th><th>Kod</th><th>Ad</th><th>Kategori</th><th>Öne Çıkan</th><th>Yeni Çıkacak</th><th>Durum</th><th></th></tr>
        </thead>
        <tbody>{$rows}</tbody>
      </table>
    </div>
HTML;

    return render_admin_shell('Ürünler', 'urunler', $body, $error, $success);
}
