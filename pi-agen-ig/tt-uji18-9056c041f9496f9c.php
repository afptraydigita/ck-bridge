<?php
// Sekali pakai: uji kirim draf konten 6 dengan 18 foto pertama (dugaan batas 20 foto).
require __DIR__ . '/ig.php';
header('Content-Type: application/json');
if (isset($_GET['hapus'])) { @unlink(__FILE__); echo '{"hapus":true}'; exit; }
$b = null; foreach (tt_antrean_muat() as $x) if ($x['kode'] === '20261129-143922-d8fa71') $b = $x;
if (!$b) { echo '{"galat":"butir tidak ada"}'; exit; }
$foto = array_slice($b['foto'], 0, 17); $foto[] = end($b['foto']); // 17 slide pertama + penutup = 18
$r = tt_kirim_draf($foto, $b['judul'], $b['deskripsi']);
if (!empty($r['publish_id'])) { sleep(4); $r['status'] = tt_status_kiriman($r['publish_id']); }
@unlink(__FILE__);
echo json_encode($r + ['jumlah' => count($foto)], JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);
