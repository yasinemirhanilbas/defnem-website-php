<?php

function login_log_format_time(string $iso): string {
    $ts = strtotime($iso);
    if ($ts === false) return $iso;
    $months = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
    return date('d', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y H:i:s', $ts);
}

function render_login_log_list(array $entries): string {
    $rows = '';
    foreach ($entries as $e) {
        $rowClass = !empty($e['success']) ? '' : 'admin-row-inactive';
        $time = h(login_log_format_time($e['time'] ?? ''));
        $ip = h($e['ip'] ?? '');
        $username = h($e['username'] ?? '');
        $result = !empty($e['success']) ? '✅ Başarılı' : '❌ Başarısız';
        $rows .= <<<HTML
<tr class="{$rowClass}">
        <td>{$time}</td>
        <td>{$ip}</td>
        <td>{$username}</td>
        <td>{$result}</td>
      </tr>
HTML;
    }

    $rowsOrEmpty = $rows ?: '<tr><td colspan="4">Henüz kayıt yok.</td></tr>';
    $count = count($entries);
    $body = <<<HTML

    <div class="admin-toolbar">
      <span>Son {$count} giriş denemesi (en yeni üstte, en fazla 500 kayıt tutulur)</span>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Zaman</th><th>IP</th><th>Kullanıcı Adı</th><th>Sonuç</th></tr></thead>
        <tbody>{$rowsOrEmpty}</tbody>
      </table>
    </div>
HTML;

    return render_admin_shell('Giriş Kayıtları', 'giris-kayitlari', $body);
}
