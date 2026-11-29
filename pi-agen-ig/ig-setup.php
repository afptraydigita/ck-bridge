<?php
/** Halaman penyetelan Instagram PI Agen. Diisi AFP sendiri; Claude tidak mengisi rahasia. */
require __DIR__ . '/ig.php';
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
$d = ig_muat();
$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($d['app_secret'])) {
    $sec = preg_replace('/[^a-f0-9]/i', '', (string) ($_POST['app_secret'] ?? ''));
    if (strlen($sec) >= 20) {
        $d['app_secret'] = $sec; $d['diisi'] = date('c');
        ig_simpan($d);
        $pesan = 'Tersimpan. Lanjutkan ke langkah 2.';
    } else { $pesan = 'App Secret tidak sah.'; }
}
if (isset($_GET['login']) && !empty($d['app_secret'])) {
    header('Location: ' . ig_url_login()); exit;
}
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);
?><!doctype html><html lang="id"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>PI Agen — Sambungkan Instagram</title>
<style>body{font-family:system-ui,sans-serif;max-width:560px;margin:40px auto;padding:0 16px;color:#1d2b3a}input{width:100%;padding:10px;margin:6px 0 14px;box-sizing:border-box}button,a.b{background:#002a4d;color:#fff;border:0;padding:12px 18px;border-radius:8px;text-decoration:none;display:inline-block}.ok{color:#2e8b57}.c{background:#f3f4f6;padding:12px;border-radius:8px}</style>
<h2>PI Agen — Sambungkan Instagram @pragmaintegra</h2>
<?php if ($pesan): ?><p class="ok"><?= $e($pesan) ?></p><?php endif; ?>
<?php $d = ig_muat(); if (empty($d['app_secret'])): ?>
<p><b>Langkah 1.</b> Buka <a href="https://developers.facebook.com/apps/<?= IG_APP_ID ?>/settings/basic/" target="_blank">Pengaturan aplikasi → Dasar</a> aplikasi <b>Pragma Integra Publisher</b>, tekan <i>Tampilkan</i> pada <b>Kunci Rahasia Aplikasi</b>, salin, lalu tempel di sini. Nilai disimpan di server, di luar folder publik, dan tidak ditampilkan lagi.</p>
<form method="post"><label>Kunci Rahasia Aplikasi (App Secret)</label><input name="app_secret" required type="password" autocomplete="off">
<button>Simpan</button></form>
<?php else: ?>
<p class="ok">Langkah 1 selesai (aplikasi <?= IG_APP_ID ?>).</p>
<?php if (empty($d['token'])): ?>
<p><b>Langkah 2.</b> Login dengan Facebook Arief Paderi, pilih portofolio <b>Pragma Integra</b> dan akun Instagram <b>@pragmaintegra</b>, lalu setujui.</p>
<p><a class="b" href="?login=1">Sambungkan Instagram</a></p>
<?php else: ?>
<p class="ok"><b>Tersambung</b> sebagai @<?= $e($d['username'] ?? '') ?> (<?= $e($d['account_type'] ?? '') ?>). Token pengguna-sistem, tidak kedaluwarsa.</p>
<p><a class="b" href="?login=1">Sambungkan ulang</a></p>
<?php endif; ?>
<p class="c">Redirect URI yang harus didaftarkan di Meta: <code><?= $e(IG_REDIRECT) ?></code></p>
<?php endif; ?>
