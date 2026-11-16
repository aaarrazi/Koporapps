<?php
// api/rooms.php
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
        $stmtRooms = $pdo->query("SELECT * FROM rooms ORDER BY id ASC");
        $rooms = $stmtRooms->fetchAll();

        // Ambil tables untuk tiap room
        $stmtTables = $pdo->query("SELECT * FROM tables ORDER BY id ASC");
        $allTables = $stmtTables->fetchAll();

        $tablesByRoom = [];
        foreach ($allTables as $t) {
            $tablesByRoom[$t['room_id']][] = [
                'id' => $t['id'],
                'name' => $t['table_name']
            ];
        }

        $result = [];
        foreach ($rooms as $r) {
            $tList = $tablesByRoom[$r['id']] ?? [];
            $result[] = [
                'id' => $r['id'],
                'name' => $r['name'],
                'tables' => array_column($tList, 'name'),
                'table_details' => $tList
            ];
        }

        jsonResponse([
            'success' => true,
            'rooms' => $result
        ]);
    }

    if ($method === 'POST') {
        requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $action = $input['action'] ?? '';

        // 1. Tambah Ruangan Baru
        if ($action === 'add_room') {
            $name = trim($input['name'] ?? '');
            if (!$name) jsonResponse(['success' => false, 'message' => 'Nama ruangan wajib diisi'], 400);

            $stmt = $pdo->prepare("INSERT INTO rooms (name) VALUES (?)");
            $stmt->execute([$name]);

            jsonResponse([
                'success' => true,
                'message' => 'Ruangan baru berhasil ditambahkan',
                'room_id' => $pdo->lastInsertId()
            ], 201);
        }

        // 2. Edit Ruangan
        if ($action === 'update_room') {
            $id = (int)($input['id'] ?? 0);
            $name = trim($input['name'] ?? '');
            if (!$id || !$name) jsonResponse(['success' => false, 'message' => 'ID dan Nama ruangan wajib diisi'], 400);

            $stmt = $pdo->prepare("UPDATE rooms SET name = ? WHERE id = ?");
            $stmt->execute([$name, $id]);

            jsonResponse(['success' => true, 'message' => 'Ruangan berhasil diperbarui']);
        }

        // 3. Hapus Ruangan (Cascade tables)
        if ($action === 'delete_room') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID ruangan tidak valid'], 400);

            $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
            $stmt->execute([$id]);

            jsonResponse(['success' => true, 'message' => 'Ruangan dan meja di dalamnya berhasil dihapus']);
        }

        // 4. Tambah Nomor Meja ke Ruangan
        if ($action === 'add_table') {
            $roomId = (int)($input['room_id'] ?? 0);
            $tableName = trim($input['table_name'] ?? '');
            if (!$roomId || !$tableName) jsonResponse(['success' => false, 'message' => 'Ruangan dan Nama Meja wajib diisi'], 400);

            $stmt = $pdo->prepare("INSERT INTO tables (room_id, table_name) VALUES (?, ?)");
            $stmt->execute([$roomId, $tableName]);

            jsonResponse([
                'success' => true,
                'message' => 'Nomor meja berhasil ditambahkan ke ruangan',
                'table_id' => $pdo->lastInsertId()
            ], 201);
        }

        // 5. Edit Nomor Meja
        if ($action === 'update_table') {
            $id = (int)($input['id'] ?? 0);
            $tableName = trim($input['table_name'] ?? '');
            if (!$id || !$tableName) jsonResponse(['success' => false, 'message' => 'ID dan Nama meja wajib diisi'], 400);

            $stmt = $pdo->prepare("UPDATE tables SET table_name = ? WHERE id = ?");
            $stmt->execute([$tableName, $id]);

            jsonResponse(['success' => true, 'message' => 'Nama meja berhasil diperbarui']);
        }

        // 6. Hapus Meja
        if ($action === 'delete_table') {
            $id = (int)($input['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID meja tidak valid'], 400);

            $stmt = $pdo->prepare("DELETE FROM tables WHERE id = ?");
            $stmt->execute([$id]);

            jsonResponse(['success' => true, 'message' => 'Meja berhasil dihapus']);
        }

        jsonResponse(['success' => false, 'message' => 'Aksi ruangan/meja tidak dikenali'], 400);
    }

    jsonResponse(['success' => false, 'message' => 'Metode HTTP tidak didukung'], 405);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}
