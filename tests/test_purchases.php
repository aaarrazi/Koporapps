<?php
// tests/test_purchases.php
require_once __DIR__ . '/../config/database.php';
$pdo = getDB();

$count = $pdo->query("SELECT COUNT(*) FROM purchases")->fetchColumn();
echo "Total purchases seeded: $count\n";

$rows = $pdo->query("SELECT id, item_name, quantity, unit, total_price, purchased_at FROM purchases LIMIT 3")->fetchAll();
foreach ($rows as $r) {
    echo "- #{$r['id']}: {$r['item_name']} ({$r['quantity']} {$r['unit']}) = Rp " . number_format($r['total_price'], 0, ',', '.') . " [{$r['purchased_at']}]\n";
}
