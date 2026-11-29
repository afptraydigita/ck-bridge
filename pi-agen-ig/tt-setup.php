<?php
/** Halaman penyetelan TikTok PI Agen. Client key/secret diisi AFP sendiri; Claude tidak mengisi rahasia. */
require __DIR__ . '/ig.php';
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
$d = tt_muat();
$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($d['client_secret'])) {
    $key = preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['client_key'] ?? ''));
    $sec = preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['client_secret'] ?? ''));
    if (strlen($key) >= 10 && strlen($sec) >= 20) {
        $d['client_key'] = $key; $d['client_secret'] = $sec; $d['diisi'] = date('c');
        tt_simpan($d);
        $pesan = 'Tersimpan. Lanjutkan ke langkah 2.';
    } else { $pesan = 'Client key atau client secret tidak sah.'; }
}
if (isset($_GET['login']) && !empty($d['client_secret'])) { header('Location: ' . tt_url_login()); exit; }
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);
?><!doctype html><html lang="id"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>PI Agen — Sambungkan TikTok</title>
<style>body{font-family:system-ui,sans-serif;max-width:560px;margin:40px auto;padding:0 16px;color:#1d2b3a}input{width:100%;padding:10px;margin:6px 0 14px;box-sizing:border-box}button,a.b{background:#002a4d;color:#fff;border:0;padding:12px 18px;border-radius:8px;text-decoration:none;display:inline-block}.ok{color:#2e8b57}.c{background:#f3f4f6;padding:12px;border-radius:8px}</style>
<h2>PI Agen — Sambungkan TikTok @ariefpaderi</h2>
<?php if ($pesan): ?><p class="ok"><?= $e($pesan) ?></p><?php endif; ?>
<?php $d = tt_muat(); if (empty($d['client_secret'])): ?>
<p><b>Langkah 1.</b> Di <a href="https://developers.tiktok.com/app/7713437252676880405/sandbox/7713415844960864257" target="_blank">TikTok for Developers → Pragma Integra Publisher → Sandbox PI Agen</a>, bagian <b>Kredensial</b>, tekan ikon mata pada <b>Kunci klien</b> dan <b>Rahasia klien</b>, salin keduanya, lalu tempel di sini. Nilai disimpan di server, di luar folder publik, dan tidak ditampilkan lagi.</p>
<form method="post"><label>Kunci klien (Client key)</label><input name="client_key" required autocomplete="off">
<label>Rahasia klien (Client secret)</label><input name="client_secret" required type="password" autocomplete="off">
<button>Simpan</button></form>
<?php else: ?>
<p class="ok">Langkah 1 selesai.</p>
<?php if (empty($d['access_token'])): ?>
<p><b>Langkah 2.</b> Login dengan akun TikTok <b>@ariefpaderi</b> lalu setujui izin.</p>
<p><a class="b" href="?login=1">Sambungkan TikTok</a></p>
<?php else: ?>
<p class="ok"><b>Tersambung</b> sebagai @<?= $e($d['username'] ?? '') ?> (<?= $e($d['display_name'] ?? '') ?>). Token diperbarui otomatis.</p>
<p><a class="b" href="?login=1">Sambungkan ulang</a></p>
<?php endif; ?>
<?php endif; ?>
