<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDB();
$pdo->exec("
    UPDATE app_settings 
    SET app_name = 'KOPOR', 
        app_tagline = 'Kopi Kantor', 
        app_description = 'Racikan kopi barista kantor gratis untuk temani produktivitas kerja Anda.', 
        barista_status = 'aktif' 
    WHERE id = 1;
    UPDATE products SET is_available = 1;
    UPDATE products SET is_available = 0 WHERE id = 8;
");
echo "Reset Done: Product 8 set to Habis for demo\n";
