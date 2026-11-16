<?php
// api/purchases.php - Manajemen Belanja Bahan Kopi & Ekspor Excel
// Satu transaksi belanja dapat berisi banyak barang (multi-item).
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_guard.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

function jsonRes($data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function koporPurchaseCode(PDO $pdo): string {
    do {
        $code = 'TRX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $stmt = $pdo->prepare("SELECT 1 FROM purchase_transactions WHERE transaction_code = ?");
        $stmt->execute([$code]);
    } while ($stmt->fetchColumn());
    return $code;
}

function koporNormalizePurchaseItems($input): array {
    $raw = $input['items'] ?? null;

    // Kompatibilitas payload lama: satu barang dikirim langsung di root.
    if (!is_array($raw) || count($raw) === 0) {
        if (trim((string)($input['item_name'] ?? '')) === '') {
            return [];
        }
        $raw = [[
            'item_name'      => $input['item_name'] ?? '',
            'category'       => $input['category'] ?? 'Bahan Baku',
            'quantity'       => $input['quantity'] ?? 1,
            'unit'           => $input['unit'] ?? 'pcs',
            'price_per_unit' => $input['price_per_unit'] ?? 0,
            'total_price'    => $input['total_price'] ?? 0,
        ]];
    }

    $items = [];
    foreach ($raw as $it) {
        $name = trim((string)($it['item_name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $qty = (float)($it['quantity'] ?? 1);
        if ($qty <= 0) {
            continue;
        }
        $price = max(0, (int)($it['price_per_unit'] ?? 0));
        $total = (int)($it['total_price'] ?? 0);
        if ($total <= 0 && $price > 0) {
            $total = (int)round($qty * $price);
        }

        $items[] = [
            'item_name'      => $name,
            'category'       => trim((string)($it['category'] ?? 'Bahan Baku')) ?: 'Bahan Baku',
            'quantity'       => $qty,
            'unit'           => trim((string)($it['unit'] ?? 'pcs')) ?: 'pcs',
            'price_per_unit' => $price,
            'total_price'    => max(0, $total),
        ];
    }
    return $items;
}

try {
    if ($method === 'GET') {
        // Data belanja bahan hanya untuk admin (termasuk daftar JSON & ekspor Excel)
        requireAdminApi();
        $export   = $_GET['export'] ?? '';
        $from     = trim($_GET['from'] ?? '');
        $to       = trim($_GET['to'] ?? '');
        $category = trim($_GET['category'] ?? '');
        $search   = trim($_GET['q'] ?? '');

        // Filter transaksi (header) + item di dalamnya
        $where  = [];
        $params = [];

        if ($from !== '') {
            $where[]  = "DATE(t.purchased_at) >= ?";
            $params[] = $from;
        }
        if ($to !== '') {
            $where[]  = "DATE(t.purchased_at) <= ?";
            $params[] = $to;
        }
        if ($category !== '' && $category !== 'all') {
            $where[]  = "EXISTS (SELECT 1 FROM purchases pi WHERE pi.transaction_id = t.id AND pi.category = ?)";
            $params[] = $category;
        }
        if ($search !== '') {
            $where[] = "(t.transaction_code LIKE ? OR t.purchased_by LIKE ? OR t.notes LIKE ?
                         OR EXISTS (SELECT 1 FROM purchases pi WHERE pi.transaction_id = t.id AND pi.item_name LIKE ?))";
            $like = '%' . $search . '%';
            for ($i = 0; $i < 4; $i++) { $params[] = $like; }
        }

        $whereClause = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $stmt = $pdo->prepare("
            SELECT t.* FROM purchase_transactions t
            $whereClause
            ORDER BY t.purchased_at DESC, t.id DESC
        ");
        $stmt->execute($params);
        $transactions = $stmt->fetchAll();

        // Ambil seluruh item untuk transaksi yang tampil
        $itemsByTrx = [];
        $trxIds = array_column($transactions, 'id');
        if (!empty($trxIds)) {
            $inQuery = implode(',', array_fill(0, count($trxIds), '?'));
            $stmtItems = $pdo->prepare("
                SELECT * FROM purchases
                WHERE transaction_id IN ($inQuery)
                ORDER BY id ASC
            ");
            $stmtItems->execute($trxIds);
            foreach ($stmtItems->fetchAll() as $item) {
                $itemsByTrx[$item['transaction_id']][] = $item;
            }
        }
        foreach ($transactions as &$trx) {
            $trx['items'] = $itemsByTrx[$trx['id']] ?? [];
            $trx['item_count'] = count($trx['items']);
            $trx['total_quantity'] = array_sum(array_map(fn($it) => (float)$it['quantity'], $trx['items']));
        }
        unset($trx);

        // JIKA EKSPOR EXCEL (.XLS / HTML Spreadsheet)
        if ($export === 'excel') {
            $filename = 'Laporan_Belanja_Bahan_Kopor_' . date('Ymd_His') . '.xls';
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');

            $filterText = "Semua Periode";
            if ($from && $to) $filterText = "Periode $from s/d $to";
            elseif ($from) $filterText = "Mulai dari $from";
            elseif ($to) $filterText = "Sampai dengan $to";

            $totalAll = 0;
            foreach ($transactions as $t) {
                $totalAll += (int)$t['total_price'];
            }

            echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
            echo '<head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';
            echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Belanja Bahan Kopor</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
            echo '<style>
                body { font-family: Calibri, Arial, sans-serif; }
                table { border-collapse: collapse; width: 100%; }
                th { background-color: #a6562f; color: #ffffff; font-weight: bold; padding: 10px; border: 1px solid #7c3f22; text-align: center; }
                td { padding: 8px 10px; border: 1px solid #dcdcdc; }
                .text-center { text-align: center; }
                .text-right { text-align: right; }
                .bold { font-weight: bold; }
                .trx-row { background-color: #fffaf6; }
                .total-row { background-color: #fbeee6; font-weight: bold; }
                .title { font-size: 16pt; font-weight: bold; color: #462316; }
                .subtitle { font-size: 10pt; color: #666666; margin-bottom: 15px; }
            </style>';
            echo '</head><body>';

            echo '<div class="title">LAPORAN BELANJA BAHAN & OPERASIONAL KOPOR</div>';
            echo '<div class="subtitle">Kopi Kantor BMI Corp • ' . htmlspecialchars($filterText) . ' • Dicetak pada: ' . date('d/m/Y H:i:s') . '</div>';
            echo '<br>';

            echo '<table>';
            echo '<thead>';
            echo '<tr>';
            echo '<th style="width:40px;">No</th>';
            echo '<th style="width:130px;">Kode Transaksi</th>';
            echo '<th style="width:130px;">Waktu Belanja</th>';
            echo '<th style="width:210px;">Nama Bahan / Item</th>';
            echo '<th style="width:120px;">Kategori</th>';
            echo '<th style="width:60px;">Qty</th>';
            echo '<th style="width:60px;">Satuan</th>';
            echo '<th style="width:110px;">Harga Satuan (Rp)</th>';
            echo '<th style="width:120px;">Total Item (Rp)</th>';
            echo '<th style="width:120px;">Dibeli Oleh</th>';
            echo '<th style="width:180px;">Catatan / Keterangan</th>';
            echo '</tr>';
            echo '</thead>';
            echo '<tbody>';

            if (empty($transactions)) {
                echo '<tr><td colspan="11" class="text-center" style="padding: 20px; color: #888;">Tidak ada data belanja pada filter ini.</td></tr>';
            } else {
                $no = 1;
                foreach ($transactions as $t) {
                    $waktu = date('d/m/Y H:i', strtotime($t['purchased_at']));
                    $itemCount = max(1, count($t['items']));
                    $first = true;
                    foreach ($t['items'] as $it) {
                        echo '<tr class="trx-row">';
                        echo '<td class="text-center">' . ($first ? $no : '') . '</td>';
                        echo '<td class="text-center bold">' . ($first ? htmlspecialchars($t['transaction_code']) : '') . '</td>';
                        echo '<td class="text-center">' . ($first ? $waktu : '') . '</td>';
                        echo '<td class="bold">' . htmlspecialchars($it['item_name']) . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($it['category']) . '</td>';
                        echo '<td class="text-right">' . number_format((float)$it['quantity'], ($it['quantity'] == floor($it['quantity']) ? 0 : 2), ',', '.') . '</td>';
                        echo '<td class="text-center">' . htmlspecialchars($it['unit']) . '</td>';
                        echo '<td class="text-right">' . number_format((int)$it['price_per_unit'], 0, ',', '.') . '</td>';
                        echo '<td class="text-right bold">' . number_format((int)$it['total_price'], 0, ',', '.') . '</td>';
                        echo '<td>' . ($first ? htmlspecialchars($t['purchased_by'] ?: '-') : '') . '</td>';
                        echo '<td>' . ($first ? htmlspecialchars($t['notes'] ?: '-') : '') . '</td>';
                        echo '</tr>';
                        $first = false;
                    }
                    if ($itemCount > 1) {
                        echo '<tr class="trx-row">';
                        echo '<td colspan="8" class="text-right bold">Subtotal ' . htmlspecialchars($t['transaction_code']) . '</td>';
                        echo '<td class="text-right bold" style="color:#a6562f;">' . number_format((int)$t['total_price'], 0, ',', '.') . '</td>';
                        echo '<td colspan="2"></td>';
                        echo '</tr>';
                    }
                    $no++;
                }
                echo '<tr class="total-row">';
                echo '<td colspan="8" class="text-center bold" style="padding:12px;">TOTAL PENGELUARAN</td>';
                echo '<td class="text-right bold" style="font-size:11pt; color:#a6562f;">Rp ' . number_format($totalAll, 0, ',', '.') . '</td>';
                echo '<td colspan="2"></td>';
                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
            echo '</body></html>';
            exit;
        }

        // Summary metrics (header transaksi)
        $totalAllExpense = (int)($pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM purchase_transactions")->fetchColumn() ?: 0);
        $currentMonth = date('Y-m');
        $stmtMonth = $pdo->prepare("
            SELECT COALESCE(SUM(total_price), 0) FROM purchase_transactions
            WHERE strftime('%Y-%m', purchased_at) = ?
        ");
        $stmtMonth->execute([$currentMonth]);
        $thisMonthExpense = (int)($stmtMonth->fetchColumn() ?: 0);
        $totalTransactions = (int)($pdo->query("SELECT COUNT(*) FROM purchase_transactions")->fetchColumn() ?: 0);
        $totalItems = (int)($pdo->query("SELECT COUNT(*) FROM purchases WHERE transaction_id IS NOT NULL")->fetchColumn() ?: 0);

        jsonRes([
            'success' => true,
            'summary' => [
                'total_expense'      => $totalAllExpense,
                'this_month_expense' => $thisMonthExpense,
                'total_transactions' => $totalTransactions,
                'total_items'        => $totalItems,
            ],
            'transactions' => $transactions
        ]);
    }

    if ($method === 'POST') {
        requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $action = $input['action'] ?? '';

        if ($action === 'create' || $action === 'update') {
            $purchasedAtRaw = trim((string)($input['purchased_at'] ?? ''));
            $purchasedTs = $purchasedAtRaw !== '' ? strtotime($purchasedAtRaw) : time();
            $purchasedAt = date('Y-m-d H:i:s', $purchasedTs !== false ? $purchasedTs : time());
            $purchasedBy = trim((string)($input['purchased_by'] ?? '')) ?: 'Barista';
            $notes = trim((string)($input['notes'] ?? ''));

            $items = koporNormalizePurchaseItems($input);
            if (empty($items)) {
                jsonRes(['success' => false, 'message' => 'Minimal satu barang belanja harus diisi dengan benar'], 400);
            }

            $grandTotal = array_sum(array_column($items, 'total_price'));

            try {
                $pdo->beginTransaction();

                if ($action === 'create') {
                    $code = koporPurchaseCode($pdo);
                    $stmtHeader = $pdo->prepare("
                        INSERT INTO purchase_transactions
                            (transaction_code, purchased_at, purchased_by, notes, total_price, created_at)
                        VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                    ");
                    $stmtHeader->execute([$code, $purchasedAt, $purchasedBy, $notes, $grandTotal]);
                    $transactionId = (int)$pdo->lastInsertId();
                    $message = 'Transaksi belanja (' . count($items) . ' barang) berhasil ditambahkan';
                } else {
                    $transactionId = (int)($input['id'] ?? 0);
                    if ($transactionId <= 0) {
                        $pdo->rollBack();
                        jsonRes(['success' => false, 'message' => 'ID transaksi belanja tidak valid'], 400);
                    }
                    $exists = $pdo->prepare("SELECT id FROM purchase_transactions WHERE id = ?");
                    $exists->execute([$transactionId]);
                    if (!$exists->fetch()) {
                        $pdo->rollBack();
                        jsonRes(['success' => false, 'message' => 'Transaksi belanja tidak ditemukan'], 404);
                    }

                    $pdo->prepare("
                        UPDATE purchase_transactions
                        SET purchased_at = ?, purchased_by = ?, notes = ?, total_price = ?
                        WHERE id = ?
                    ")->execute([$purchasedAt, $purchasedBy, $notes, $grandTotal, $transactionId]);

                    $pdo->prepare("DELETE FROM purchases WHERE transaction_id = ?")->execute([$transactionId]);
                    $message = 'Transaksi belanja (' . count($items) . ' barang) berhasil diperbarui';
                }

                $stmtItem = $pdo->prepare("
                    INSERT INTO purchases
                        (transaction_id, item_name, category, quantity, unit, price_per_unit, total_price,
                         purchased_by, purchased_at, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                foreach ($items as $it) {
                    $stmtItem->execute([
                        $transactionId,
                        $it['item_name'],
                        $it['category'],
                        $it['quantity'],
                        $it['unit'],
                        $it['price_per_unit'],
                        $it['total_price'],
                        $purchasedBy,
                        $purchasedAt,
                        $notes,
                    ]);
                }

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                throw $e;
            }

            jsonRes([
                'success' => true,
                'message' => $message,
                'id' => $transactionId,
                'total_price' => $grandTotal,
            ]);
        }

        if ($action === 'delete') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) {
                jsonRes(['success' => false, 'message' => 'ID transaksi belanja tidak valid'], 400);
            }

            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM purchases WHERE transaction_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM purchase_transactions WHERE id = ?")->execute([$id]);
            $pdo->commit();

            jsonRes([
                'success' => true,
                'message' => 'Transaksi belanja berhasil dihapus'
            ]);
        }

        jsonRes(['success' => false, 'message' => 'Aksi POST tidak dikenali'], 400);
    }

    jsonRes(['success' => false, 'message' => 'Metode HTTP tidak didukung'], 405);

} catch (Throwable $e) {
    jsonRes(['success' => false, 'message' => $e->getMessage()], 500);
}
