<?php
/**
 * PI Agen — modul TikTok (Content Posting API, mode MEDIA_UPLOAD = draf di kotak masuk TikTok).
 * Aplikasi TikTok for Developers: Pragma Integra Publisher (ID 7713437252676880405), Sandbox "PI Agen".
 * Akun tujuan: @ariefpaderi. Foto carousel diunduh ke server lalu ditarik TikTok dari prefiks URL
 * yang terverifikasi: https://agen.cekricek.id/pragma/tt/
 * Rahasia (client secret, token) disimpan di luar public_html: <IG_AKAR>/tt-rahasia.json.
 * Claude tidak pernah membaca atau menampilkan nilai rahasia; alat hanya melaporkan status.
 * Alat MCP diberi awalan ig_tiktok_ agar ikut dirutekan mcp.php lewat ig_jalankan().
 */

define('TT_BERKAS', IG_AKAR . '/tt-rahasia.json');
define('TT_ANTREAN', IG_AKAR . '/tt-antrean.json');
define('TT_REDIRECT', 'https://agen.cekricek.id/pragma/tt-callback.php');
define('TT_API', 'https://open.tiktokapis.com/v2');
define('TT_SCOPE', 'user.info.basic,video.upload');
define('TT_FOTO_DIR', __DIR__ . '/tt');
define('TT_FOTO_URL', 'https://agen.cekricek.id/pragma/tt');

function tt_muat(): array {
    if (!is_file(TT_BERKAS)) return [];
    $j = json_decode((string) file_get_contents(TT_BERKAS), true);
    return is_array($j) ? $j : [];
}
function tt_simpan(array $d): void {
    if (!is_dir(IG_AKAR)) @mkdir(IG_AKAR, 0750, true);
    $tmp = TT_BERKAS . '.tmp';
    file_put_contents($tmp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    @chmod($tmp, 0600);
    rename($tmp, TT_BERKAS);
}
function tt_bersih($x) {
    $d = tt_muat();
    $s = json_encode($x, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    foreach (['client_secret', 'access_token', 'refresh_token'] as $k) {
        if (!empty($d[$k])) $s = str_replace($d[$k], '[disembunyikan]', $s);
    }
    return json_decode($s, true);
}
function tt_http(string $url, array $data, bool $json = false, ?string $token = null, int $batas = 25): array {
    $ch = curl_init($url);
    $h = [];
    if ($token) $h[] = 'Authorization: Bearer ' . $token;
    if ($json) { $h[] = 'Content-Type: application/json; charset=UTF-8'; $body = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); }
    else { $h[] = 'Content-Type: application/x-www-form-urlencoded'; $body = http_build_query($data); }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => $batas, CURLOPT_CONNECTTIMEOUT => 10]);
    $isi = curl_exec($ch);
    $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $j = json_decode((string) $isi, true);
    return ['kode' => $kode, 'json' => is_array($j) ? $j : null, 'mentah' => is_array($j) ? null : substr((string) $isi, 0, 300)];
}

function tt_url_login(): string {
    $d = tt_muat();
    $d['state'] = bin2hex(random_bytes(16));
    $d['state_waktu'] = time();
    tt_simpan($d);
    return 'https://www.tiktok.com/v2/auth/authorize/?' . http_build_query([
        'client_key' => $d['client_key'] ?? '',
        'scope' => TT_SCOPE,
        'response_type' => 'code',
        'redirect_uri' => TT_REDIRECT,
        'state' => $d['state'],
    ]);
}

function tt_simpan_token(array $d, array $j): array {
    $d['access_token'] = $j['access_token'];
    $d['access_habis'] = time() + (int) ($j['expires_in'] ?? 86400) - 120;
    if (!empty($j['refresh_token'])) {
        $d['refresh_token'] = $j['refresh_token'];
        $d['refresh_habis'] = time() + (int) ($j['refresh_expires_in'] ?? 31536000);
    }
    $d['open_id'] = $j['open_id'] ?? ($d['open_id'] ?? null);
    $d['scope'] = $j['scope'] ?? ($d['scope'] ?? null);
    tt_simpan($d);
    return $d;
}

function tt_tukar_kode(string $kode, string $state): array {
    $d = tt_muat();
    if (empty($d['state']) || !hash_equals($d['state'], $state) || time() - (int) ($d['state_waktu'] ?? 0) > 900) {
        throw new Exception('State tidak cocok atau kedaluwarsa; ulangi dari tt-setup.php');
    }
    if (empty($d['client_key']) || empty($d['client_secret'])) throw new Exception('Client key/secret belum diisi di tt-setup.php');
    $r = tt_http(TT_API . '/oauth/token/', [
        'client_key' => $d['client_key'], 'client_secret' => $d['client_secret'],
        'code' => $kode, 'grant_type' => 'authorization_code', 'redirect_uri' => TT_REDIRECT,
    ]);
    if (empty($r['json']['access_token'])) throw new Exception('Gagal menukar kode: ' . json_encode(tt_bersih($r), JSON_UNESCAPED_UNICODE));
    unset($d['state'], $d['state_waktu']);
    $d = tt_simpan_token($d, $r['json']);
    $d['token_waktu'] = time();
    tt_simpan($d);
    $u = tt_api_get_user($d['access_token']);
    $d['username'] = $u['username'] ?? ($d['username'] ?? null); $d['display_name'] = $u['display_name'] ?? null; $d['avatar_url'] = $u['avatar_url'] ?? null;
    tt_simpan($d);
    return ['username' => $d['username'], 'display_name' => $d['display_name'], 'scope' => $d['scope'], 'open_id' => $d['open_id'] ?? null];
}

function tt_api_get_user(string $token): array {
    $ch = curl_init(TT_API . '/user/info/?fields=open_id,display_name,avatar_url');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token]]);
    $j = json_decode((string) curl_exec($ch), true); curl_close($ch);
    return $j['data']['user'] ?? [];
}

/** Token akses berumur 24 jam; diperbarui otomatis dengan refresh token (365 hari). */
function tt_token(): string {
    $d = tt_muat();
    if (empty($d['access_token'])) throw new Exception('TikTok belum disambungkan. Buka https://agen.cekricek.id/pragma/tt-setup.php');
    if (time() < (int) ($d['access_habis'] ?? 0)) return $d['access_token'];
    $r = tt_http(TT_API . '/oauth/token/', [
        'client_key' => $d['client_key'], 'client_secret' => $d['client_secret'],
        'grant_type' => 'refresh_token', 'refresh_token' => $d['refresh_token'] ?? '',
    ]);
    if (empty($r['json']['access_token'])) throw new Exception('Gagal memperbarui token TikTok (sambungkan ulang di tt-setup.php): ' . json_encode(tt_bersih($r), JSON_UNESCAPED_UNICODE));
    $d = tt_simpan_token($d, $r['json']);
    return $d['access_token'];
}

/** Unduh gambar (mis. URL ekspor Canva yang cepat kedaluwarsa) ke folder publik terverifikasi. */
function tt_unduh_gambar(array $urls, string $kode): array {
    $dir = TT_FOTO_DIR . '/' . $kode;
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $mh = curl_multi_init(); $chs = []; $fps = [];
    foreach ($urls as $i => $u) {
        $f = sprintf('%s/%02d.jpg', $dir, $i + 1);
        if (is_file($f) && filesize($f) > 1000) continue;
        $fp = fopen($f, 'w');
        $ch = curl_init($u);
        curl_setopt_array($ch, [CURLOPT_FILE => $fp, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 10]);
        curl_multi_add_handle($mh, $ch); $chs[$i] = $ch; $fps[$i] = $fp;
    }
    if ($chs) {
        do { $st = curl_multi_exec($mh, $jalan); if ($jalan) curl_multi_select($mh, 1); } while ($jalan && $st == CURLM_OK);
    }
    $gagal = [];
    foreach ($chs as $i => $ch) {
        $kodeHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_multi_remove_handle($mh, $ch); curl_close($ch); fclose($fps[$i]);
        $f = sprintf('%s/%02d.jpg', $dir, $i + 1);
        if ($kodeHttp !== 200 || filesize($f) < 1000) { @unlink($f); $gagal[] = $i + 1; }
    }
    curl_multi_close($mh);
    if ($gagal) throw new Exception('Gagal mengunduh gambar no. ' . implode(', ', $gagal));
    $hasil = [];
    foreach ($urls as $i => $u) $hasil[] = sprintf('%s/%s/%02d.jpg', TT_FOTO_URL, $kode, $i + 1);
    return $hasil;
}

/** Tautan unduhan ZIP gambar + caption untuk posting manual di ponsel. */
function tt_url_unduh(string $kode): string {
    return 'https://agen.cekricek.id/pragma/tt-unduh.php?k=' . rawurlencode($kode);
}

/** Bersihkan folder gambar yang lebih tua dari 4 hari. */
function tt_bersihkan_foto(): void {
    foreach (glob(TT_FOTO_DIR . '/*', GLOB_ONLYDIR) ?: [] as $d) {
        if (filemtime($d) < time() - 7 * 86400) { array_map('unlink', glob($d . '/*') ?: []); @rmdir($d); }
    }
}

/** Kirim carousel foto ke kotak masuk TikTok sebagai draf (MEDIA_UPLOAD). */
function tt_kirim_draf(array $fotoPublik, string $judul, string $deskripsi): array {
    $judul = mb_substr(trim($judul), 0, 90);
    $deskripsi = mb_substr(trim($deskripsi), 0, 4000);
    $r = tt_http(TT_API . '/post/publish/content/init/', [
        'post_info' => ['title' => $judul, 'description' => $deskripsi],
        'source_info' => ['source' => 'PULL_FROM_URL', 'photo_cover_index' => 0, 'photo_images' => array_values($fotoPublik)],
        'post_mode' => 'MEDIA_UPLOAD',
        'media_type' => 'PHOTO',
    ], true, tt_token());
    $err = $r['json']['error']['code'] ?? 'tanpa_json';
    if ($err !== 'ok' || empty($r['json']['data']['publish_id'])) {
        return ['ok' => false, 'kode_galat' => $err, 'rincian' => tt_bersih($r)];
    }
    return ['ok' => true, 'publish_id' => $r['json']['data']['publish_id']];
}

function tt_status_kiriman(string $pid): array {
    $r = tt_http(TT_API . '/post/publish/status/fetch/', ['publish_id' => $pid], true, tt_token());
    return tt_bersih($r['json'] ?? $r);
}

/* ---------- Antrean draf terjadwal (dijalankan cron ig-cron.php) ---------- */

function tt_antrean_muat(): array {
    if (!is_file(TT_ANTREAN)) return [];
    $j = json_decode((string) file_get_contents(TT_ANTREAN), true);
    return is_array($j) ? $j : [];
}
function tt_antrean_simpan(array $q): void {
    $tmp = TT_ANTREAN . '.tmp';
    file_put_contents($tmp, json_encode(array_values($q), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    rename($tmp, TT_ANTREAN);
}
function tt_antrean_jalankan(): array {
    $fp = fopen(IG_AKAR . '/tt-antrean.lock', 'c');
    if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return ['sibuk' => true];
    if (empty(tt_muat()['access_token'])) { flock($fp, LOCK_UN); return []; } // tunggu TikTok disambungkan
    $q = tt_antrean_muat(); $hasil = []; $terkirim = 0;
    foreach ($q as &$b) {
        if (($b['status'] ?? '') !== 'menunggu' || strtotime($b['waktu']) > time()) continue;
        if ($terkirim >= 2) break; // jaga batas waktu PHP; sisanya putaran cron berikutnya
        try {
            $r = tt_kirim_draf($b['foto'], $b['judul'], $b['deskripsi']);
            if ($r['ok']) { $b['status'] = 'draf_terkirim'; $b['publish_id'] = $r['publish_id']; $b['terkirim_pada'] = date('c'); $terkirim++; }
            else {
                $b['percobaan'] = ($b['percobaan'] ?? 0) + 1; $b['galat'] = $r['kode_galat'];
                // Batas 5 draf menunggu / 24 jam: coba lagi tiap putaran sampai 24 jam setelah jadwal.
                $sementara = in_array($r['kode_galat'], ['spam_risk_too_many_pending_share', 'rate_limit_exceeded', 'spam_risk_too_many_posts', 'internal_error', 'tanpa_json'], true);
                if (!$sementara && $b['percobaan'] >= 3) $b['status'] = 'gagal';
                if (strtotime($b['waktu']) < time() - 86400) $b['status'] = 'gagal';
                $b['rincian'] = $r['rincian']['json']['error'] ?? null;
            }
        } catch (Throwable $e) {
            $b['percobaan'] = ($b['percobaan'] ?? 0) + 1; $b['galat'] = $e->getMessage();
            if ($b['percobaan'] >= 6) $b['status'] = 'gagal';
        }
        $hasil[] = ['label' => $b['label'] ?? '', 'status' => $b['status'], 'galat' => $b['galat'] ?? null];
    }
    unset($b);
    tt_antrean_simpan($q);
    if (random_int(1, 50) === 1) tt_bersihkan_foto();
    flock($fp, LOCK_UN);
    return $hasil;
}

/* ---------- Alat MCP (awalan ig_tiktok_) ---------- */

function tt_daftar_alat(): array {
    $foto = ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'URL JPEG berurutan (boleh URL ekspor Canva), 2–35; diunduh ke server saat itu juga'];
    return [
        ['name' => 'ig_tiktok_status',
         'description' => 'Status sambungan TikTok PI Agen (@ariefpaderi): akun, cakupan, umur token. Tidak pernah menampilkan token.',
         'inputSchema' => ['type' => 'object', 'properties' => new stdClass()]],
        ['name' => 'ig_tiktok_jadwalkan',
         'description' => 'Jadwalkan carousel foto ke kotak masuk TikTok @ariefpaderi sebagai DRAF pada waktu tertentu (cron PI Agen tiap 5 menit). Gambar langsung diunduh ke server, jadi URL ekspor Canva aman dipakai. AFP menyelesaikan posting dari notifikasi TikTok.',
         'inputSchema' => ['type' => 'object', 'properties' => [
             'gambar' => $foto,
             'judul' => ['type' => 'string', 'description' => 'judul konten, maks 90 karakter'],
             'deskripsi' => ['type' => 'string', 'description' => 'caption lengkap (tautan + 5 tagar)'],
             'waktu' => ['type' => 'string', 'description' => 'ISO 8601 dengan zona, mis. 2026-11-30T11:00:00+07:00'],
             'label' => ['type' => 'string'],
             'hanya_simpan' => ['type' => 'boolean', 'description' => 'true = hanya unduh gambar + caption ke server (paket TikTok Studio / unduhan), TANPA mengirim draf API. waktu boleh dikosongkan.'],
         ], 'required' => ['gambar', 'judul', 'deskripsi']]],
        ['name' => 'ig_tiktok_kirim_draf',
         'description' => 'Kirim carousel foto ke kotak masuk TikTok @ariefpaderi sebagai DRAF sekarang juga.',
         'inputSchema' => ['type' => 'object', 'properties' => [
             'gambar' => $foto,
             'judul' => ['type' => 'string'], 'deskripsi' => ['type' => 'string'],
         ], 'required' => ['gambar', 'judul', 'deskripsi']]],
        ['name' => 'ig_tiktok_antrean',
         'description' => 'Lihat antrean draf TikTok (menunggu/draf_terkirim/gagal) dan status kiriman terakhir. Opsional batalkan satu butir dengan kode.',
         'inputSchema' => ['type' => 'object', 'properties' => [
             'batalkan' => ['type' => 'string', 'description' => 'kode butir (opsional)'],
             'cek_status' => ['type' => 'boolean', 'description' => 'ambil status terbaru dari TikTok untuk butir yang sudah terkirim'],
         ]]],
    ];
}

function tt_jalankan(string $nama, array $a) {
    switch ($nama) {
        case 'ig_tiktok_status':
            $d = tt_muat();
            return [
                'client_terisi' => !empty($d['client_key']) && !empty($d['client_secret']),
                'tersambung' => !empty($d['access_token']),
                'username' => $d['username'] ?? null,
                'display_name' => $d['display_name'] ?? null,
                'scope' => $d['scope'] ?? null,
                'refresh_habis' => !empty($d['refresh_habis']) ? date('c', $d['refresh_habis']) : null,
                'mode' => 'MEDIA_UPLOAD (draf), sandbox',
            ];

        case 'ig_tiktok_jadwalkan':
        case 'ig_tiktok_kirim_draf':
            $g = array_values(array_filter((array) ($a['gambar'] ?? []), 'is_string'));
            if (count($g) < 1 || count($g) > 35) throw new Exception('Jumlah gambar harus 1–35, diterima ' . count($g));
            if (empty($a['judul']) || empty($a['deskripsi'])) throw new Exception('judul dan deskripsi wajib.');
            $kode = date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
            $publik = tt_unduh_gambar($g, $kode);
            @file_put_contents(TT_FOTO_DIR . '/' . $kode . '/caption.txt', (string) $a['judul'] . "\n\n" . (string) $a['deskripsi']);
            if ($nama === 'ig_tiktok_kirim_draf') {
                $r = tt_kirim_draf($publik, (string) $a['judul'], (string) $a['deskripsi']);
                return $r + ['kode' => $kode, 'jumlah_foto' => count($publik), 'unduh_zip' => tt_url_unduh($kode),
                    'catatan' => 'SEND_TO_USER_INBOX hanya berarti diterima TikTok; belum tentu tampil di aplikasi.'];
            }
            if (!empty($a['hanya_simpan'])) {
                return ['disimpan' => true, 'kode' => $kode, 'jumlah_foto' => count($publik), 'foto' => $publik,
                    'unduh_zip' => tt_url_unduh($kode),
                    'catatan' => 'Hanya disimpan di server (tanpa draf API). Dipakai untuk TikTok Studio lewat Chrome Pragma atas permintaan AFP.'];
            }
            $t = strtotime((string) ($a['waktu'] ?? ''));
            if (!$t) throw new Exception('waktu (ISO 8601) wajib.');
            $q = tt_antrean_muat();
            $q[] = ['kode' => $kode, 'waktu' => date('c', $t), 'label' => (string) ($a['label'] ?? $a['judul']),
                'judul' => (string) $a['judul'], 'deskripsi' => (string) $a['deskripsi'], 'foto' => $publik,
                'status' => 'menunggu', 'dibuat' => date('c')];
            $q = array_slice($q, -200);
            tt_antrean_simpan($q);
            return ['dijadwalkan' => true, 'kode' => $kode, 'waktu' => date('c', $t), 'jumlah_foto' => count($publik),
                'unduh_zip' => tt_url_unduh($kode),
                'catatan' => 'Draf TikTok dari aplikasi Sandbox tidak selalu tampil di kotak masuk walau statusnya SEND_TO_USER_INBOX. Sertakan tautan unduh_zip di laporan agar AFP bisa memposting manual.',
                'menunggu' => count(array_filter($q, fn($b) => $b['status'] === 'menunggu'))];

        case 'ig_tiktok_antrean':
            $q = tt_antrean_muat();
            if (!empty($a['batalkan'])) {
                foreach ($q as &$b) if ($b['kode'] === (string) $a['batalkan'] && $b['status'] === 'menunggu') $b['status'] = 'dibatalkan';
                unset($b); tt_antrean_simpan($q);
            }
            $out = array_map(fn($b) => array_diff_key($b, ['foto' => 1, 'deskripsi' => 1]) + ['jumlah_foto' => count($b['foto'] ?? [])], array_slice($q, -30));
            if (!empty($a['cek_status'])) {
                foreach ($out as &$b) if (!empty($b['publish_id'])) { try { $b['status_tiktok'] = tt_status_kiriman($b['publish_id'])['data'] ?? null; } catch (Throwable $e) {} }
                unset($b);
            }
            return ['antrean' => $out];
    }
    throw new Exception('Alat tidak dikenal: ' . $nama);
}
