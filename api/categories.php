<?php
// api/categories.php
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
    if ($method === 'GET') {
        $stmt = $pdo->query("
            SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count
            FROM categories c
            ORDER BY c.id ASC
        ");
        $categories = $stmt->fetchAll();

        jsonResponse([
            'success' => true,
            'categories' => $categories
        ]);
    }

    if ($method === 'POST') {
        requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $action = $input['action'] ?? 'create';

        if ($action === 'create') {
            $name = trim($input['name'] ?? '');
            if (!$name) jsonResponse(['success' => false, 'message' => 'Nama kategori wajib diisi'], 400);

            // Generate slug
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
            if (!$slug) $slug = 'cat-' . time();

            // Cek apakah slug sudah ada
            $check = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
            $check->execute([$slug]);
            if ($check->fetch()) {
                $slug .= '-' . rand(10, 99);
            }

            $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
            $stmt->execute([$name, $slug]);

            jsonResponse([
                'success' => true,
                'message' => 'Kategori kopi berhasil ditambahkan',
                'category_id' => $pdo->lastInsertId()
            ], 201);
        }

        if ($action === 'update') {
            $id = (int)($input['id'] ?? 0);
            $name = trim($input['name'] ?? '');
            if (!$id || !$name) jsonResponse(['success' => false, 'message' => 'ID dan Nama kategori wajib diisi'], 400);

            $stmt = $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?");
            $stmt->execute([$name, $id]);

            jsonResponse([
                'success' => true,
                'message' => 'Kategori kopi berhasil diperbarui'
            ]);
        }

        if ($action === 'delete') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID kategori tidak valid'], 400);

            // Cek apakah kategori ada produknya
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $stmtCount->execute([$id]);
            $count = (int)$stmtCount->fetchColumn();

            if ($count > 0) {
                jsonResponse(['success' => false, 'message' => "Kategori tidak dapat dihapus karena masih digunakan oleh {$count} menu kopi. Pindahkan atau hapus menu tersebut terlebih dahulu."], 400);
            }

            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);

            jsonResponse([
                'success' => true,
                'message' => 'Kategori kopi berhasil dihapus'
            ]);
        }

        jsonResponse(['success' => false, 'message' => 'Aksi tidak dikenali'], 400);
    }

    jsonResponse(['success' => false, 'message' => 'Metode HTTP tidak didukung'], 405);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
