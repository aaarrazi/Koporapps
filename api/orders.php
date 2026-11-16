<?php
// api/orders.php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/webpush.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

function jsonResponse($data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Kirim respons ke browser lebih dulu, lalu jalankan tugas berat (mis. Web Push)
// tanpa membuat customer/admin menunggu.
function jsonResponseThen($data, int $status, callable $after) {
    ignore_user_abort(true);
    if (function_exists('set_time_limit')) { @set_time_limit(30); }

    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        if (ob_get_level() > 0) { @ob_end_flush(); }
        @flush();
    }

    try {
        $after();
    } catch (Throwable $e) {
        error_log('Post-response task error: ' . $e->getMessage());
    }
    exit;
}

try {
    if ($method === 'GET') {
        $orderCode = $_GET['order_code'] ?? null;
        $orderId = (int)($_GET['order_id'] ?? 0);
        $view = $_GET['view'] ?? 'customer';

        // 1. Single Order Tracking (Customer)
        if ($orderCode || $orderId > 0) {
            $sql = "SELECT o.*, f.rating as feedback_rating, f.comments as feedback_comments, f.tip_amount as feedback_tip
                    FROM orders o
                    LEFT JOIN feedbacks f ON o.id = f.order_id
                    WHERE " . ($orderId > 0 ? "o.id = ?" : "o.order_code = ?");
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$orderId > 0 ? $orderId : $orderCode]);
            $order = $stmt->fetch();

            if (!$order) {
                jsonResponse(['success' => false, 'message' => 'Pesanan tidak ditemukan'], 404);
            }

            // Ambil item pesanan
            $stmtItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $stmtItems->execute([$order['id']]);
            $order['items'] = $stmtItems->fetchAll();

            jsonResponseThen([
                'success' => true,
                'order' => $order
            ], 200, function () {
                // Pengingat ke barista bila pesanan masih "menunggu" > 2 menit.
                // Dipicu oleh polling customer, jadi tetap jalan walau PWA admin tertutup.
                koporNotifyStaleOrdersPush();
            });
        }

        // 2. Admin View: antrean aktif + pesanan selesai hari ini (WIB)
        if ($view === 'admin') {
            requireAdminApi();
            $statusFilter = $_GET['status'] ?? 'all';
            $limit = min(300, max(1, (int)($_GET['limit'] ?? 150)));
            [$todayStart, $todayEnd] = koporLocalDayUtcRange();

            $sql = "
                SELECT o.*, 
                       f.rating as feedback_rating, f.comments as feedback_comments, f.tip_amount as feedback_tip,
                       (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as total_items,
                       (SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE order_id = o.id) as total_cups
                FROM orders o
                LEFT JOIN feedbacks f ON o.id = f.order_id
            ";
            $params = [];

            if ($statusFilter !== 'all') {
                $sql .= " WHERE o.status = ?";
                $params[] = $statusFilter;
            } else {
                // Kanban hanya menampilkan antrean aktif + yang selesai HARI INI.
                // Riwayat selesai lama diambil lewat view=history.
                $sql .= " WHERE (o.status IN ('menunggu','diterima','diproses','diantar')
                          OR (o.status = 'selesai' AND o.completed_at BETWEEN ? AND ?))";
                $params[] = $todayStart;
                $params[] = $todayEnd;
            }

            $sql .= " ORDER BY CASE o.status 
                        WHEN 'menunggu' THEN 0
                        WHEN 'diterima' THEN 1 
                        WHEN 'diproses' THEN 2 
                        WHEN 'diantar' THEN 3 
                        WHEN 'selesai' THEN 4 
                        ELSE 5 END ASC, o.id DESC LIMIT ?";
            $params[] = $limit;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $orders = $stmt->fetchAll();

            $orderIds = array_column($orders, 'id');
            $itemsByOrder = [];
            if (!empty($orderIds)) {
                $inQuery = implode(',', array_fill(0, count($orderIds), '?'));
                $stmtItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($inQuery) ORDER BY id ASC");
                $stmtItems->execute($orderIds);
                $allOrderItems = $stmtItems->fetchAll();
                foreach ($allOrderItems as $item) {
                    $itemsByOrder[$item['order_id']][] = $item;
                }
            }

            foreach ($orders as &$ord) {
                $ord['items'] = $itemsByOrder[$ord['id']] ?? [];
            }
            unset($ord);

            $countsStmt = $pdo->prepare("
                SELECT
                    SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
                    SUM(CASE WHEN status = 'diterima' THEN 1 ELSE 0 END) AS diterima,
                    SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) AS diproses,
                    SUM(CASE WHEN status = 'diantar'  THEN 1 ELSE 0 END) AS diantar,
                    SUM(CASE WHEN status = 'selesai' AND completed_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS selesai,
                    SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai_total
                FROM orders
            ");
            $countsStmt->execute([$todayStart, $todayEnd]);
            $countsRow = $countsStmt->fetch() ?: [];
            $counts = [];
            foreach (['menunggu', 'diterima', 'diproses', 'diantar', 'selesai', 'selesai_total'] as $k) {
                $counts[$k] = (int)($countsRow[$k] ?? 0);
            }

            jsonResponseThen([
                'success' => true,
                'counts' => $counts,
                'orders' => $orders
            ], 200, function () {
                koporNotifyStaleOrdersPush();
            });
        }

        // 3. Riwayat pesanan selesai / dibatalkan (dengan filter tanggal & pencarian)
        if ($view === 'history') {
            requireAdminApi();
            $from   = trim($_GET['from'] ?? '');
            $to     = trim($_GET['to'] ?? '');
            $q      = trim($_GET['q'] ?? '');
            $status = trim($_GET['status'] ?? 'selesai');
            $limit  = min(500, max(1, (int)($_GET['limit'] ?? 200)));

            $where  = [];
            $params = [];

            if ($status !== '' && $status !== 'all') {
                $where[]  = "o.status = ?";
                $params[] = $status;
            }
            if ($from !== '') {
                [$start] = koporLocalDayUtcRange($from);
                $where[]  = "COALESCE(o.completed_at, o.updated_at) >= ?";
                $params[] = $start;
            }
            if ($to !== '') {
                [, $end] = koporLocalDayUtcRange($to);
                $where[]  = "COALESCE(o.completed_at, o.updated_at) <= ?";
                $params[] = $end;
            }
            if ($q !== '') {
                $where[] = "(o.order_code LIKE ? OR o.customer_name LIKE ? OR o.room LIKE ? OR o.table_no LIKE ?
                             OR EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id = o.id AND oi.product_name LIKE ?))";
                $like = '%' . $q . '%';
                for ($i = 0; $i < 5; $i++) { $params[] = $like; }
            }
            $whereClause = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

            $summaryStmt = $pdo->prepare("
                SELECT COUNT(*) AS total_orders,
                       COALESCE(AVG(f.rating), 0) AS avg_rating,
                       COALESCE(SUM(o.tip_amount + COALESCE(f.tip_amount, 0)), 0) AS total_tips,
                       COALESCE(SUM((SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE order_id = o.id)), 0) AS total_cups
                FROM orders o
                LEFT JOIN feedbacks f ON o.id = f.order_id
                $whereClause
            ");
            $summaryStmt->execute($params);
            $summary = $summaryStmt->fetch() ?: [];

            $sql = "
                SELECT o.*,
                       f.rating as feedback_rating, f.comments as feedback_comments, f.tip_amount as feedback_tip,
                       (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as total_items,
                       (SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE order_id = o.id) as total_cups
                FROM orders o
                LEFT JOIN feedbacks f ON o.id = f.order_id
                $whereClause
                ORDER BY COALESCE(o.completed_at, o.updated_at) DESC, o.id DESC
                LIMIT ?
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array_merge($params, [$limit]));
            $orders = $stmt->fetchAll();

            $orderIds = array_column($orders, 'id');
            $itemsByOrder = [];
            if (!empty($orderIds)) {
                $inQuery = implode(',', array_fill(0, count($orderIds), '?'));
                $stmtItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($inQuery) ORDER BY id ASC");
                $stmtItems->execute($orderIds);
                foreach ($stmtItems->fetchAll() as $item) {
                    $itemsByOrder[$item['order_id']][] = $item;
                }
            }
            foreach ($orders as &$ord) {
                $ord['items'] = $itemsByOrder[$ord['id']] ?? [];
            }
            unset($ord);

            jsonResponse([
                'success' => true,
                'summary' => [
                    'total_orders' => (int)($summary['total_orders'] ?? 0),
                    'total_cups'   => (int)round((float)($summary['total_cups'] ?? 0)),
                    'avg_rating'   => round((float)($summary['avg_rating'] ?? 0), 1),
                    'total_tips'   => (int)($summary['total_tips'] ?? 0),
                ],
                'orders' => $orders
            ]);
        }

        jsonResponse(['success' => false, 'message' => 'Parameter tidak lengkap'], 400);
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $action = $input['action'] ?? 'create';

        // Update status oleh Admin (diterima -> diproses -> diantar -> selesai)
        if ($action === 'update_status') {
            requireAdminApi();
            $orderId = (int)($input['order_id'] ?? 0);
            $newStatus = trim($input['status'] ?? '');

            $validStatuses = ['menunggu', 'diterima', 'diproses', 'diantar', 'selesai', 'dibatalkan'];
            if (!$orderId || !in_array($newStatus, $validStatuses, true)) {
                jsonResponse(['success' => false, 'message' => 'Data status tidak valid'], 400);
            }

            $stmt = $pdo->prepare(
                $newStatus === 'selesai'
                    ? "UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP, completed_at = CURRENT_TIMESTAMP WHERE id = ?"
                    : "UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP, completed_at = NULL WHERE id = ?"
            );
            $stmt->execute([$newStatus, $orderId]);

            jsonResponse([
                'success' => true,
                'message' => 'Status pesanan berhasil diubah menjadi ' . $newStatus,
                'new_status' => $newStatus
            ]);
        }

        // Customer Membuat Pesanan Baru
        if ($action === 'create') {
            // Cek apakah barista sedang aktif
            $settings = $pdo->query("SELECT barista_status, barista_offline_message FROM app_settings WHERE id = 1")->fetch();
            if ($settings && $settings['barista_status'] === 'nonaktif') {
                jsonResponse([
                    'success' => false,
                    'message' => $settings['barista_offline_message'] ?: 'Barista sedang di luar / tidak masuk. Pemesanan kopi sementara ditutup.'
                ], 403);
            }

            $customerName = trim($input['customer_name'] ?? '');
            $room = trim($input['room'] ?? '');
            $tableNo = trim($input['table_no'] ?? '');
            $items = $input['items'] ?? [];

            if (empty($customerName)) {
                jsonResponse(['success' => false, 'message' => 'Nama Pemesan wajib diisi!'], 400);
            }
            if (empty($room) || empty($tableNo)) {
                jsonResponse(['success' => false, 'message' => 'Ruangan dan Nomor Meja harus teridentifikasi!'], 400);
            }
            if (empty($items) || !is_array($items)) {
                jsonResponse(['success' => false, 'message' => 'Pilih minimal satu menu kopi!'], 400);
            }

            // Validasi apakah ada item yang berstatus habis
            foreach ($items as $it) {
                if (!empty($it['product_id'])) {
                    $prodCheck = $pdo->prepare("SELECT name, is_available FROM products WHERE id = ?");
                    $prodCheck->execute([(int)$it['product_id']]);
                    $p = $prodCheck->fetch();
                    if ($p && $p['is_available'] == 0) {
                        jsonResponse([
                            'success' => false,
                            'message' => "Maaf, menu {$p['name']} baru saja habis. Silakan pilih menu lain."
                        ], 400);
                    }
                }
            }

            $pdo->beginTransaction();

            $datePrefix = date('Ymd');
            $randomCode = strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
            $orderCode = "KPR-{$datePrefix}-{$randomCode}";

            $stmtOrder = $pdo->prepare("
                INSERT INTO orders (order_code, customer_name, room, table_no, status, total_price, created_at, updated_at)
                VALUES (?, ?, ?, ?, 'menunggu', 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $stmtOrder->execute([$orderCode, $customerName, $room, $tableNo]);
            $orderId = $pdo->lastInsertId();

            // Normalisasi item + kuantitas (1..50 cup per item).
            $normalizedItems = [];
            foreach ($items as $it) {
                $normalizedItems[] = [
                    'product_id'    => !empty($it['product_id']) ? (int)$it['product_id'] : null,
                    'product_name'  => trim((string)($it['product_name'] ?? 'Kopi Kopor')) ?: 'Kopi Kopor',
                    'temperature'   => (string)($it['temperature'] ?? 'ice'),
                    'sweetness'     => (string)($it['sweetness'] ?? 'normal'),
                    'espresso_shot' => (string)($it['espresso_shot'] ?? 'one_shot'),
                    'bean'          => trim((string)($it['bean'] ?? '')),
                    'notes'         => (string)($it['notes'] ?? ''),
                    'quantity'      => max(1, min(50, (int)($it['quantity'] ?? 1))),
                ];
            }

            $stmtItem = $pdo->prepare("
                INSERT INTO order_items
                    (order_id, product_id, product_name, price, temperature, sweetness, espresso_shot, bean, notes, quantity)
                VALUES (?, ?, ?, 0, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($normalizedItems as $it) {
                $stmtItem->execute([
                    $orderId,
                    $it['product_id'],
                    $it['product_name'],
                    $it['temperature'],
                    $it['sweetness'],
                    $it['espresso_shot'],
                    $it['bean'],
                    $it['notes'],
                    $it['quantity'],
                ]);
            }

            $pdo->commit();

            // Ringkas isi pesanan untuk notifikasi push
            $itemNames = [];
            foreach ($normalizedItems as $it) {
                $itemNames[] = $it['product_name'] . ($it['quantity'] > 1 ? ' ×' . $it['quantity'] : '');
            }
            $itemSummary = implode(', ', array_slice($itemNames, 0, 3));

            $payloadOut = [
                'success'    => true,
                'message'    => 'Pesanan berhasil dikirim ke Barista!',
                'order_id'   => $orderId,
                'order_code' => $orderCode,
            ];

            // Kirim respons ke customer lebih dulu agar tidak menunggu proses push.
            http_response_code(201);
            echo json_encode($payloadOut, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } else {
                if (ob_get_level() > 0) { @ob_end_flush(); }
                @flush();
            }

            // Notifikasi Web Push ke perangkat admin (tetap terkirim meski PWA tertutup)
            try {
                koporNotifyNewOrderPush([
                    'body'  => trim($customerName) . ' • ' . trim($tableNo)
                               . ($itemSummary !== '' ? ' — ' . $itemSummary : ''),
                    'count' => 1,
                ]);
            } catch (Throwable $e) {
                error_log('Push notif error: ' . $e->getMessage());
            }
            exit;
        }
    }

    jsonResponse(['success' => false, 'message' => 'Metode HTTP tidak didukung'], 405);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
