<?php
// api/feedback.php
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
        // Rekap feedback & tip hanya untuk admin yang sudah login
        requireAdminApi();
        $totalFeedbacks = (int)$pdo->query("SELECT COUNT(*) FROM feedbacks")->fetchColumn();
        $avgRating = (float)$pdo->query("SELECT ROUND(AVG(rating), 1) FROM feedbacks")->fetchColumn() ?: 5.0;
        $totalTips = (int)$pdo->query("SELECT SUM(tip_amount) FROM feedbacks")->fetchColumn() ?: 0;
        // Tip dari halaman "Pantau Pesanan" disimpan di orders.tip_amount
        $totalTips += (int)$pdo->query("SELECT SUM(tip_amount) FROM orders")->fetchColumn() ?: 0;

        $stmtRecent = $pdo->query("
            SELECT f.*, o.customer_name, o.room, o.table_no, o.order_code
            FROM feedbacks f
            JOIN orders o ON f.order_id = o.id
            ORDER BY f.id DESC
            LIMIT 50
        ");
        $recentReviews = $stmtRecent->fetchAll();

        jsonResponse([
            'success' => true,
            'summary' => [
                'total_feedbacks' => $totalFeedbacks,
                'avg_rating' => $avgRating,
                'total_tips' => $totalTips
            ],
            'reviews' => $recentReviews
        ]);
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $orderId = (int)($input['order_id'] ?? 0);
        $rating = (int)($input['rating'] ?? 5);
        $comments = trim($input['comments'] ?? '');
        $tipAmount = (int)($input['tip_amount'] ?? 0);
        $tipOnly = !empty($input['tip_only']);

        if (!$orderId) {
            jsonResponse(['success' => false, 'message' => 'Order ID tidak valid'], 400);
        }

        // MODE TIP SAJA (dari halaman "Pantau Pesanan").
        // Tip dicatat di orders.tip_amount dan TIDAK mengubah status pesanan,
        // supaya pesanan yang masih diproses tidak langsung dianggap selesai.
        if ($tipOnly) {
            if ($tipAmount <= 0) {
                jsonResponse(['success' => false, 'message' => 'Nominal tip tidak valid'], 400);
            }
            if ($tipAmount > 10000000) {
                jsonResponse(['success' => false, 'message' => 'Nominal tip terlalu besar'], 400);
            }

            $stmtTip = $pdo->prepare("UPDATE orders SET tip_amount = tip_amount + ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmtTip->execute([$tipAmount, $orderId]);
            if ($stmtTip->rowCount() === 0) {
                // Bisa terjadi bila order tidak ada, atau nilai tip identik.
                $stmtExists = $pdo->prepare("SELECT id FROM orders WHERE id = ?");
                $stmtExists->execute([$orderId]);
                if (!$stmtExists->fetch()) {
                    jsonResponse(['success' => false, 'message' => 'Pesanan tidak ditemukan'], 404);
                }
            }

            $stmtTotal = $pdo->prepare("SELECT tip_amount FROM orders WHERE id = ?");
            $stmtTotal->execute([$orderId]);
            $totalTip = (int)($stmtTotal->fetchColumn() ?: 0);

            jsonResponse([
                'success'    => true,
                'tip_only'   => true,
                'tip_total'  => $totalTip,
                'message'    => 'Terima kasih! Tip Anda sebesar Rp ' . number_format($tipAmount, 0, ',', '.') . ' sudah tercatat untuk barista kami.'
            ]);
        }

        if ($rating < 1 || $rating > 5) {
            jsonResponse(['success' => false, 'message' => 'Rating harus antara 1 sampai 5'], 400);
        }

        // Cek apakah order ada
        $stmtCheck = $pdo->prepare("SELECT id, status FROM orders WHERE id = ?");
        $stmtCheck->execute([$orderId]);
        $order = $stmtCheck->fetch();

        if (!$order) {
            jsonResponse(['success' => false, 'message' => 'Pesanan tidak ditemukan'], 404);
        }

        // Insert or update feedback
        $stmtUpsert = $pdo->prepare("
            INSERT INTO feedbacks (order_id, rating, comments, tip_amount, created_at)
            VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)
            ON CONFLICT(order_id) DO UPDATE SET
                rating = excluded.rating,
                comments = excluded.comments,
                tip_amount = excluded.tip_amount,
                created_at = CURRENT_TIMESTAMP
        ");
        $stmtUpsert->execute([$orderId, $rating, $comments, $tipAmount]);

        // REVISI 3: Jika customer memberikan tip, otomatis ubah status pesanan menjadi 'selesai'
        $orderAutoCompleted = false;
        if ($tipAmount > 0) {
            $stmtCompleteOrder = $pdo->prepare("
                UPDATE orders 
                SET status = 'selesai', updated_at = CURRENT_TIMESTAMP, completed_at = CURRENT_TIMESTAMP 
                WHERE id = ? AND status != 'selesai'
            ");
            $stmtCompleteOrder->execute([$orderId]);
            $orderAutoCompleted = $stmtCompleteOrder->rowCount() > 0;
        }

        jsonResponse([
            'success' => true,
            'order_completed' => $orderAutoCompleted,
            'message' => $tipAmount > 0 
                ? 'Terima kasih atas tip dan apresiasinya! Pesanan Anda telah ditandai selesai.'
                : 'Terima kasih banyak atas ulasan dan penilaian Anda untuk Barista Kopor!'
        ]);
    }

    jsonResponse(['success' => false, 'message' => 'Metode HTTP tidak didukung'], 405);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
