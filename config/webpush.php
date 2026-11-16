<?php
// config/webpush.php — Pengirim Web Push murni PHP (VAPID + enkripsi aes128gcm).
// Dipakai untuk mengirim notifikasi pesanan baru ke PWA admin meski aplikasi tertutup.
//
// Referensi: RFC 8030 (Web Push), RFC 8291 (Message Encryption), RFC 8292 (VAPID),
// RFC 8188 (Encrypted Content-Encoding: aes128gcm).

require_once __DIR__ . '/database.php';

// ---------------------------------------------------------------------------
// Utilitas Base64URL
// ---------------------------------------------------------------------------
function koporB64UrlEncode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

// Cari path openssl.cnf (diperlukan di Windows/shared hosting yang tidak
// menyetel OPENSSL_CONF). Di Linux produksi biasanya sudah tersedia.
function koporOpensslConfigPath(): ?string {
    static $path = false;
    if ($path !== false) return $path;

    $cur = getenv('OPENSSL_CONF');
    if ($cur && @is_file($cur)) { $path = $cur; return $path; }

    $candidates = [
        dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf',
        dirname(PHP_BINARY) . '/openssl.cnf',
        '/etc/ssl/openssl.cnf',
        '/usr/lib/ssl/openssl.cnf',
        '/etc/pki/tls/openssl.cnf',
        'C:/Program Files/Common Files/SSL/openssl.cnf',
    ];
    foreach ($candidates as $c) {
        if ($c && @is_file($c)) { @putenv('OPENSSL_CONF=' . $c); $path = $c; return $path; }
    }
    $path = null;
    return $path;
}

// Buat kunci EC P-256 baru (memakai config bila diperlukan).
function koporEcKeyNew() {
    $opts = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];
    $cfg = koporOpensslConfigPath();
    if ($cfg) { $opts['config'] = $cfg; }
    return openssl_pkey_new($opts);
}

function koporB64UrlDecode(string $data): string {
    $data = strtr($data, '-_', '+/');
    $pad = strlen($data) % 4;
    if ($pad > 0) {
        $data .= str_repeat('=', 4 - $pad);
    }
    $out = base64_decode($data, true);
    return $out === false ? '' : $out;
}

// ---------------------------------------------------------------------------
// Kunci VAPID (P-256 / prime256v1).
// PENTING: kunci disimpan di DATABASE (tabel push_config), bukan hanya file.
// Alasannya: di shared hosting folder config/ sering TIDAK writable. Bila
// penyimpanan file gagal, kunci akan dibuat ulang setiap request sehingga
// kunci saat "subscribe" berbeda dengan kunci saat "kirim" -> FCM menolak
// dengan 403 VapidPkHashMismatch dan notifikasi tidak pernah muncul.
// Database selalu writable karena aplikasi sudah memakainya.
// ---------------------------------------------------------------------------
function koporVapidKeys(): array {
    static $cache = null;
    if ($cache !== null) return $cache;

    // 1. Baca dari database (sumber utama)
    try {
        $pdo = getDB();
        $rows = $pdo->query("SELECT key, value FROM push_config")->fetchAll();
        $map = [];
        foreach ($rows as $r) { $map[$r['key']] = $r['value']; }
        if (!empty($map['vapid_public']) && !empty($map['vapid_private_pem'])) {
            $cache = [
                'public'      => $map['vapid_public'],
                'private_pem' => $map['vapid_private_pem'],
                'subject'     => $map['vapid_subject'] ?? 'mailto:admin@bmicorp.co.id',
                'created_at'  => $map['vapid_created_at'] ?? '',
            ];
            return $cache;
        }
    } catch (Throwable $e) {
        // lanjut ke file / pembuatan baru
    }

    // 2. Migrasi dari file lama (bila ada) agar subscription lama tetap valid
    $file = __DIR__ . '/vapid.json';
    if (is_file($file)) {
        $j = json_decode((string)file_get_contents($file), true);
        if (is_array($j) && !empty($j['public']) && !empty($j['private_pem'])) {
            $cache = $j + ['subject' => 'mailto:admin@bmicorp.co.id'];
            koporVapidStore($cache);
            return $cache;
        }
    }

    // 3. Buat kunci baru
    $res = koporEcKeyNew();
    if ($res === false) {
        throw new RuntimeException('Gagal membuat kunci VAPID (OpenSSL EC tidak tersedia).');
    }
    $details = openssl_pkey_get_details($res);
    $cfg = koporOpensslConfigPath();
    openssl_pkey_export($res, $pem, null, $cfg ? ['config' => $cfg] : null);

    $pub = "\x04" . $details['ec']['x'] . $details['ec']['y']; // uncompressed point (65 byte)
    $cache = [
        'public'      => koporB64UrlEncode($pub),
        'private_pem' => (string)$pem,
        'subject'     => 'mailto:admin@bmicorp.co.id',
        'created_at'  => date('c'),
    ];
    koporVapidStore($cache);
    return $cache;
}

// Simpan kunci VAPID ke database (dan coba juga ke file sebagai cadangan).
function koporVapidStore(array $keys): void {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("INSERT INTO push_config (key, value) VALUES (?, ?)
            ON CONFLICT(key) DO UPDATE SET value = excluded.value");
        $stmt->execute(['vapid_public', $keys['public']]);
        $stmt->execute(['vapid_private_pem', $keys['private_pem']]);
        $stmt->execute(['vapid_subject', $keys['subject'] ?? 'mailto:admin@bmicorp.co.id']);
        $stmt->execute(['vapid_created_at', $keys['created_at'] ?? date('c')]);
    } catch (Throwable $e) {
        error_log('Gagal menyimpan kunci VAPID ke database: ' . $e->getMessage());
    }

    // Cadangan file (diabaikan bila folder tidak writable)
    $file = __DIR__ . '/vapid.json';
    if (!is_file($file)) {
        @file_put_contents($file, json_encode($keys, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }
}

// Bangun PEM public key P-256 dari titik uncompressed (65 byte) milik user agent.
function koporPublicKeyPem(string $rawPoint): string {
    // SPKI DER untuk id-ecPublicKey + prime256v1
    $prefix = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');
    $der = $prefix . $rawPoint;
    $b64 = chunk_split(base64_encode($der), 64, "\n");
    return "-----BEGIN PUBLIC KEY-----\n{$b64}-----END PUBLIC KEY-----\n";
}

// ECDH: shared secret antara private key (PEM/objek) dengan public key UA (raw point).
function koporEcdh($private, string $uaPublicRaw): string {
    $privObj = is_string($private) ? openssl_pkey_get_private($private) : $private;
    $pubObj  = openssl_pkey_get_public(koporPublicKeyPem($uaPublicRaw));
    if ($pubObj === false) {
        // Kadang OpenSSL belum siap pada pemanggilan pertama — coba sekali lagi.
        $pubObj = openssl_pkey_get_public(koporPublicKeyPem($uaPublicRaw));
    }
    if ($privObj === false || $pubObj === false) {
        throw new RuntimeException('Kunci ECDH tidak valid.');
    }
    $secret = openssl_pkey_derive($pubObj, $privObj, 32);
    if ($secret === false || $secret === '') {
        throw new RuntimeException('ECDH derive gagal.');
    }
    return $secret;
}

// Konversi tanda tangan DER (dari openssl_sign) menjadi raw R||S (64 byte) untuk JWT ES256.
function koporDerToRawSignature(string $der): string {
    $offset = 1; // lewati 0x30
    $lenByte = ord($der[$offset]);
    $offset++;
    if ($lenByte & 0x80) {
        $offset += ($lenByte & 0x7f);
    }
    if (ord($der[$offset]) !== 0x02) {
        throw new RuntimeException('DER tidak valid (R).');
    }
    $rLen = ord($der[$offset + 1]);
    $r = substr($der, $offset + 2, $rLen);
    $offset += 2 + $rLen;

    if (ord($der[$offset]) !== 0x02) {
        throw new RuntimeException('DER tidak valid (S).');
    }
    $sLen = ord($der[$offset + 1]);
    $s = substr($der, $offset + 2, $sLen);

    $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
    $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
    return $r . $s;
}

// ---------------------------------------------------------------------------
// Token VAPID (JWT ES256) untuk header Authorization.
// ---------------------------------------------------------------------------
function koporVapidJwt(string $audience, array $keys): string {
    $header = ['typ' => 'JWT', 'alg' => 'ES256'];
    $claims = [
        'aud' => $audience,
        'exp' => time() + 12 * 3600,
        'sub' => $keys['subject'] ?? 'mailto:admin@bmicorp.co.id',
    ];
    $h = koporB64UrlEncode(json_encode($header));
    $p = koporB64UrlEncode(json_encode($claims));
    $signingInput = $h . '.' . $p;

    $priv = openssl_pkey_get_private($keys['private_pem']);
    if ($priv === false) {
        throw new RuntimeException('Kunci privat VAPID tidak valid.');
    }
    openssl_sign($signingInput, $der, $priv, OPENSSL_ALGO_SHA256);
    $raw = koporDerToRawSignature($der);

    return $signingInput . '.' . koporB64UrlEncode($raw);
}

// ---------------------------------------------------------------------------
// Enkripsi payload sesuai RFC 8291 (content encoding: aes128gcm).
// Mengembalikan isi body siap kirim (header record + ciphertext + tag).
// ---------------------------------------------------------------------------
function koporEncryptPayload(string $payload, string $uaPublicRaw, string $authSecret): string {
    if (strlen($uaPublicRaw) !== 65 || $uaPublicRaw[0] !== "\x04") {
        throw new RuntimeException('Kunci publik UA tidak valid.');
    }

    // 1. Kunci ephemeral ECDH
    $eph = koporEcKeyNew();
    if ($eph === false) {
        throw new RuntimeException('Gagal membuat kunci ephemeral.');
    }
    $ephDetails = openssl_pkey_get_details($eph);
    $asPublic = "\x04" . $ephDetails['ec']['x'] . $ephDetails['ec']['y'];

    // 2. Shared secret
    $sharedSecret = koporEcdh($eph, $uaPublicRaw);

    // 3. IKM = HKDF(salt=auth_secret, ikm=shared, info="WebPush: info\0"||ua||as)
    $keyInfo = "WebPush: info\x00" . $uaPublicRaw . $asPublic;
    $ikm = hash_hkdf('sha256', $sharedSecret, 32, $keyInfo, $authSecret);

    // 4. Salt acak + CEK + NONCE
    $salt = random_bytes(16);
    $cek   = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);

    // 5. Plaintext record: payload + delimiter akhir (0x02)
    $plaintext = $payload . "\x02";

    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
    if ($ciphertext === false) {
        throw new RuntimeException('Enkripsi AES-GCM gagal.');
    }

    // 6. Header aes128gcm: salt(16) | rs(4) | idlen(1) | keyid(65)
    $recordSize = 4096;
    $header = $salt . pack('N', $recordSize) . chr(strlen($asPublic)) . $asPublic;

    return $header . $ciphertext . $tag;
}

// ---------------------------------------------------------------------------
// Kirim satu push ke satu subscription. Mengembalikan [httpCode, errorText].
// ---------------------------------------------------------------------------
function koporSendWebPush(array $sub, array $payload): array {
    $endpoint = $sub['endpoint'] ?? '';
    $p256dh   = koporB64UrlDecode($sub['p256dh'] ?? '');
    $auth     = koporB64UrlDecode($sub['auth'] ?? '');

    if ($endpoint === '' || strlen($p256dh) !== 65 || $auth === '') {
        return [0, 'Subscription tidak lengkap'];
    }

    $keys = koporVapidKeys();
    $parts = parse_url($endpoint);
    if (empty($parts['scheme']) || empty($parts['host'])) {
        return [0, 'Endpoint tidak valid'];
    }
    $audience = $parts['scheme'] . '://' . $parts['host'];

    $jwt = koporVapidJwt($audience, $keys);
    $body = koporEncryptPayload(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $p256dh, $auth);

    $headers = [
        'Content-Type: application/octet-stream',
        'Content-Encoding: aes128gcm',
        'TTL: 2419200',
        'Urgency: high',
        'Authorization: vapid t=' . $jwt . ', k=' . $keys['public'],
    ];

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_CONNECTTIMEOUT => 8,
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($resp === false && $err) {
        return [$code, $err];
    }
    return [$code, (string)$resp];
}

// ---------------------------------------------------------------------------
// Kirim notifikasi pesanan baru ke semua subscription yang tersimpan.
// Subscription yang kedaluwarsa (404/410) otomatis dihapus.
// ---------------------------------------------------------------------------
function koporNotifyNewOrderPush(array $info): array {
    $result = ['sent' => 0, 'failed' => 0, 'total' => 0, 'details' => []];
    try {
        $pdo = getDB();
        $subs = $pdo->query("SELECT endpoint, p256dh, auth FROM push_subscriptions")->fetchAll();
        $result['total'] = count($subs);
        if (empty($subs)) {
            return $result;
        }

        $payload = [
            'title' => '☕ Pesanan Kopi Baru Masuk!',
            'body'  => ($info['body'] ?? 'Ada pesanan kopi baru menunggu dikonfirmasi.'),
            'url'   => 'admin.php',
            'tag'   => 'kopor-new-order',
            'count' => (int)($info['count'] ?? 1),
        ];

        foreach ($subs as $s) {
            try {
                [$code, $respText] = koporSendWebPush($s, $payload);
            } catch (Throwable $e) {
                error_log('WebPush kirim gagal: ' . $e->getMessage());
                $result['failed']++;
                $result['details'][] = ['code' => 0, 'message' => $e->getMessage()];
                continue;
            }
            if ($code >= 200 && $code < 300) {
                $result['sent']++;
                $pdo->prepare("UPDATE push_subscriptions SET last_seen_at = CURRENT_TIMESTAMP WHERE endpoint = ?")
                    ->execute([$s['endpoint']]);
            } else {
                $result['failed']++;
                $result['details'][] = [
                    'code'    => $code,
                    'message' => substr(trim((string)$respText), 0, 300),
                ];
                // 404/410 = subscription mati. 403 = kunci VAPID berubah / tidak cocok,
                // subscription lama tidak akan pernah bisa dipakai lagi -> hapus agar
                // admin mendaftar ulang dengan kunci yang benar.
                if ($code === 404 || $code === 410 || $code === 403) {
                    $pdo->prepare("DELETE FROM push_subscriptions WHERE endpoint = ?")->execute([$s['endpoint']]);
                }
            }
        }
    } catch (Throwable $e) {
        error_log('WebPush error: ' . $e->getMessage());
    }
    return $result;
}

// ---------------------------------------------------------------------------
// PENGINGAT KE BARISTA: pesanan yang masih "menunggu" > 2 menit.
// Dipanggil dari polling customer/admin (setelah respons dikirim ke browser),
// sehingga notifikasi tetap sampai ke HP barista walau PWA admin sedang tertutup.
// Rate limit: tiap pesanan paling sering 1x per $cooldownSeconds.
// ---------------------------------------------------------------------------
function koporNotifyStaleOrdersPush(int $afterSeconds = 120, int $cooldownSeconds = 60): array {
    $result = ['orders' => 0, 'sent' => 0, 'failed' => 0];

    try {
        $pdo = getDB();

        // Tidak ada perangkat terdaftar -> tidak perlu query lanjutan.
        if ((int)$pdo->query("SELECT COUNT(*) FROM push_subscriptions")->fetchColumn() === 0) {
            return $result;
        }

        $stmt = $pdo->prepare("
            SELECT id, order_code, customer_name, room, table_no, created_at,
                   CAST((julianday('now') - julianday(created_at)) * 86400 AS INTEGER) AS elapsed
            FROM orders
            WHERE status = 'menunggu'
              AND created_at <= datetime('now', ?)
              AND (reminder_sent_at IS NULL OR reminder_sent_at <= datetime('now', ?))
            ORDER BY created_at ASC
            LIMIT 5
        ");
        $stmt->execute(['-' . $afterSeconds . ' seconds', '-' . $cooldownSeconds . ' seconds']);
        $rows = $stmt->fetchAll();
        if (!$rows) {
            return $result;
        }

        $subs = $pdo->query("SELECT endpoint, p256dh, auth FROM push_subscriptions")->fetchAll();
        if (empty($subs)) {
            return $result;
        }

        // "Klaim" atomik: hanya satu request yang boleh mengirim pengingat
        // untuk pesanan ini dalam jendela cooldown.
        $claim = $pdo->prepare("
            UPDATE orders SET reminder_sent_at = CURRENT_TIMESTAMP
            WHERE id = ? AND status = 'menunggu'
              AND (reminder_sent_at IS NULL OR reminder_sent_at <= datetime('now', ?))
        ");

        foreach ($rows as $o) {
            $claim->execute([$o['id'], '-' . $cooldownSeconds . ' seconds']);
            if ($claim->rowCount() !== 1) {
                continue; // sudah diklaim request lain
            }

            $result['orders']++;
            $minutes = max(2, (int)floor(((int)$o['elapsed']) / 60));
            $where = trim((string)($o['table_no'] ?? ''));
            $who = trim((string)($o['customer_name'] ?? ''));

            $payload = [
                'title' => '⏰ Pesanan Belum Dikonfirmasi!',
                'body'  => ($o['order_code'] ?: 'Pesanan')
                           . ($where !== '' ? ' • ' . $where : '')
                           . ($who !== '' ? ' • ' . $who : '')
                           . ' — sudah menunggu ' . $minutes . ' menit. Segera konfirmasi!',
                'url'   => 'admin.php',
                'tag'   => 'kopor-stale-' . (int)$o['id'],
                'count' => 1,
                'kind'  => 'stale_order',
                'order_id' => (int)$o['id'],
            ];

            foreach ($subs as $s) {
                try {
                    [$code, $respText] = koporSendWebPush($s, $payload);
                } catch (Throwable $e) {
                    error_log('WebPush stale error: ' . $e->getMessage());
                    $result['failed']++;
                    continue;
                }

                if ($code >= 200 && $code < 300) {
                    $result['sent']++;
                } else {
                    $result['failed']++;
                    if ($code === 403 || $code === 404 || $code === 410) {
                        $pdo->prepare("DELETE FROM push_subscriptions WHERE endpoint = ?")
                            ->execute([$s['endpoint']]);
                    }
                }
            }
        }
    } catch (Throwable $e) {
        error_log('WebPush stale reminder error: ' . $e->getMessage());
    }

    return $result;
}

// Inisialisasi sekali saat file dimuat.
koporOpensslConfigPath();
