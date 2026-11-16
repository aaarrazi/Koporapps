<?php
// api/settings.php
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

// Simpan file gambar upload dengan aman (validasi ekstensi + tipe MIME asli).
// Mengembalikan path relatif ('uploads/xxx.png') atau null bila gagal/tidak valid.
function koporSaveImageUpload(array $file, string $prefix): ?string {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!array_key_exists($ext, $allowed)) {
        return null;
    }
    // Verifikasi bahwa file benar-benar gambar (bukan skrip yang di-rename)
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || empty($info['mime']) || !in_array(strtolower($info['mime']), array_values($allowed), true)) {
        return null;
    }

    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }

    $newFileName = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
        return null;
    }
    return 'uploads/' . $newFileName;
}

try {
    if ($method === 'GET') {
        $stmt = $pdo->query("SELECT * FROM app_settings WHERE id = 1");
        $settings = $stmt->fetch();

        if ($settings) {
            $settings['tip_options'] = json_decode($settings['tip_options'] ?: '[]', true);
            $settings['tip_enabled'] = (int)$settings['tip_enabled'];
            $settings['customer_texts'] = array_merge(
                koporCustomerTextDefaults(),
                (array)(json_decode($settings['customer_texts'] ?: '{}', true) ?: [])
            );
        }

        jsonResponse([
            'success' => true,
            'settings' => $settings
        ]);
    }

    if ($method === 'POST') {
        requireAdminApi();
        $input = $_POST;
        if (empty($input)) {
            $raw = file_get_contents('php://input');
            $input = json_decode($raw, true) ?: [];
        }

        $action = $input['action'] ?? 'update_all';

        // 1. Toggle / Ubah Status Barista (Aktif vs Nonaktif)
        if ($action === 'update_barista_status') {
            $status = trim($input['status'] ?? 'aktif');
            $msg = trim($input['message'] ?? 'Barista sedang di luar / tidak masuk. Pemesanan kopi sementara ditutup.');

            $stmt = $pdo->prepare("
                UPDATE app_settings 
                SET barista_status = ?, barista_offline_message = ?
                WHERE id = 1
            ");
            $stmt->execute([$status, $msg]);

            jsonResponse([
                'success' => true,
                'message' => 'Status barista berhasil diubah menjadi: ' . strtoupper($status),
                'barista_status' => $status
            ]);
        }

        // 2. Kustomisasi Branding (Nama, Tagline, Deskripsi, Upload File Logo)
        if ($action === 'update_branding') {
            $appName = trim($input['app_name'] ?? 'KOPOR');
            $appTagline = trim($input['app_tagline'] ?? 'Kopi Kantor');
            $appDesc = trim($input['app_description'] ?? 'Layanan Kopi Meja Kerja');

            $uploadedLogo = koporSaveImageUpload($_FILES['logo'] ?? [], 'logo');

            if ($uploadedLogo) {
                $stmt = $pdo->prepare("
                    UPDATE app_settings 
                    SET app_name = ?, app_tagline = ?, app_description = ?, app_logo_url = ?
                    WHERE id = 1
                ");
                $stmt->execute([$appName, $appTagline, $appDesc, $uploadedLogo]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE app_settings 
                    SET app_name = ?, app_tagline = ?, app_description = ?
                    WHERE id = 1
                ");
                $stmt->execute([$appName, $appTagline, $appDesc]);
            }

            jsonResponse([
                'success' => true,
                'message' => 'Kustomisasi tampilan berhasil disimpan'
            ]);
        }

        // 3. Kustomisasi Tip & Upload Barcode QRIS File
        if ($action === 'update_tips') {
            $tipEnabled = isset($input['tip_enabled']) ? (int)$input['tip_enabled'] : 1;
            $tipOptions = $input['tip_options'] ?? [2000, 5000, 10000, 20000];

            if (is_string($tipOptions)) {
                $decoded = json_decode($tipOptions, true);
                if (is_array($decoded)) {
                    $tipOptions = $decoded;
                } else {
                    $tipOptions = array_filter(array_map('intval', explode(',', $tipOptions)));
                }
            }

            $tipOptionsJson = json_encode(array_values(array_filter(array_map('intval', (array)$tipOptions))));

            $uploadedQris = koporSaveImageUpload($_FILES['qris_file'] ?? [], 'qris');

            if ($uploadedQris) {
                $stmt = $pdo->prepare("
                    UPDATE app_settings 
                    SET tip_enabled = ?, tip_options = ?, qris_image_url = ?
                    WHERE id = 1
                ");
                $stmt->execute([$tipEnabled, $tipOptionsJson, $uploadedQris]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE app_settings 
                    SET tip_enabled = ?, tip_options = ?
                    WHERE id = 1
                ");
                $stmt->execute([$tipEnabled, $tipOptionsJson]);
            }

            jsonResponse([
                'success' => true,
                'message' => 'Pengaturan uang tip & QRIS berhasil disimpan'
            ]);
        }

        // 4. Kustomisasi semua teks/deskripsi halaman customer
        if ($action === 'update_customer_texts') {
            $texts = $input['texts'] ?? [];
            if (is_string($texts)) {
                $texts = json_decode($texts, true) ?: [];
            }

            $defaults = koporCustomerTextDefaults();
            $clean = [];
            foreach ($defaults as $key => $def) {
                if (array_key_exists($key, (array)$texts)) {
                    $clean[$key] = trim((string)$texts[$key]);
                }
            }

            $pdo->prepare("UPDATE app_settings SET customer_texts = ? WHERE id = 1")
                ->execute([json_encode($clean, JSON_UNESCAPED_UNICODE)]);

            jsonResponse([
                'success' => true,
                'message' => 'Teks halaman customer berhasil disimpan',
                'customer_texts' => array_merge($defaults, $clean)
            ]);
        }

        jsonResponse(['success' => false, 'message' => 'Aksi tidak dikenali'], 400);
    }

    jsonResponse(['success' => false, 'message' => 'Metode HTTP tidak didukung'], 405);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
