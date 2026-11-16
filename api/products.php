<?php
// api/products.php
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

function slugify2(string $s): string {
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($s))), '-');
}

function syncProductBeans(PDO $pdo, int $productId, int $allowBeans, array $beanIds): void {
    $pdo->prepare("DELETE FROM product_beans WHERE product_id = ?")->execute([$productId]);
    if ($allowBeans !== 1) {
        return;
    }
    if (empty($beanIds)) {
        // Jika tidak ada pilihan spesifik, tautkan semua beans yang tersedia
        $beanIds = $pdo->query("SELECT id FROM beans WHERE is_available = 1")->fetchAll(PDO::FETCH_COLUMN);
    }
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO product_beans (product_id, bean_id) VALUES (?, ?)");
    foreach ($beanIds as $bid) {
        $stmt->execute([$productId, (int)$bid]);
    }
}

try {
    if ($method === 'GET') {
        $category = $_GET['category'] ?? null;

        $categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();

        $query = "
            SELECT p.*, c.name as category_name, c.slug as category_slug
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE 1=1
        ";
        $params = [];

        if ($category && $category !== 'all') {
            $query .= " AND (c.slug = ? OR c.name = ?)";
            $params[] = $category;
            $params[] = $category;
        }

        $query .= " ORDER BY p.is_available DESC, p.id DESC";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        // Lampirkan beans yang diizinkan per produk + master beans tersedia
        $beansByProduct = [];
        $pids = array_column($products, 'id');
        if (!empty($pids)) {
            $inQuery = implode(',', array_fill(0, count($pids), '?'));
            $stmtBeans = $pdo->prepare("
                SELECT pb.product_id, b.id, b.name, b.is_available
                FROM product_beans pb
                JOIN beans b ON pb.bean_id = b.id
                WHERE pb.product_id IN ($inQuery)
                ORDER BY b.id ASC
            ");
            $stmtBeans->execute($pids);
            foreach ($stmtBeans->fetchAll() as $row) {
                $beansByProduct[$row['product_id']][] = $row;
            }
        }
        foreach ($products as &$prod) {
            $prod['allowed_beans'] = $beansByProduct[$prod['id']] ?? [];
            $prod['allowed_bean_ids'] = array_column($prod['allowed_beans'], 'id');
        }
        unset($prod);

        $availableBeans = $pdo->query("SELECT * FROM beans WHERE is_available = 1 ORDER BY id ASC")->fetchAll();

        jsonResponse([
            'success' => true,
            'categories' => $categories,
            'products' => $products,
            'beans' => $availableBeans
        ]);
    }

    if ($method === 'POST') {
        requireAdminApi();
        // Ambil input dari $_POST (multipart/form-data) atau JSON body
        $input = $_POST;
        if (empty($input)) {
            $raw = file_get_contents('php://input');
            $input = json_decode($raw, true) ?: [];
        }

        $action = $input['action'] ?? $_GET['action'] ?? 'create';

        // 1. Toggle Ketersediaan Stok (Tersedia / Habis)
        if ($action === 'toggle_availability') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID produk tidak valid'], 400);

            $stmt = $pdo->prepare("UPDATE products SET is_available = CASE WHEN is_available = 1 THEN 0 ELSE 1 END WHERE id = ?");
            $stmt->execute([$id]);

            $updated = $pdo->query("SELECT * FROM products WHERE id = " . $id)->fetch();
            $statusText = $updated['is_available'] == 1 ? 'Tersedia' : 'Habis';
            jsonResponse([
                'success' => true,
                'message' => "Status menu diubah menjadi {$statusText}",
                'product' => $updated
            ]);
        }

        // 2. Tambah (Create) atau Edit (Update) Menu Kopi
        if ($action === 'create' || $action === 'update') {
            $name = trim($input['name'] ?? '');
            $categoryId = (int)($input['category_id'] ?? 0);
            $description = trim($input['description'] ?? '');
            $canHot = isset($input['can_hot']) ? (int)$input['can_hot'] : 0;
            $canIce = isset($input['can_ice']) ? (int)$input['can_ice'] : 0;
            $allowSweetness = isset($input['allow_sweetness']) ? (int)$input['allow_sweetness'] : 0;
            $allowShot = isset($input['allow_shot']) ? (int)$input['allow_shot'] : 0;
            $allowBeans = isset($input['allow_beans']) ? (int)$input['allow_beans'] : 0;
            $isAvailable = isset($input['is_available']) ? (int)$input['is_available'] : 1;

            // Normalisasi bean_ids: dukung array, JSON string, atau comma-separated
            $beanIds = $input['bean_ids'] ?? [];
            if (is_string($beanIds)) {
                $decoded = json_decode($beanIds, true);
                $beanIds = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $beanIds)));
            }
            $beanIds = array_values(array_unique(array_map('intval', (array)$beanIds)));
            $beanIds = array_filter($beanIds, fn($v) => $v > 0);

            if (!$name || !$categoryId) {
                jsonResponse(['success' => false, 'message' => 'Nama dan Kategori wajib diisi'], 400);
            }

            // Tangani upload file gambar langsung ke direktori uploads/
            $uploadedImagePath = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $fileTmp = $_FILES['image']['tmp_name'];
                $fileName = $_FILES['image']['name'];
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                if (!in_array($fileExt, $allowedExts)) {
                    jsonResponse(['success' => false, 'message' => 'Format file gambar harus JPG, PNG, atau WEBP'], 400);
                }

                $newFileName = 'coffee_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExt;
                $targetFile = $uploadDir . $newFileName;

                if (move_uploaded_file($fileTmp, $targetFile)) {
                    $uploadedImagePath = 'uploads/' . $newFileName;
                } else {
                    jsonResponse(['success' => false, 'message' => 'Gagal mengunggah file gambar ke direktori server'], 500);
                }
            }

            if ($action === 'create') {
                $finalImagePath = $uploadedImagePath ?: 'https://images.unsplash.com/photo-1541167760496-1628856ab772?w=600&auto=format&fit=crop&q=80';
                
                $stmt = $pdo->prepare("
                    INSERT INTO products (category_id, name, description, price, image_url, can_hot, can_ice, allow_sweetness, allow_shot, allow_beans, is_available)
                    VALUES (?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$categoryId, $name, $description, $finalImagePath, $canHot, $canIce, $allowSweetness, $allowShot, $allowBeans, $isAvailable]);
                $productId = $pdo->lastInsertId();

                syncProductBeans($pdo, (int)$productId, $allowBeans, $beanIds);

                jsonResponse([
                    'success' => true,
                    'message' => 'Menu kopi berhasil ditambahkan ke direktori',
                    'product_id' => $productId,
                    'image_url' => $finalImagePath
                ], 201);
            } else {
                $id = (int)($input['id'] ?? 0);
                if (!$id) jsonResponse(['success' => false, 'message' => 'ID produk tidak valid'], 400);

                if ($uploadedImagePath) {
                    $stmt = $pdo->prepare("
                        UPDATE products
                        SET category_id = ?, name = ?, description = ?, image_url = ?, can_hot = ?, can_ice = ?, allow_sweetness = ?, allow_shot = ?, allow_beans = ?, is_available = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$categoryId, $name, $description, $uploadedImagePath, $canHot, $canIce, $allowSweetness, $allowShot, $allowBeans, $isAvailable, $id]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE products
                        SET category_id = ?, name = ?, description = ?, can_hot = ?, can_ice = ?, allow_sweetness = ?, allow_shot = ?, allow_beans = ?, is_available = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$categoryId, $name, $description, $canHot, $canIce, $allowSweetness, $allowShot, $allowBeans, $isAvailable, $id]);
                }

                syncProductBeans($pdo, (int)$id, $allowBeans, $beanIds);

                jsonResponse([
                    'success' => true,
                    'message' => 'Menu kopi berhasil diperbarui'
                ]);
            }
        }

        // 3. Hapus Menu
        if ($action === 'delete') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID produk tidak valid'], 400);

            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);

            jsonResponse([
                'success' => true,
                'message' => 'Menu kopi berhasil dihapus'
            ]);
        }
    }

    jsonResponse(['success' => false, 'message' => 'Metode HTTP tidak didukung'], 405);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
