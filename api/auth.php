<?php
// api/auth.php - Login / Logout / Status / Ganti kredensial admin
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_guard.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

function jsonResponse($data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

try {
    // Cek status sesi (dipakai admin.php & penjaga API di sisi klien)
    if ($method === 'GET') {
        jsonResponse([
            'success' => true,
            'logged_in' => isAdminLoggedIn(),
            'username' => isAdminLoggedIn() ? currentAdminUsername() : null
        ]);
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $action = $input['action'] ?? 'login';

        // 1. LOGIN — cukup username + password
        if ($action === 'login') {
            $username = trim($input['username'] ?? '');
            $password = $input['password'] ?? '';

            if ($username === '' || $password === '') {
                jsonResponse(['success' => false, 'message' => 'Username dan password wajib diisi'], 400);
            }

            $row = $pdo->query("SELECT admin_username, admin_password_hash FROM app_settings WHERE id = 1")->fetch();
            // Username dibandingkan case-insensitive agar "Admin"/"ADMIN" tetap bisa masuk
            $dbUser = strtolower((string)($row['admin_username'] ?? ''));
            $inUser = strtolower($username);
            $validUser = $row && $dbUser !== '' && $inUser !== '' && strlen($dbUser) === strlen($inUser)
                ? hash_equals($dbUser, $inUser)
                : false;
            $validPass = $row && $row['admin_password_hash']
                ? password_verify($password, $row['admin_password_hash'])
                : false;

            if (!$validUser || !$validPass) {
                // Pesan generik agar tidak membocorkan username mana yang salah
                jsonResponse(['success' => false, 'message' => 'Username atau password salah'], 401);
            }

            session_regenerate_id(true);
            $_SESSION['kopor_admin_logged_in'] = true;
            $_SESSION['kopor_admin_username'] = $row['admin_username'];

            jsonResponse([
                'success' => true,
                'message' => 'Login berhasil. Selamat datang, ' . $row['admin_username'] . '!',
                'username' => $row['admin_username']
            ]);
        }

        // 2. LOGOUT
        if ($action === 'logout') {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params['path'], $params['domain'],
                    $params['secure'], $params['httponly']
                );
            }
            session_destroy();
            jsonResponse(['success' => true, 'message' => 'Berhasil logout']);
        }

        // 3. GANTI KREDENSIAL (butuh login + password lama)
        if ($action === 'change_credentials') {
            requireAdminApi();

            $currentPassword = $input['current_password'] ?? '';
            $newUsername = trim($input['new_username'] ?? '');
            $newPassword = $input['new_password'] ?? '';

            if ($currentPassword === '') {
                jsonResponse(['success' => false, 'message' => 'Password lama wajib diisi'], 400);
            }

            $row = $pdo->query("SELECT admin_username, admin_password_hash FROM app_settings WHERE id = 1")->fetch();
            if (!$row || !password_verify($currentPassword, $row['admin_password_hash'])) {
                jsonResponse(['success' => false, 'message' => 'Password lama salah'], 401);
            }

            $finalUsername = $newUsername !== '' ? $newUsername : $row['admin_username'];
            if ($newPassword !== '') {
                if (strlen($newPassword) < 6) {
                    jsonResponse(['success' => false, 'message' => 'Password baru minimal 6 karakter'], 400);
                }
                $pdo->prepare("UPDATE app_settings SET admin_username = ?, admin_password_hash = ? WHERE id = 1")
                    ->execute([$finalUsername, password_hash($newPassword, PASSWORD_DEFAULT)]);
            } else {
                $pdo->prepare("UPDATE app_settings SET admin_username = ? WHERE id = 1")
                    ->execute([$finalUsername]);
            }

            $_SESSION['kopor_admin_username'] = $finalUsername;
            jsonResponse(['success' => true, 'message' => 'Kredensial admin berhasil diperbarui', 'username' => $finalUsername]);
        }

        jsonResponse(['success' => false, 'message' => 'Aksi tidak dikenali'], 400);
    }

    jsonResponse(['success' => false, 'message' => 'Metode HTTP tidak didukung'], 405);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
