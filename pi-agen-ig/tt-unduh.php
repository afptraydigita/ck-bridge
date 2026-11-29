<?php
/** Halaman unduh carousel untuk posting manual di TikTok (ZIP berisi JPG berurutan + caption). */
require __DIR__ . '/ig.php';
header('X-Robots-Tag: noindex');
$k = preg_replace('/[^0-9a-f\-]/', '', (string) ($_GET['k'] ?? ''));
$dir = TT_FOTO_DIR . '/' . $k;
if (!$k || strlen($k) < 20 || !is_dir($dir)) { http_response_code(404); echo 'Tidak ditemukan (berkas disimpan 7 hari).'; exit; }
$foto = glob($dir . '/*.jpg') ?: []; sort($foto);
$cap = is_file($dir . '/caption.txt') ? (string) file_get_contents($dir . '/caption.txt') : '';
if (isset($_GET['zip']) && class_exists('ZipArchive')) {
    $tmp = tempnam(sys_get_temp_dir(), 'tt');
    $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE);
    foreach ($foto as $f) $z->addFile($f, basename($f));
    if ($cap) $z->addFromString('caption.txt', $cap);
    $z->close();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="tiktok-' . $k . '.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp); @unlink($tmp); exit;
}
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);
$judul = strtok($cap, "\n") ?: $k;
?><!doctype html><html lang="id"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $e($judul) ?> — unduh untuk TikTok</title>
<style>body{font-family:system-ui,sans-serif;max-width:640px;margin:20px auto;padding:0 12px;color:#1d2b3a}a.b{background:#002a4d;color:#fff;padding:12px 16px;border-radius:8px;text-decoration:none;display:inline-block;margin:6px 0}textarea{width:100%;height:220px;font:14px system-ui}.g{display:grid;grid-template-columns:repeat(4,1fr);gap:6px}.g img{width:100%;border-radius:4px}</style>
<h2><?= $e($judul) ?></h2>
<p><?= count($foto) ?> gambar, urut sesuai carousel.</p>
<?php if (class_exists('ZipArchive')): ?><p><a class="b" href="?k=<?= $e($k) ?>&zip=1">Unduh semua (ZIP)</a></p><?php endif; ?>
<p>Caption (ketuk lalu salin):</p>
<textarea readonly onclick="this.select()"><?= $e(trim(substr($cap, strlen($judul)))) ?></textarea>
<p>Atau simpan per gambar (tekan lama → Unduh gambar):</p>
<div class="g"><?php foreach ($foto as $f): $u = TT_FOTO_URL . '/' . $k . '/' . basename($f); ?><a href="<?= $e($u) ?>" download><img src="<?= $e($u) ?>" loading="lazy"></a><?php endforeach; ?></div>
