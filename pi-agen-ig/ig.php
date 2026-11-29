<?php
/**
 * PI Agen — modul Instagram (Instagram API with Unified Login / Facebook Login for Business,
 * token pengguna-sistem yang tidak kedaluwarsa). Aplikasi Meta: Pragma Integra Publisher (ID 2200853677204763).
 * Dipanggil dari mcp.php (alat ig_*) dan dari ig-setup.php / ig-callback.php.
 * Rahasia (app secret, token) disimpan di luar public_html: <CK_AKAR>/ig-rahasia.json
 * Claude tidak pernah membaca atau menampilkan nilai rahasia; alat hanya melaporkan status.
 */

if (!defined('IG_AKAR')) {
    define('IG_AKAR', dirname(dirname(__DIR__)) . '/pragma-agen');
}
define('IG_BERKAS', IG_AKAR . '/ig-rahasia.json');
define('IG_REDIRECT', 'https://agen.cekricek.id/pragma/ig-callback.php');
define('IG_GRAPH', 'https://graph.facebook.com/v27.0');
define('IG_APP_ID', '2200853677204763');
define('IG_CONFIG_ID', '1943616380348015');
define('IG_AKUN', 'pragmaintegra');
define('IG_ANTREAN', IG_AKAR . '/ig-antrean.json');
define('IG_KOLAB_BAKU', ['ariefpaderi']);
require_once __DIR__ . '/tt.php';

function ig_muat(): array {
    if (!is_file(IG_BERKAS)) return [];
    $j = json_decode((string) file_get_contents(IG_BERKAS), true);
    return is_array($j) ? $j : [];
}

function ig_simpan(array $d): void {
    if (!is_dir(IG_AKAR)) @mkdir(IG_AKAR, 0750, true);
    $tmp = IG_BERKAS . '.tmp';
    file_put_contents($tmp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    @chmod($tmp, 0600);
    rename($tmp, IG_BERKAS);
}

function ig_http(string $metode, string $url, array $data = [], int $batas = 25): array {
    $ch = curl_init();
    if ($metode === 'GET' && $data) $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($data);
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $batas,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    if ($metode === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    }
    $isi = curl_exec($ch);
    $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $galat = curl_error($ch);
    curl_close($ch);
    $j = json_decode((string) $isi, true);
    return ['kode' => $kode, 'json' => is_array($j) ? $j : null, 'galat' => $galat, 'mentah' => is_array($j) ? null : substr((string) $isi, 0, 300)];
}

/** Bersihkan pesan galat agar tidak pernah memuat token/secret. */
function ig_bersih($x) {
    $d = ig_muat();
    $s = json_encode($x, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    foreach (['app_secret', 'token'] as $k) {
        if (!empty($d[$k])) $s = str_replace($d[$k], '[disembunyikan]', $s);
    }
    return json_decode($s, true);
}

function ig_url_login(): string {
    $d = ig_muat();
    $d['state'] = bin2hex(random_bytes(16));
    $d['state_waktu'] = time();
    ig_simpan($d);
    return 'https://www.facebook.com/dialog/oauth?' . http_build_query([
        'client_id' => IG_APP_ID,
        'config_id' => IG_CONFIG_ID,
        'redirect_uri' => IG_REDIRECT,
        'response_type' => 'code',
        'override_default_response_type' => 'true',
        'state' => $d['state'],
    ]);
}

/** Tukar kode OAuth menjadi token pengguna-sistem (tidak kedaluwarsa). */
function ig_tukar_kode(string $kode, string $state): array {
    $d = ig_muat();
    if (empty($d['state']) || !hash_equals($d['state'], $state) || time() - (int) ($d['state_waktu'] ?? 0) > 900) {
        throw new Exception('State tidak cocok atau kedaluwarsa; ulangi dari ig-setup.php');
    }
    if (empty($d['app_secret'])) throw new Exception('App Secret belum diisi di ig-setup.php');
    $r = ig_http('GET', 'https://graph.facebook.com/v27.0/oauth/access_token', [
        'client_id' => IG_APP_ID,
        'client_secret' => $d['app_secret'],
        'redirect_uri' => IG_REDIRECT,
        'code' => $kode,
    ]);
    $token = $r['json']['access_token'] ?? null;
    if (!$token) throw new Exception('Gagal menukar kode: ' . json_encode(ig_bersih($r)));
    $akun = ig_http('GET', IG_GRAPH . '/me/assigned_instagram_accounts', ['fields' => 'id,username', 'access_token' => $token]);
    $pilih = null;
    foreach (($akun['json']['data'] ?? []) as $a) {
        if (strtolower((string) ($a['username'] ?? '')) === IG_AKUN) { $pilih = $a; break; }
    }
    if (!$pilih) {
        $nama = array_map(fn($a) => $a['username'] ?? ($a['id'] ?? '?'), $akun['json']['data'] ?? []);
        throw new Exception('Akun @' . IG_AKUN . ' tidak ada di akses yang diberikan (' . implode(', ', $nama) . '). ' . json_encode(ig_bersih($akun['json']['error'] ?? [])));
    }
    $d['token'] = $token;
    $d['token_waktu'] = time();
    $d['token_habis'] = null;
    $d['ig_user_id'] = (string) $pilih['id'];
    $d['username'] = $pilih['username'];
    $d['account_type'] = 'BUSINESS';
    unset($d['state'], $d['state_waktu']);
    ig_simpan($d);
    return ['username' => $d['username'], 'account_type' => $d['account_type']];
}

/** Token pengguna-sistem tidak kedaluwarsa; cukup ambil dari berkas. */
function ig_token(): string {
    $d = ig_muat();
    if (empty($d['token'])) throw new Exception('Instagram belum disambungkan. Buka https://agen.cekricek.id/pragma/ig-setup.php');
    return $d['token'];
}

function ig_api(string $metode, string $jalur, array $data = []): array {
    $data['access_token'] = ig_token();
    $r = ig_http($metode, IG_GRAPH . $jalur, $data);
    if (!$r['json'] || isset($r['json']['error'])) {
        throw new Exception('Galat Instagram API: ' . json_encode(ig_bersih($r), JSON_UNESCAPED_UNICODE));
    }
    return $r['json'];
}

/* ---------- Antrean terbit terjadwal (dijalankan cron ig-cron.php) ---------- */

function ig_antrean_muat(): array {
    if (!is_file(IG_ANTREAN)) return [];
    $j = json_decode((string) file_get_contents(IG_ANTREAN), true);
    return is_array($j) ? $j : [];
}
function ig_antrean_simpan(array $q): void {
    $tmp = IG_ANTREAN . '.tmp';
    file_put_contents($tmp, json_encode(array_values($q), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    rename($tmp, IG_ANTREAN);
}
/** Terbitkan semua butir antrean yang sudah jatuh tempo. Dipanggil cron tiap beberapa menit. */
function ig_antrean_jalankan(): array {
    $fp = fopen(IG_AKAR . '/ig-antrean.lock', 'c');
    if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) return ['sibuk' => true];
    $q = ig_antrean_muat(); $hasil = [];
    foreach ($q as &$b) {
        if (($b['status'] ?? '') !== 'menunggu' || strtotime($b['waktu']) > time()) continue;
        try {
            $r = ig_jalankan('ig_terbitkan', ['container_id' => $b['container_id']]);
            if (!empty($r['terbit'])) { $b['status'] = 'terbit'; $b['permalink'] = $r['permalink']; $b['media_id'] = $r['media_id']; $b['terbit_pada'] = date('c'); }
            else { $b['percobaan'] = ($b['percobaan'] ?? 0) + 1; if ($b['percobaan'] >= 6) $b['status'] = 'gagal'; $b['catatan'] = $r['status'] ?? ''; }
        } catch (Throwable $e) {
            $b['percobaan'] = ($b['percobaan'] ?? 0) + 1; $b['galat'] = $e->getMessage();
            if ($b['percobaan'] >= 3) $b['status'] = 'gagal';
        }
        $hasil[] = $b;
    }
    unset($b);
    ig_antrean_simpan($q);
    flock($fp, LOCK_UN);
    return $hasil;
}

/* ---------- Alat MCP ---------- */

function ig_daftar_alat(): array {
    return array_merge(ig_daftar_alat_ig(), tt_daftar_alat());
}

function ig_daftar_alat_ig(): array {
    return [
        [
            'name' => 'ig_status',
            'description' => 'Status sambungan Instagram PI Agen: akun tersambung, umur token, sisa kuota terbit 24 jam. Tidak pernah menampilkan token.',
            'inputSchema' => ['type' => 'object', 'properties' => new stdClass()],
        ],
        [
            'name' => 'ig_siapkan_carousel',
            'description' => 'Langkah 1 terbit carousel Instagram @pragmaintegra: membuat kontainer dari 2–20 URL gambar JPEG publik (berurutan, 1080x1350) + caption. Belum terbit. Hasil: container_id untuk ig_terbitkan.',
            'inputSchema' => ['type' => 'object', 'properties' => [
                'gambar' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'URL JPEG publik berurutan, 2–20'],
                'caption' => ['type' => 'string'],
                'kolaborator' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'username tanpa @, maks 3 (mis. ariefpaderi)'],
            ], 'required' => ['gambar', 'caption']],
        ],
        [
            'name' => 'ig_jadwalkan',
            'description' => 'Jadwalkan kontainer carousel dari ig_siapkan_carousel untuk terbit otomatis di server pada waktu tertentu (cron PI Agen tiap 5 menit). Kontainer Instagram kedaluwarsa 24 jam setelah dibuat, jadi waktu terbit harus < 24 jam dari pembuatan.',
            'inputSchema' => ['type' => 'object', 'properties' => [
                'container_id' => ['type' => 'string'],
                'waktu' => ['type' => 'string', 'description' => 'ISO 8601 dengan zona, mis. 2026-11-30T11:00:00+07:00'],
                'label' => ['type' => 'string', 'description' => 'mis. 2026-11-30 11.00 — judul konten'],
            ], 'required' => ['container_id', 'waktu']],
        ],
        [
            'name' => 'ig_antrean',
            'description' => 'Lihat antrean terbit Instagram terjadwal (status menunggu/terbit/gagal, permalink). Opsional batalkan satu butir dengan container_id.',
            'inputSchema' => ['type' => 'object', 'properties' => [
                'batalkan' => ['type' => 'string', 'description' => 'container_id yang dibatalkan (opsional)'],
            ]],
        ],
        [
            'name' => 'ig_terbitkan',
            'description' => 'Langkah 2: menerbitkan kontainer carousel dari ig_siapkan_carousel bila statusnya FINISHED. Hasil: media_id dan permalink. Hanya dipanggil atas persetujuan AFP.',
            'inputSchema' => ['type' => 'object', 'properties' => [
                'container_id' => ['type' => 'string'],
            ], 'required' => ['container_id']],
        ],
    ];
}

function ig_jalankan(string $nama, array $a) {
    if (strpos($nama, 'ig_tiktok_') === 0) return tt_jalankan($nama, $a);
    switch ($nama) {
        case 'ig_status':
            $d = ig_muat();
            $hasil = [
                'app_id' => IG_APP_ID,
                'app_secret_terisi' => !empty($d['app_secret']),
                'tersambung' => !empty($d['token']),
                'username' => $d['username'] ?? null,
                'account_type' => $d['account_type'] ?? null,
                'token_dibuat' => isset($d['token_waktu']) ? date('c', $d['token_waktu']) : null,
                'token_habis' => !empty($d['token_habis']) ? date('c', $d['token_habis']) : 'tidak kedaluwarsa (token pengguna-sistem)',
            ];
            if (!empty($d['token']) && !empty($d['ig_user_id'])) {
                try {
                    $lim = ig_api('GET', '/' . $d['ig_user_id'] . '/content_publishing_limit', ['fields' => 'config,quota_usage']);
                    $hasil['kuota'] = $lim['data'][0] ?? $lim;
                } catch (Exception $e) { $hasil['kuota_galat'] = $e->getMessage(); }
            }
            return $hasil;

        case 'ig_siapkan_carousel':
            $d = ig_muat();
            $uid = $d['ig_user_id'] ?? '';
            if (!$uid) throw new Exception('Instagram belum disambungkan.');
            $gambar = array_values(array_filter((array) ($a['gambar'] ?? []), 'is_string'));
            if (count($gambar) < 2 || count($gambar) > 20) throw new Exception('Jumlah gambar harus 2–20, diterima ' . count($gambar));
            $token = ig_token();
            // Buat kontainer anak paralel (batas waktu PHP 30 detik).
            $mh = curl_multi_init(); $chs = [];
            foreach ($gambar as $i => $u) {
                $ch = curl_init(IG_GRAPH . '/' . $uid . '/media');
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 25,
                    CURLOPT_POSTFIELDS => http_build_query(['image_url' => $u, 'is_carousel_item' => 'true', 'access_token' => $token])]);
                curl_multi_add_handle($mh, $ch); $chs[$i] = $ch;
            }
            do { $st = curl_multi_exec($mh, $jalan); if ($jalan) curl_multi_select($mh, 1); } while ($jalan && $st == CURLM_OK);
            $anak = []; $galat = [];
            foreach ($chs as $i => $ch) {
                $j = json_decode((string) curl_multi_getcontent($ch), true);
                if (!empty($j['id'])) $anak[$i] = $j['id']; else $galat[$i + 1] = ig_bersih($j);
                curl_multi_remove_handle($mh, $ch); curl_close($ch);
            }
            curl_multi_close($mh);
            // Ulangi slide yang gagal (galat sementara Instagram), berurutan, maks 2 kali.
            for ($coba = 0; $coba < 2 && $galat; $coba++) {
                sleep(2);
                foreach (array_keys($galat) as $no) {
                    $r = ig_http('POST', IG_GRAPH . '/' . $uid . '/media', ['image_url' => $gambar[$no - 1], 'is_carousel_item' => 'true', 'access_token' => $token]);
                    if (!empty($r['json']['id'])) { $anak[$no - 1] = $r['json']['id']; unset($galat[$no]); }
                    else $galat[$no] = ig_bersih($r['json']);
                }
            }
            if ($galat) throw new Exception('Gagal membuat kontainer slide: ' . json_encode($galat, JSON_UNESCAPED_UNICODE));
            ksort($anak);
            $param = ['media_type' => 'CAROUSEL', 'children' => implode(',', $anak), 'caption' => (string) $a['caption']];
            $kol = array_key_exists('kolaborator', $a) ? array_slice(array_values(array_filter((array) $a['kolaborator'])), 0, 3) : IG_KOLAB_BAKU;
            if ($kol) $param['collaborators'] = json_encode(array_map(fn($x) => ltrim($x, '@'), $kol));
            $c = ig_api('POST', '/' . $uid . '/media', $param);
            return ['container_id' => $c['id'] ?? null, 'jumlah_slide' => count($anak), 'kolaborator' => $kol,
                'catatan' => 'Belum terbit. Panggil ig_terbitkan dengan container_id ini setelah disetujui.'];

        case 'ig_jadwalkan':
            $cid = preg_replace('/\D/', '', (string) ($a['container_id'] ?? ''));
            $t = strtotime((string) ($a['waktu'] ?? ''));
            if (!$cid || !$t) throw new Exception('container_id dan waktu (ISO 8601) wajib.');
            $q = ig_antrean_muat();
            foreach ($q as $b) if ($b['container_id'] === $cid && $b['status'] === 'menunggu') throw new Exception('Kontainer ini sudah ada di antrean.');
            $q[] = ['container_id' => $cid, 'waktu' => date('c', $t), 'label' => (string) ($a['label'] ?? ''), 'status' => 'menunggu', 'dibuat' => date('c')];
            $q = array_slice($q, -200);
            ig_antrean_simpan($q);
            return ['dijadwalkan' => true, 'waktu' => date('c', $t), 'menunggu' => count(array_filter($q, fn($b) => $b['status'] === 'menunggu'))];

        case 'ig_antrean':
            $q = ig_antrean_muat();
            if (!empty($a['batalkan'])) {
                foreach ($q as &$b) if ($b['container_id'] === (string) $a['batalkan'] && $b['status'] === 'menunggu') $b['status'] = 'dibatalkan';
                unset($b); ig_antrean_simpan($q);
            }
            return ['antrean' => array_slice($q, -30)];

        case 'ig_terbitkan':
            $d = ig_muat();
            $uid = $d['ig_user_id'] ?? '';
            $cid = preg_replace('/\D/', '', (string) ($a['container_id'] ?? ''));
            if (!$uid || !$cid) throw new Exception('container_id tidak sah atau Instagram belum disambungkan.');
            $status = '';
            for ($i = 0; $i < 8; $i++) {
                $s = ig_api('GET', '/' . $cid, ['fields' => 'status_code,status']);
                $status = $s['status_code'] ?? '';
                if ($status === 'FINISHED') break;
                if ($status === 'ERROR' || $status === 'EXPIRED') throw new Exception('Kontainer ' . $status . ': ' . ($s['status'] ?? ''));
                sleep(2);
            }
            if ($status !== 'FINISHED') return ['status' => $status, 'catatan' => 'Belum siap; panggil lagi beberapa saat kemudian.'];
            $p = ig_api('POST', '/' . $uid . '/media_publish', ['creation_id' => $cid]);
            $mid = $p['id'] ?? null;
            $link = null;
            if ($mid) { try { $m = ig_api('GET', '/' . $mid, ['fields' => 'permalink']); $link = $m['permalink'] ?? null; } catch (Exception $e) {} }
            return ['terbit' => (bool) $mid, 'media_id' => $mid, 'permalink' => $link];
    }
    throw new Exception('Alat tidak dikenal: ' . $nama);
}
