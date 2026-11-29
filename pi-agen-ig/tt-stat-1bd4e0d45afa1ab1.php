<?php
require __DIR__ . '/ig.php';
header('Content-Type: application/json');
if (isset($_GET['hapus'])) { @unlink(__FILE__); echo '{"hapus":true}'; exit; }
$out = [];
foreach (['p_inbox_url~v2.7713495496492632084','p_inbox_url~v2.7713495483658061825','p_inbox_url~v2.7713497298977851412','p_inbox_url~v2.7713501073525508116'] as $p) {
  $r = tt_http(TT_API . '/post/publish/status/fetch/', ['publish_id' => $p], true, tt_token());
  $out[$p] = $r['json'] ?? $r;
}
$u = tt_api_get_user(tt_token());
echo json_encode(['status'=>$out,'user'=>$u, 'scope'=>tt_muat()['scope'] ?? null], JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);
