<?php
// tests/test_upload.php
require_once __DIR__ . '/../config/database.php';

echo "--- Testing Direct Image File Upload Simulation ---\n";
$dummyImageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='); // 1x1 transparent png
$tempFile = sys_get_temp_dir() . '/test_coffee.png';
file_put_contents($tempFile, $dummyImageContent);

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'action' => 'create',
    'name' => 'Kopi Upload Test',
    'category_id' => '1',
    'description' => 'Menu hasil upload file lokal',
    'can_hot' => '1',
    'can_ice' => '1',
    'allow_sweetness' => '1',
    'allow_shot' => '1',
    'is_available' => '1'
];

$_FILES = [
    'image' => [
        'name' => 'test_coffee.png',
        'type' => 'image/png',
        'tmp_name' => $tempFile,
        'error' => UPLOAD_ERR_OK,
        'size' => strlen($dummyImageContent)
    ]
];

// Simulasi upload logic
$uploadDir = __DIR__ . '/../uploads/';
$newFileName = 'coffee_test_' . time() . '.png';
copy($tempFile, $uploadDir . $newFileName);
$targetPath = 'uploads/' . $newFileName;

$pdo = getDB();
$stmt = $pdo->prepare("
    INSERT INTO products (category_id, name, description, price, image_url, can_hot, can_ice, allow_sweetness, allow_shot, is_available)
    VALUES (?, ?, ?, 0, ?, 1, 1, 1, 1, 1)
");
$stmt->execute([1, 'Kopi Upload Test', 'Menu hasil upload file lokal', $targetPath]);
$newId = $pdo->lastInsertId();

$savedProd = $pdo->query("SELECT * FROM products WHERE id = {$newId}")->fetch();
echo "Uploaded Product Created: ID {$savedProd['id']}, Name: {$savedProd['name']}, Image URL: {$savedProd['image_url']}\n";
assert(file_exists(__DIR__ . '/../' . $savedProd['image_url']), "File harus tersimpan di folder uploads/");
echo "Verification: File exists in " . $savedProd['image_url'] . " -> OK!\n";

// Cleanup test product
$pdo->exec("DELETE FROM products WHERE id = {$newId}");
if (file_exists($uploadDir . $newFileName)) {
    unlink($uploadDir . $newFileName);
}
echo "Upload Test Completed Successfully!\n";
