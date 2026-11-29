<?php
require __DIR__ . '/ig.php';
session_start();
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
try {
    if (!empty($_GET['error'])) throw new Exception('Izin ditolak: ' . ($_GET['error_description'] ?? $_GET['error']));
    $h = tt_tukar_kode((string) ($_GET['code'] ?? ''), (string) ($_GET['state'] ?? ''));
    $_SESSION['tt_open_id'] = $h['open_id'] ?? null;
    if (!empty($_SESSION['tt_ke_studio'])) { unset($_SESSION['tt_ke_studio']); header('Location: tt-studio.php'); exit; }
    $ok = 'TikTok tersambung sebagai ' . ($h['display_name'] ?? '?') . ' (cakupan: ' . ($h['scope'] ?? '') . '). Halaman ini boleh ditutup.';
} catch (Exception $e) { $ok = 'Gagal: ' . $e->getMessage(); }
echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:system-ui;max-width:560px;margin:40px auto;padding:0 16px"><h2>PI Agen — TikTok</h2><p>' . htmlspecialchars($ok) . '</p><p><a href="tt-setup.php">Kembali</a></p>';
