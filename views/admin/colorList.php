<?php

function render_color_list(array $db, ?string $error = null, ?string $success = null): string {
    $csrf = csrf_field();
    $rows = '';
    foreach ($db['colors'] as $key => $col) {
        $labelEsc = h($col['label']);
        $confirmMsg = str_replace("'", "\\'", $labelEsc);
        $keyEnc = rawurlencode($key);
        $keyEsc = h($key);
        $hex = h($col['hex']);
        $rows .= <<<HTML
<tr>
        <td><span class="color-dot" style="background:{$hex}"></span></td>
        <td>{$keyEsc}</td>
        <td>{$labelEsc}</td>
        <td>{$hex}</td>
        <td><div class="admin-row-actions">
          <a href="/admin/colors/{$keyEnc}/edit" class="admin-btn admin-btn-sm">Düzenle</a>
          <form method="POST" action="/admin/colors/{$keyEnc}/delete" onsubmit="return confirm('{$confirmMsg} silinsin mi?');">
            {$csrf}
            <button type="submit" class="admin-btn admin-btn-sm admin-btn-danger">Sil</button>
          </form>
        </div></td>
      </tr>
HTML;
    }

    $count = count($db['colors']);
    $body = <<<HTML

    <div class="admin-toolbar">
      <span>{$count} renk</span>
      <a href="/admin/colors/new" class="admin-btn admin-btn-primary">Yeni Renk</a>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th></th><th>Anahtar</th><th>Etiket</th><th>Hex</th><th></th></tr></thead>
        <tbody>{$rows}</tbody>
      </table>
    </div>
HTML;

    return render_admin_shell('Renkler', 'renkler', $body, $error, $success);
}
