<?php
// tests/test_api.php

// 1. Test GET products
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['available_only'] = '1';
ob_start();
require __DIR__ . '/../api/products.php';
$out = ob_get_clean();
$json = json_decode($out, true);

if ($json && $json['success'] && count($json['products']) > 0) {
    echo "API Products: OK (" . count($json['products']) . " items)\n";
} else {
    echo "API Products: FAILED\n";
    exit(1);
}
