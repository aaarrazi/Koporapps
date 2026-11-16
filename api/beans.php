<?php
// api/beans.php - Master Pilihan Beans / Biji Kopi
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

function slugify(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-');
}

try {
    if ($method === 'GET') {
        $onlyAvailable = ($_GET['available'] ?? '') === '1';
        $sql = "SELECT b.*, (SELECT COUNT(*) FROM product_beans pb WHERE pb.bean_id = b.id) as product_count
                FROM beans b";
        if ($onlyAvailable) {
            $sql .= " WHERE b.is_available = 1";
        }
        $sql .= " ORDER BY b.is_available DESC, b.id ASC";
        $beans = $pdo->query($sql)->fetchAll();

        jsonResponse(['success' => true, 'beans' => $beans]);
    }

    if ($method === 'POST') {
        requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $action = $input['action'] ?? '';

        if ($action === 'create' || $action === 'update') {
            $name = trim($input['name'] ?? '');
            $description = trim($input['description'] ?? '');
            $isAvailable = isset($input['is_available']) ? (int)$input['is_available'] : 1;

            if ($name === '') {
                jsonResponse(['success' => false, 'message' => 'Nama beans wajib diisi'], 400);
            }

            if ($action === 'create') {
                try {
                    $stmt = $pdo->prepare("INSERT INTO beans (name, description, is_available) VALUES (?, ?, ?)");
                    $stmt->execute([$name, $description, $isAvailable]);
                } catch (PDOException $e) {
                    jsonResponse(['success' => false, 'message' => 'Nama beans sudah digunakan'], 400);
                }
                // Otomatis tautkan ke semua menu yang allow_beans = 1
                $newId = (int)$pdo->lastInsertId();
                if ($isAvailable === 1) {
                    $pids = $pdo->query("SELECT id FROM products WHERE allow_beans = 1")->fetchAll(PDO::FETCH_COLUMN);
                    $stmtRel = $pdo->prepare("INSERT OR IGNORE INTO product_beans (product_id, bean_id) VALUES (?, ?)");
                    foreach ($pids as $pid) {
                        $stmtRel->execute([$pid, $newId]);
                    }
                }
                jsonResponse(['success' => true, 'message' => 'Pilihan beans berhasil ditambahkan', 'id' => $newId], 201);
            } else {
                $id = (int)($input['id'] ?? 0);
                if (!$id) jsonResponse(['success' => false, 'message' => 'ID beans tidak valid'], 400);
                try {
                    $stmt = $pdo->prepare("UPDATE beans SET name = ?, description = ?, is_available = ? WHERE id = ?");
                    $stmt->execute([$name, $description, $isAvailable, $id]);
                } catch (PDOException $e) {
                    jsonResponse(['success' => false, 'message' => 'Nama beans sudah digunakan'], 400);
                }
                jsonResponse(['success' => true, 'message' => 'Pilihan beans berhasil diperbarui']);
            }
        }

        if ($action === 'toggle_availability') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID beans tidak valid'], 400);
            $pdo->prepare("UPDATE beans SET is_available = CASE WHEN is_available = 1 THEN 0 ELSE 1 END WHERE id = ?")->execute([$id]);
            $updated = $pdo->query("SELECT * FROM beans WHERE id = " . $id)->fetch();
            jsonResponse([
                'success' => true,
                'message' => 'Status beans diubah menjadi ' . ($updated['is_available'] == 1 ? 'Tersedia' : 'Nonaktif'),
                'bean' => $updated
            ]);
        }

        if ($action === 'delete') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID beans tidak valid'], 400);
            $pdo->prepare("DELETE FROM beans WHERE id = ?")->execute([$id]);
            jsonResponse(['success' => true, 'message' => 'Pilihan beans berhasil dihapus']);
        }

        jsonResponse(['success' => false, 'message' => 'Aksi POST tidak dikenali'], 400);
    }

    jsonResponse(['success' => false, 'message' => 'Metode HTTP tidak didukung'], 405);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
