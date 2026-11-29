<?php
require __DIR__ . '/ig.php';
header('Content-Type: application/json');
if (isset($_GET['hapus'])) { @unlink(__FILE__); echo '{"hapus":true}'; exit; }
echo json_encode(ig_jalankan('ig_tiktok_antrean', ['cek_status'=>true]), JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);
