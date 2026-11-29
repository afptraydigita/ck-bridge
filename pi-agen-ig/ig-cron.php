<?php
// Cron PI Agen: terbitkan antrean Instagram yang jatuh tempo. Hanya lewat CLI.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/ig.php';
date_default_timezone_set('Asia/Jakarta');
$h = ig_antrean_jalankan();
try { $t = tt_antrean_jalankan(); if ($t) echo date('c') . ' TT ' . json_encode($t, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"; }
catch (Throwable $e) { echo date('c') . ' TT galat ' . $e->getMessage() . "\n"; }
if ($h) echo date('c') . ' ' . json_encode($h, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
