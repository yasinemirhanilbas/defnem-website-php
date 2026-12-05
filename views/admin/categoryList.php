<?php

function render_category_list(array $db, ?string $error = null, ?string $success = null): string {
    $csrf = csrf_field();
    $rows = '';
    foreach ($db['categories'] as $c) {
        $labelEsc = h($c['label']);
        $confirmMsg = str_replace("'", "\\'", $labelEsc);
        $thumb = $c['img']
            ? '<span class="admin-thumb-wrap"><img class="admin-thumb" src="/assets/img/products-v2/' . h($c['img']) . '" alt=""></span>'
            : '—';
        $keyEnc = rawurlencode($c['key']);
        $keyEsc = h($c['key']);
        $rows .= <<<HTML
<tr>
        <td>{$thumb}</td>
        <td>{$keyEsc}</td>
        <td>{$labelEsc}</td>
        <td><div class="admin-row-actions">
          <a href="/admin/categories/{$keyEnc}/edit" class="admin-btn admin-btn-sm">Düzenle</a>
          <form method="POST" action="/admin/categories/{$keyEnc}/delete" onsubmit="return confirm('{$confirmMsg} silinsin mi?');">
            {$csrf}
            <button type="submit" class="admin-btn admin-btn-sm admin-btn-danger">Sil</button>
          </form>
        </div></td>
      </tr>
HTML;
    }

    $count = count($db['categories']);
    $body = <<<HTML

    <div class="admin-toolbar">
      <span>{$count} kategori</span>
      <a href="/admin/categories/new" class="admin-btn admin-btn-primary">Yeni Kategori</a>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Görsel</th><th>Anahtar</th><th>Etiket</th><th></th></tr></thead>
        <tbody>{$rows}</tbody>
      </table>
    </div>
HTML;

    return render_admin_shell('Kategoriler', 'kategoriler', $body, $error, $success);
}
