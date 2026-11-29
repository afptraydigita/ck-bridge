<?php
// Sekali pakai: kirim ulang draf konten 6 (28 Nov) dari gambar yang sudah ada di server.
require __DIR__ . '/ig.php';
header('Content-Type: application/json');
date_default_timezone_set('Asia/Jakarta');
if (isset($_GET['hapus'])) { @unlink(__FILE__); echo '{"hapus":true}'; exit; }
$q = tt_antrean_muat(); $b = null;
foreach ($q as $x) if ($x['kode'] === '20261129-143922-d8fa71') $b = $x;
if (!$b) { echo '{"galat":"butir tidak ada"}'; exit; }
$r = tt_kirim_draf($b['foto'], $b['judul'], $b['deskripsi']);
if (!empty($r['publish_id'])) {
  foreach ($q as &$x) if ($x['kode'] === $b['kode']) { $x['publish_id_ulang2'] = $r['publish_id']; $x['dikirim_ulang2'] = date('c'); }
  unset($x); tt_antrean_simpan($q);
  sleep(5); $r['status'] = tt_status_kiriman($r['publish_id']);
}
echo json_encode($r + ['foto_pertama' => $b['foto'][0], 'jumlah' => count($b['foto'])], JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);
