<?php
require __DIR__ . '/ig.php';
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
try {
    if (!empty($_GET['error'])) throw new Exception('Izin ditolak: ' . ($_GET['error_description'] ?? $_GET['error']));
    $h = ig_tukar_kode((string) ($_GET['code'] ?? ''), (string) ($_GET['state'] ?? ''));
    $ok = 'Instagram tersambung sebagai @' . $h['username'] . ' (' . $h['account_type'] . '). Halaman ini boleh ditutup.';
} catch (Exception $e) { $ok = 'Gagal: ' . $e->getMessage(); }
echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:system-ui;max-width:560px;margin:40px auto;padding:0 16px"><h2>PI Agen — Instagram</h2><p>' . htmlspecialchars($ok) . '</p><p><a href="ig-setup.php">Kembali</a></p>';
