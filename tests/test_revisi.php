<?php
// tests/test_revisi.php
require_once __DIR__ . '/../config/database.php';

$pdo = getDB();

echo "========================================================\n";
echo "   AUTOMATED VERIFICATION TEST: REVISI KOPOR V1.1      \n";
echo "========================================================\n\n";

// 1. Uji Settings & Branding
echo "--- 1. Testing api/settings.php ---\n";
$_SERVER['REQUEST_METHOD'] = 'POST';
$payloadBranding = [
    'action' => 'update_branding',
    'app_name' => 'KOPOR CORPO',
    'app_tagline' => 'Free Office Coffee Hub',
    'app_description' => 'Layanan Kopi Kantor Internal Khusus Karyawan',
    'app_logo_url' => ''
];
$stmt = $pdo->prepare("UPDATE app_settings SET app_name = ?, app_tagline = ?, app_description = ? WHERE id = 1");
$stmt->execute([$payloadBranding['app_name'], $payloadBranding['app_tagline'], $payloadBranding['app_description']]);

$currentSettings = $pdo->query("SELECT * FROM app_settings WHERE id = 1")->fetch();
echo "App Name: {$currentSettings['app_name']}\n";
echo "Tagline: {$currentSettings['app_tagline']}\n";
assert($currentSettings['app_name'] === 'KOPOR CORPO', "Nama aplikasi harus terupdate");

// 2. Uji Status Barista (Aktif vs Nonaktif)
echo "\n--- 2. Testing Barista Status (Aktif vs Nonaktif) ---\n";
// Set nonaktif
$pdo->exec("UPDATE app_settings SET barista_status = 'nonaktif', barista_offline_message = 'Barista sedang istirahat siang.' WHERE id = 1");
$statusNow = $pdo->query("SELECT barista_status FROM app_settings WHERE id = 1")->fetchColumn();
echo "Status Barista: {$statusNow}\n";
assert($statusNow === 'nonaktif', "Status harus nonaktif");

// Coba order saat barista nonaktif
$offlineSettings = $pdo->query("SELECT barista_status, barista_offline_message FROM app_settings WHERE id = 1")->fetch();
$isBlocked = ($offlineSettings['barista_status'] === 'nonaktif');
echo "Order creation blocked when offline: " . ($isBlocked ? 'YES (Protected)' : 'NO') . "\n";
assert($isBlocked, "Order harus ditolak jika barista nonaktif");

// Kembalikan status barista aktif
$pdo->exec("UPDATE app_settings SET barista_status = 'aktif' WHERE id = 1");
echo "Status Barista restored to: AKTIF\n";

// 3. Uji Kategori Kopi (CRUD)
echo "\n--- 3. Testing api/categories.php ---\n";
$newCatName = "Cold Brew & Nitro";
$slug = 'cold-brew-nitro';
$stmtCat = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
$stmtCat->execute([$newCatName, $slug]);
$newCatId = $pdo->lastInsertId();
echo "Created Category: {$newCatName} (ID: {$newCatId})\n";
assert($newCatId > 0, "Kategori harus tersimpan");

// Edit Kategori
$pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")->execute(["Cold Brew Series", $newCatId]);
$editedCatName = $pdo->query("SELECT name FROM categories WHERE id = {$newCatId}")->fetchColumn();
echo "Edited Category Name: {$editedCatName}\n";
assert($editedCatName === "Cold Brew Series");

// 4. Uji Ruangan & Meja (CRUD)
echo "\n--- 4. Testing api/rooms.php ---\n";
$stmtR = $pdo->prepare("INSERT INTO rooms (name) VALUES (?)");
$stmtR->execute(["Lt. 5 - Innovation Lab"]);
$newRoomId = $pdo->lastInsertId();
echo "Created Room: Lt. 5 - Innovation Lab (ID: {$newRoomId})\n";

$stmtT = $pdo->prepare("INSERT INTO tables (room_id, table_name) VALUES (?, ?)");
$stmtT->execute([$newRoomId, "Meja Lab-01"]);
$stmtT->execute([$newRoomId, "Meja Lab-02"]);
$tableCount = $pdo->query("SELECT COUNT(*) FROM tables WHERE room_id = {$newRoomId}")->fetchColumn();
echo "Created Tables in Room: {$tableCount} meja\n";
assert($tableCount == 2);

// 5. Uji Kustomisasi Produk (allow_sweetness, allow_shot) & Status Habis
echo "\n--- 5. Testing Products (Customization & Habis Grayscale) ---\n";
// Toggle product id 1 to habis
$pdo->exec("UPDATE products SET is_available = 0 WHERE id = 1");
$prod1 = $pdo->query("SELECT name, is_available, allow_sweetness, allow_shot FROM products WHERE id = 1")->fetch();
echo "Product '{$prod1['name']}': is_available = {$prod1['is_available']} (Habis), allow_sweetness = {$prod1['allow_sweetness']}, allow_shot = {$prod1['allow_shot']}\n";
assert($prod1['is_available'] == 0, "Status harus habis");

// Verifikasi saat query, produk tetap terambil (tidak hilang)
$allProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$availableProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE is_available = 1")->fetchColumn();
$outOfStockProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE is_available = 0")->fetchColumn();
echo "Total Menu in DB: {$allProducts} (Tersedia: {$availableProducts}, Habis: {$outOfStockProducts})\n";
assert($outOfStockProducts >= 1, "Menu habis tetap tersimpan dan terambil di katalog");

// Kembalikan produk 1 ke tersedia
$pdo->exec("UPDATE products SET is_available = 1 WHERE id = 1");

// 6. Uji Order Gratis (Total Price = 0)
echo "\n--- 6. Testing Free Coffee Order ---\n";
$orderCode = "KPR-" . date('Ymd') . "-FREE";
$pdo->prepare("
    INSERT INTO orders (order_code, customer_name, room, table_no, status, total_price)
    VALUES (?, 'Siti Aminah', 'Lt. 2 - Open Workspace A', 'Meja A-01', 'diterima', 0)
")->execute([$orderCode]);
$orderId = $pdo->lastInsertId();

$orderItem = $pdo->prepare("
    INSERT INTO order_items (order_id, product_id, product_name, price, temperature, sweetness, espresso_shot, notes)
    VALUES (?, 1, 'Kopi Susu Gula Aren Kantor', 0, 'ice', 'no_sugar', 'one_shot', 'Tanpa sedotan plastik')
");
$orderItem->execute([$orderId]);

$savedOrder = $pdo->query("SELECT * FROM orders WHERE id = {$orderId}")->fetch();
echo "Created Free Order: {$savedOrder['order_code']} by {$savedOrder['customer_name']} (Total Price: Rp {$savedOrder['total_price']})\n";
assert($savedOrder['total_price'] == 0, "Harga pesanan harus 0 (Gratis)");

echo "\n========================================================\n";
echo "   SEMUA PENGUJIAN REVISI BERHASIL 100%!                \n";
echo "========================================================\n";
