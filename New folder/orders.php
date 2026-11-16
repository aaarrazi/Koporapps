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
        // Mendukung: ?month=YYYY-MM (rekap per bulan), ?export=excel (unduh .xls)
        if ($view === 'history') {
            requireAdminApi();
            $from   = trim($_GET['from'] ?? '');
            $to     = trim($_GET['to'] ?? '');
            $month  = trim($_GET['month'] ?? '');
            $q      = trim($_GET['q'] ?? '');
            $status = trim($_GET['status'] ?? 'selesai');
            $export = trim($_GET['export'] ?? '');
            $limit  = min(500, max(1, (int)($_GET['limit'] ?? 200)));
            // Rekap per bulan: month=YYYY-MM menimpa from/to menjadi sebulan penuh.
            $monthLabel = '';
            if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
                [$y, $m] = array_map('intval', explode('-', $month));
                $lastDay = (int)date('t', mktime(0, 0, 0, $m, 1, $y));
                $from = sprintf('%04d-%02d-01', $y, $m);
                $to   = sprintf('%04d-%02d-%02d', $y, $m, $lastDay);
                $monthLabel = date('F Y', mktime(0, 0, 0, $m, 1, $y));
            }

            $where  = [];
            $params = [];

            if ($status !== '' && $status !== 'all') {
                // Status "aktif" = antrean berjalan (bukan riwayat akhir).
                if ($status === 'aktif') {
                    $where[] = "o.status IN ('menunggu','diterima','diproses','diantar')";
                } else {
                    $where[]  = "o.status = ?";
                    $params[] = $status;
                }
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
                $where[] = "(o.order_code LIKE ? OR o.customer_name LIKE ? OR o.room LIKE ? OR o.table_no LIKE ? OR o.cancel_reason LIKE ?
                             OR EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id = o.id AND oi.product_name LIKE ?))";
                $like = '%' . $q . '%';
                for ($i = 0; $i < 6; $i++) { $params[] = $like; }
            }
            $whereClause = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

            $summaryStmt = $pdo->prepare("
                SELECT COUNT(*) AS total_orders,
                       COALESCE(AVG(f.rating), 0) AS avg_rating,
                       COALESCE(SUM(o.tip_amount + COALESCE(f.tip_amount, 0)), 0) AS total_tips,
                       COALESCE(SUM((SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE order_id = o.id)), 0) AS total_cups,
                       SUM(CASE WHEN o.status = 'selesai' THEN 1 ELSE 0 END) AS done_orders,
                       SUM(CASE WHEN o.status = 'dibatalkan' THEN 1 ELSE 0 END) AS cancelled_orders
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
            $stmt->execute(array_merge($params, [$export === 'excel' ? 2000 : $limit]));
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

            // EKSPOR EXCEL (.xls via HTML table) — pola sama seperti api/purchases.php
            if ($export === 'excel') {
                $safeMonth = $month !== '' ? preg_replace('/[^0-9\-]/', '', $month) : date('Ym');
                $filename = 'Rekap_Riwayat_Pesanan_Kopor_' . ($month !== '' ? str_replace('-', '', $month) : date('Ymd_His')) . '.xls';
                header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Cache-Control: max-age=0');

                $statusLabel = ($status === 'all' ? 'Semua Status' : ($status === 'aktif' ? 'Pesanan Aktif' : ucfirst($status)));
                $periodeLabel = $monthLabel !== '' ? ('Bulan ' . $monthLabel)
                    : (($from && $to) ? "Periode $from s/d $to" : ($from ? "Mulai $from" : ($to ? "Sampai $to" : 'Semua Periode')));

                $totalCups = (int)round((float)($summary['total_cups'] ?? 0));
                $totalTips = (int)($summary['total_tips'] ?? 0);

                echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
                echo '<head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';
                echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Rekap Pesanan</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
                echo '<style>body{font-family:Calibri,Arial,sans-serif;}table{border-collapse:collapse;width:100%;}th{background-color:#a6562f;color:#fff;font-weight:bold;padding:10px;border:1px solid #7c3f22;text-align:center;}td{padding:8px 10px;border:1px solid #dcdcdc;}.text-center{text-align:center;}.text-right{text-align:right;}.bold{font-weight:bold;}.total-row{background-color:#fbeee6;font-weight:bold;}.title{font-size:16pt;font-weight:bold;color:#462316;}.subtitle{font-size:10pt;color:#666;margin-bottom:15px;}</style>';
                echo '</head><body>';
                echo '<div class="title">REKAP RIWAYAT PESANAN KOPOR</div>';
                echo '<div class="subtitle">Kopi Kantor • ' . htmlspecialchars($periodeLabel) . ' • Status: ' . htmlspecialchars($statusLabel)
                    . ' • Dicetak: ' . date('d/m/Y H:i:s') . '</div>';
                echo '<div class="subtitle">Total Pesanan: ' . (int)($summary['total_orders'] ?? 0)
                    . ' • Selesai: ' . (int)($summary['done_orders'] ?? 0)
                    . ' • Dibatalkan: ' . (int)($summary['cancelled_orders'] ?? 0)
                    . ' • Total Cup: ' . $totalCups
                    . ' • Rata-rata Rating: ' . round((float)($summary['avg_rating'] ?? 0), 1)
                    . ' • Total Tip: Rp ' . number_format($totalTips, 0, ',', '.') . '</div><br>';
                echo '<table><thead><tr>';
                echo '<th>No</th><th>Kode Pesanan</th><th>Waktu Pesan</th><th>Waktu Selesai/Batal</th><th>Status</th>';
                echo '<th>Customer</th><th>Ruangan</th><th>Meja</th><th>Item & Qty</th><th>Total Cup</th>';
                echo '<th>Rating</th><th>Tip (Rp)</th><th>Alasan Batal</th><th>Dibatalkan Oleh</th>';
                echo '</tr></thead><tbody>';
                if (empty($orders)) {
                    echo '<tr><td colspan="14" class="text-center" style="padding:20px;color:#888;">Tidak ada data pada filter ini.</td></tr>';
                } else {
                    $no = 1;
                    foreach ($orders as $o) {
                        $itemTxt = [];
                        foreach (($o['items'] ?? []) as $it) {
                            $itemTxt[] = $it['product_name'] . ' x' . (int)($it['quantity'] ?? 1)
                                . ' (' . $it['temperature'] . '/' . str_replace('_', ' ', (string)$it['sweetness']) . ')';
                        }
                        $tip = (int)($o['tip_amount'] ?? 0) + (int)($o['feedback_tip'] ?? 0);
                        echo '<tr>';
                        echo '<td class="text-center">' . $no . '</td>';
                        echo '<td class="text-center bold">' . htmlspecialchars($o['order_code']) . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($o['created_at']) . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($o['completed_at'] ?? $o['updated_at']) . '</td>';
                        echo '<td class="text-center bold">' . htmlspecialchars($o['status']) . '</td>';
                        echo '<td>' . htmlspecialchars($o['customer_name']) . '</td>';
                        echo '<td>' . htmlspecialchars($o['room']) . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($o['table_no']) . '</td>';
                        echo '<td>' . htmlspecialchars(implode('; ', $itemTxt)) . '</td>';
                        echo '<td class="text-center">' . (int)($o['total_cups'] ?? 0) . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars((string)($o['feedback_rating'] ?? '-')) . '</td>';
                        echo '<td class="text-right">' . number_format($tip, 0, ',', '.') . '</td>';
                        echo '<td>' . htmlspecialchars($o['cancel_reason'] ?? '-') . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($o['cancelled_by'] ?? '-') . '</td>';
                        echo '</tr>';
                        $no++;
                    }
                    echo '<tr class="total-row"><td colspan="9" class="text-center bold" style="padding:12px;">TOTAL (' . count($orders) . ' baris tampil)</td>';
                    echo '<td class="text-center bold">' . $totalCups . '</td><td></td>';
                    echo '<td class="text-right bold">Rp ' . number_format($totalTips, 0, ',', '.') . '</td><td colspan="2"></td></tr>';
                }
                echo '</tbody></table></body></html>';
                exit;
            }

            jsonResponse([
                'success' => true,
                'summary' => [
                    'total_orders' => (int)($summary['total_orders'] ?? 0),
                    'total_cups'   => (int)round((float)($summary['total_cups'] ?? 0)),
                    'avg_rating'   => round((float)($summary['avg_rating'] ?? 0), 1),
                    'total_tips'   => (int)($summary['total_tips'] ?? 0),
                    'done_orders'      => (int)($summary['done_orders'] ?? 0),
                    'cancelled_orders' => (int)($summary['cancelled_orders'] ?? 0),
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
        // Mendukung pembatalan + alasan: status=dibatalkan wajib menyertakan cancel_reason.
        if ($action === 'update_status') {
            requireAdminApi();
            $orderId = (int)($input['order_id'] ?? 0);
            $newStatus = trim($input['status'] ?? '');

            $validStatuses = ['menunggu', 'diterima', 'diproses', 'diantar', 'selesai', 'dibatalkan'];
            if (!$orderId || !in_array($newStatus, $validStatuses, true)) {
                jsonResponse(['success' => false, 'message' => 'Data status tidak valid'], 400);
            }

            $cur = $pdo->prepare("SELECT id, status FROM orders WHERE id = ?");
            $cur->execute([$orderId]);
            $existing = $cur->fetch();
            if (!$existing) {
                jsonResponse(['success' => false, 'message' => 'Pesanan tidak ditemukan'], 404);
            }
            if (in_array($existing['status'], ['selesai', 'dibatalkan'], true)) {
                jsonResponse(['success' => false, 'message' => 'Pesanan sudah ' . $existing['status'] . ', tidak bisa diubah lagi'], 400);
            }

            if ($newStatus === 'dibatalkan') {
                $reason = trim((string)($input['cancel_reason'] ?? $input['reason'] ?? ''));
                if ($reason === '') {
                    jsonResponse(['success' => false, 'message' => 'Alasan pembatalan wajib diisi'], 400);
                }
                $stmt = $pdo->prepare("UPDATE orders SET status = 'dibatalkan', cancel_reason = ?, cancelled_by = 'admin',
                    cancelled_at = CURRENT_TIMESTAMP, completed_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([mb_substr($reason, 0, 500), $orderId]);
            } elseif ($newStatus === 'selesai') {
                $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP, completed_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$newStatus, $orderId]);
            } else {
                $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP, completed_at = NULL WHERE id = ?");
                $stmt->execute([$newStatus, $orderId]);
            }

            jsonResponse([
                'success' => true,
                'message' => $newStatus === 'dibatalkan' ? 'Pesanan berhasil dibatalkan' : 'Status pesanan berhasil diubah menjadi ' . $newStatus,
                'new_status' => $newStatus
            ]);
        }

        // Pembatalan oleh Customer (tanpa login admin, verifikasi via order_code).
        // Hanya boleh saat status masih menunggu / diterima.
        if ($action === 'cancel_order' || $action === 'cancel') {
            $orderId = (int)($input['order_id'] ?? 0);
            $orderCode = trim((string)($input['order_code'] ?? ''));
            $reason = trim((string)($input['cancel_reason'] ?? $input['reason'] ?? ''));
            if ($reason === '') {
                jsonResponse(['success' => false, 'message' => 'Alasan pembatalan wajib diisi'], 400);
            }
            if (!$orderId && $orderCode === '') {
                jsonResponse(['success' => false, 'message' => 'Pesanan tidak valid'], 400);
            }
            $stmt = $pdo->prepare($orderId > 0 ? "SELECT * FROM orders WHERE id = ?" : "SELECT * FROM orders WHERE order_code = ?");
            $stmt->execute([$orderId > 0 ? $orderId : $orderCode]);
            $order = $stmt->fetch();
            if (!$order) {
                jsonResponse(['success' => false, 'message' => 'Pesanan tidak ditemukan'], 404);
            }
            if (in_array($order['status'], ['selesai', 'dibatalkan'], true)) {
                jsonResponse(['success' => false, 'message' => 'Pesanan sudah ' . $order['status'] . ', tidak bisa dibatalkan'], 400);
            }
            if (!in_array($order['status'], ['menunggu', 'diterima'], true)) {
                jsonResponse(['success' => false, 'message' => 'Pesanan sudah diproses barista dan tidak bisa dibatalkan. Silakan hubungi barista.'], 400);
            }
            $upd = $pdo->prepare("UPDATE orders SET status = 'dibatalkan', cancel_reason = ?, cancelled_by = 'customer',
                cancelled_at = CURRENT_TIMESTAMP, completed_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $upd->execute([mb_substr($reason, 0, 500), $order['id']]);
            jsonResponse(['success' => true, 'message' => 'Pesanan berhasil dibatalkan', 'new_status' => 'dibatalkan',
                'cancel_reason' => $reason, 'cancelled_by' => 'customer']);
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

            // Cegah double order: satu pelanggan tidak boleh punya >1 pesanan aktif.
            // Aktif = menunggu / diterima / diproses / diantar.
            $activeStatuses = ['menunggu', 'diterima', 'diproses', 'diantar'];
            $existingActive = null;

            // 1) Cek via kode pesanan aktif dari browser (paling akurat).
            $prevCode = trim((string)($input['prev_order_code'] ?? ''));
            if ($prevCode !== '') {
                $chk = $pdo->prepare("SELECT id, order_code, status FROM orders WHERE order_code = ?");
                $chk->execute([$prevCode]);
                $row = $chk->fetch();
                if ($row && in_array($row['status'], $activeStatuses, true)) {
                    $existingActive = $row;
                }
            }

            // 2) Fallback identitas: nama + ruangan + meja sama yang masih aktif
            // (menangani ganti browser / localStorage terhapus).
            if (!$existingActive) {
                $chk2 = $pdo->prepare("SELECT id, order_code, status FROM orders
                    WHERE customer_name COLLATE NOCASE = ? AND room = ? AND table_no = ?
                      AND status IN ('menunggu','diterima','diproses','diantar')
                    ORDER BY id DESC LIMIT 1");
                $chk2->execute([$customerName, $room, $tableNo]);
                $row2 = $chk2->fetch();
                if ($row2) { $existingActive = $row2; }
            }

            if ($existingActive) {
                jsonResponse([
                    'success' => false,
                    'active_exists' => true,
                    'order_id' => (int)$existingActive['id'],
                    'order_code' => $existingActive['order_code'],
                    'message' => 'Anda masih memiliki pesanan aktif (' . $existingActive['order_code'] . '). Selesaikan atau batalkan dulu sebelum memesan lagi.'
                ], 409);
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
