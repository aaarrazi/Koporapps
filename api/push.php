<?php
// api/push.php — Registrasi langganan Web Push & info kunci VAPID.
// Notifikasi dikirim otomatis oleh server saat pesanan baru masuk (lihat api/orders.php),
// sehingga notifikasi tetap muncul walau PWA admin dalam keadaan tertutup.
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/webpush.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

function jsonResponse($data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

try {
    if ($method === 'GET') {
        // Kunci publik VAPID boleh diakses publik (memang kunci publik).
        jsonResponse([
            'success'    => true,
            'public_key' => koporVapidKeys()['public'],
            'enabled'    => true,
        ]);
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) { $input = $_POST; }
        $action = $input['action'] ?? '';

        // Semua aksi registrasi wajib admin (halaman admin sudah login).
        requireAdminApi();

        if ($action === 'subscribe') {
            $sub = $input['subscription'] ?? [];
            $endpoint = trim($sub['endpoint'] ?? '');
            $p256dh   = trim($sub['keys']['p256dh'] ?? '');
            $auth     = trim($sub['keys']['auth'] ?? '');

            if ($endpoint === '' || $p256dh === '' || $auth === '') {
                jsonResponse(['success' => false, 'message' => 'Data subscription tidak lengkap'], 400);
            }

            $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
            $stmt = $pdo->prepare("
                INSERT INTO push_subscriptions (endpoint, p256dh, auth, user_agent, created_at, last_seen_at)
                VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ON CONFLICT(endpoint) DO UPDATE SET
                    p256dh = excluded.p256dh,
                    auth = excluded.auth,
                    user_agent = excluded.user_agent,
                    last_seen_at = CURRENT_TIMESTAMP
            ");
            $stmt->execute([$endpoint, $p256dh, $auth, $ua]);

            $total = (int)$pdo->query("SELECT COUNT(*) FROM push_subscriptions")->fetchColumn();
            jsonResponse(['success' => true, 'message' => 'Perangkat berhasil didaftarkan untuk notifikasi.', 'devices' => $total]);
        }

        if ($action === 'unsubscribe') {
            $endpoint = trim(($input['endpoint'] ?? ''));
            if ($endpoint !== '') {
                $pdo->prepare("DELETE FROM push_subscriptions WHERE endpoint = ?")->execute([$endpoint]);
            }
            jsonResponse(['success' => true, 'message' => 'Perangkat dinonaktifkan dari notifikasi.']);
        }

        // Kirim notifikasi uji ke semua perangkat terdaftar (tanpa perlu buka apps).
        if ($action === 'test') {
            $r = koporNotifyNewOrderPush([
                'body'  => 'Notifikasi uji dari Kopor Barista Station. Web Push aktif! 🎉',
                'count' => 1,
            ]);
            jsonResponse([
                'success' => true,
                'message' => "Uji kirim: {$r['sent']} terkirim, {$r['failed']} gagal (dari {$r['total']} perangkat).",
                'result'  => $r,
            ]);
        }

        // Diagnostik lengkap: status kunci, jumlah perangkat, hasil kirim, dan arti kode.
        if ($action === 'diagnose') {
            $keys = koporVapidKeys();
            $subs = $pdo->query("SELECT id, endpoint, user_agent, created_at, last_seen_at FROM push_subscriptions ORDER BY id DESC")->fetchAll();

            $send = null;
            if (!empty($subs)) {
                $send = koporNotifyNewOrderPush([
                    'body'  => 'Diagnostik Kopor: notifikasi uji dari server.',
                    'count' => 1,
                ]);
            }

            $meaning = [
                201 => 'Berhasil dikirim ke push service',
                200 => 'Berhasil',
                400 => 'Payload/header ditolak',
                401 => 'VAPID tidak valid (tanda tangan/kunci salah)',
                403 => 'Kunci VAPID tidak cocok — perangkat perlu daftar ulang',
                404 => 'Subscription kedaluwarsa',
                410 => 'Subscription tidak aktif lagi — daftar ulang',
                413 => 'Payload terlalu besar',
                429 => 'Terlalu banyak permintaan',
            ];

            $devices = array_map(function ($s) {
                $host = parse_url($s['endpoint'], PHP_URL_HOST) ?: '-';
                return [
                    'id'           => (int)$s['id'],
                    'host'         => $host,
                    'user_agent'   => $s['user_agent'],
                    'created_at'   => $s['created_at'],
                    'last_seen_at' => $s['last_seen_at'],
                ];
            }, $subs);

            $details = [];
            if ($send && !empty($send['details'])) {
                foreach ($send['details'] as $d) {
                    $details[] = [
                        'code'    => $d['code'],
                        'meaning' => $meaning[$d['code']] ?? 'Kode tidak dikenal',
                        'message' => $d['message'],
                    ];
                }
            }

            jsonResponse([
                'success'         => true,
                'vapid_public'    => substr($keys['public'], 0, 16) . '…',
                'vapid_stored_in' => 'database (push_config)',
                'device_count'    => count($subs),
                'devices'         => $devices,
                'send'            => $send,
                'send_details'    => $details,
                'hints'           => [
                    'Pastikan izin notifikasi browser = Allow (bukan Block).',
                    'Di Android: Setelan > Aplikasi > Chrome > Notifikasi harus aktif.',
                    'Jangan aktifkan mode "Jangan Ganggu" (Do Not Disturb).',
                    'Notifikasi tidak muncul bila aplikasi sedang dibuka di depan (perilaku browser).',
                    'Buka aplikasi sekali agar perangkat terdaftar, lalu tutup dan uji lagi.',
                ],
            ]);
        }

        if ($action === 'devices') {
            $total = (int)$pdo->query("SELECT COUNT(*) FROM push_subscriptions")->fetchColumn();
            jsonResponse(['success' => true, 'devices' => $total]);
        }

        jsonResponse(['success' => false, 'message' => 'Aksi tidak dikenali'], 400);
    }

    jsonResponse(['success' => false, 'message' => 'Metode HTTP tidak didukung'], 405);

} catch (Throwable $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
