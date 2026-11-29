<?php
/** Pragma Integra Publisher — dasbor internal: masuk dengan TikTok (Login Kit), lalu kirim carousel
 *  edukasi Pragma Integra ke kotak masuk TikTok pemilik akun sebagai DRAF (Content Posting API, MEDIA_UPLOAD).
 *  Pemilik menyelesaikan dan menerbitkan sendiri di aplikasi TikTok. */
require __DIR__ . '/ig.php';
session_start();
header('X-Robots-Tag: noindex');
$d = tt_muat();
if (isset($_GET['keluar'])) { session_destroy(); header('Location: tt-studio.php'); exit; }
if (isset($_GET['login'])) { $_SESSION['tt_ke_studio'] = 1; header('Location: ' . tt_url_login()); exit; }
$masuk = !empty($_SESSION['tt_open_id']) && !empty($d['open_id']) && hash_equals((string) $d['open_id'], (string) $_SESSION['tt_open_id']);
if ($masuk && empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$pesan = null;
if ($masuk && $_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
    $k = preg_replace('/[^0-9a-f\-]/', '', (string) ($_POST['k'] ?? ''));
    $dir = TT_FOTO_DIR . '/' . $k;
    if ($k && is_dir($dir)) {
        $foto = glob($dir . '/*.jpg') ?: []; sort($foto);
        $cap = is_file($dir . '/caption.txt') ? (string) file_get_contents($dir . '/caption.txt') : '';
        $judul = trim(strtok($cap, "\n")); $desk = trim(substr($cap, strlen($judul)));
        $pub = array_map(fn($f) => TT_FOTO_URL . '/' . $k . '/' . basename($f), $foto);
        try {
            $r = tt_kirim_draf($pub, $judul, $desk);
            if (!empty($r['publish_id'])) { sleep(3); $st = tt_status_kiriman($r['publish_id']); $r['status'] = $st['data']['status'] ?? null; }
            $pesan = $r;
        } catch (Throwable $e) { $pesan = ['ok' => false, 'kode_galat' => $e->getMessage()]; }
    }
}
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);
$paket = [];
if ($masuk) {
    foreach (glob(TT_FOTO_DIR . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
        $k = basename($dir); $foto = glob($dir . '/*.jpg') ?: []; sort($foto);
        if (!$foto || !is_file($dir . '/caption.txt')) continue;
        $paket[] = ['k' => $k, 'judul' => trim(strtok((string) file_get_contents($dir . '/caption.txt'), "\n")), 'n' => count($foto),
            'sampul' => TT_FOTO_URL . '/' . $k . '/' . basename($foto[0]), 't' => filemtime($dir)];
    }
    usort($paket, fn($a, $b) => $b['t'] <=> $a['t']);
}
?><!doctype html><html lang="id"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pragma Integra Publisher</title>
<style>body{font-family:system-ui,sans-serif;margin:0;background:#f4f6f9;color:#1d2b3a}header{background:#002a4d;color:#fff;padding:16px 24px;display:flex;align-items:center;justify-content:space-between}header b{font-size:18px}.w{max-width:980px;margin:24px auto;padding:0 16px}.btn{background:#fe2c55;color:#fff;border:0;padding:10px 16px;border-radius:8px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}.btn.g{background:#002a4d}.card{background:#fff;border-radius:12px;padding:16px;box-shadow:0 1px 3px rgba(0,0,0,.08)}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px}.grid img{width:100%;border-radius:8px;aspect-ratio:4/5;object-fit:cover}.ok{background:#e7f6ee;border-left:4px solid #2e8b57}.err{background:#fdecec;border-left:4px solid #c0392b}.u{display:flex;align-items:center;gap:10px}.u img{width:36px;height:36px;border-radius:50%}small{color:#667}</style>
<header><b>Pragma Integra Publisher</b>
<?php if ($masuk): ?><span class="u"><?php if (!empty($d['avatar_url'])): ?><img src="<?= $e($d['avatar_url']) ?>" alt=""><?php endif; ?><?= $e($d['display_name'] ?? 'TikTok') ?> · <a href="?keluar=1" style="color:#fff">Keluar</a></span><?php endif; ?>
</header>
<div class="w">
<?php if (!$masuk): ?>
<div class="card"><h2>Kirim carousel edukasi Pragma Integra ke TikTok Anda</h2>
<p>Alat internal Firma Hukum Pragma Integra. Masuk dengan akun TikTok firma, pilih carousel yang sudah disiapkan, lalu kirim ke kotak masuk TikTok Anda sebagai draf. Anda menyelesaikan, menambah musik, dan menerbitkan sendiri di aplikasi TikTok. Alat ini tidak pernah menerbitkan atas nama Anda.</p>
<p><a class="btn" href="?login=1">Lanjutkan dengan TikTok</a></p>
<small>Data yang dipakai: ID terbuka, nama tampilan, dan avatar (user.info.basic) untuk menampilkan akun yang masuk; izin video.upload untuk mengirim draf. <a href="tt-privasi.php">Kebijakan Privasi</a> · <a href="tt-ketentuan.php">Ketentuan Layanan</a></small></div>
<?php else: ?>
<?php if ($pesan): ?><div class="card <?= !empty($pesan['ok']) ? 'ok' : 'err' ?>" style="margin-bottom:16px">
<?php if (!empty($pesan['ok'])): ?><b>Terkirim ke kotak masuk TikTok.</b> Buka aplikasi TikTok → Kotak masuk → notifikasi dari Pragma Integra Publisher untuk menyelesaikan dan menerbitkan. <small>publish_id: <?= $e($pesan['publish_id']) ?> · status: <?= $e($pesan['status'] ?? '-') ?></small>
<?php else: ?><b>Gagal mengirim:</b> <?= $e($pesan['kode_galat'] ?? '') ?><?php endif; ?></div><?php endif; ?>
<h2>Carousel siap kirim</h2>
<div class="grid"><?php foreach ($paket as $p): ?><div class="card"><img src="<?= $e($p['sampul']) ?>" alt=""><p><b><?= $e($p['judul']) ?></b><br><small><?= $p['n'] ?> slide</small></p>
<form method="post"><input type="hidden" name="csrf" value="<?= $e($_SESSION['csrf']) ?>"><input type="hidden" name="k" value="<?= $e($p['k']) ?>"><button class="btn">Kirim ke TikTok sebagai draf</button></form></div><?php endforeach; ?></div>
<?php endif; ?>
</div>
