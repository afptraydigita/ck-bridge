<?php
/** Jembatan ke TikTok Studio: halaman ini dibuka oleh tab TikTok Studio (Chrome Pragma) lalu mengirim
 *  gambar + caption ke tab itu lewat postMessage (CSP TikTok memblokir fetch ke domain lain). */
require __DIR__ . '/ig.php';
header('X-Robots-Tag: noindex');
$k = preg_replace('/[^0-9a-f\-]/', '', (string) ($_GET['k'] ?? ''));
$dir = TT_FOTO_DIR . '/' . $k;
if (!$k || strlen($k) < 20 || !is_dir($dir)) { http_response_code(404); echo 'Tidak ditemukan'; exit; }
$foto = array_map('basename', glob($dir . '/*.jpg') ?: []); sort($foto);
$cap = is_file($dir . '/caption.txt') ? (string) file_get_contents($dir . '/caption.txt') : '';
?><!doctype html><meta charset="utf-8"><title>Kirim ke TikTok Studio</title><body style="font-family:system-ui">
<p id="s">Mengirim <?= count($foto) ?> gambar ke TikTok Studio…</p>
<script>
const K=<?= json_encode($k) ?>, F=<?= json_encode($foto) ?>, CAP=<?= json_encode($cap, JSON_UNESCAPED_UNICODE) ?>;
(async()=>{
  if(!window.opener){document.getElementById('s').textContent='Buka dari tab TikTok Studio.';return;}
  const files=[];
  for(const n of F){const b=await fetch('tt/'+K+'/'+n).then(r=>r.arrayBuffer()); files.push({nama:n,data:b});}
  window.opener.postMessage({jenis:'pragma-tt',kode:K,caption:CAP,files},'https://www.tiktok.com',files.map(f=>f.data));
  document.getElementById('s').textContent='Terkirim '+files.length+' gambar. Tab ini boleh ditutup.';
  setTimeout(()=>window.close(),1500);
})();
</script>
