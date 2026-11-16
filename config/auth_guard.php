<?php
// config/auth_guard.php - Helper sesi login admin
// Dipakai oleh admin.php (gate halaman) dan api/* (proteksi aksi mutasi).

if (session_status() === PHP_SESSION_NONE) {
    // Sesi admin dibuat bertahan lama (30 hari) supaya PWA tidak logout sendiri
    // saat aplikasi ditutup / HP restart. Logout hanya terjadi bila admin menekan tombol logout.
    $sessionLifetime = 60 * 60 * 24 * 30;
    ini_set('session.gc_maxlifetime', (string)$sessionLifetime);
    ini_set('session.use_strict_mode', '1');

    // Simpan file sesi di folder khusus milik aplikasi agar tidak ikut dibersihkan
    // oleh garbage collector aplikasi lain di shared hosting (yang pakai default 24 menit).
    $sessionDir = __DIR__ . '/sessions';
    if (!is_dir($sessionDir)) { @mkdir($sessionDir, 0775, true); }
    if (is_dir($sessionDir) && is_writable($sessionDir)) {
        session_save_path($sessionDir);
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    session_set_cookie_params([
        'lifetime' => $sessionLifetime,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function isAdminLoggedIn(): bool {
    return !empty($_SESSION['kopor_admin_logged_in']);
}

function currentAdminUsername(): string {
    return $_SESSION['kopor_admin_username'] ?? 'admin';
}

// Untuk API: tolak dengan 401 JSON bila belum login.
function requireAdminApi(): void {
    if (!isAdminLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => false,
            'message' => 'Sesi berakhir. Silakan login ulang sebagai admin.',
            'need_login' => true
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
