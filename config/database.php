<?php
// config/database.php

// Semua tampilan & input tanggal memakai waktu Indonesia Barat.
// Timestamp pesanan tetap disimpan UTC oleh SQLite (CURRENT_TIMESTAMP),
// lalu dikonversi ke zona ini saat ditampilkan/difilter.
if (!defined('KOPOR_TZ')) {
    define('KOPOR_TZ', 'Asia/Jakarta');
}
date_default_timezone_set(KOPOR_TZ);

define('DB_FILE', __DIR__ . '/../kopor.sqlite');

/**
 * Rentang satu hari lokal (WIB) dalam format UTC "Y-m-d H:i:s".
 * Dipakai untuk menghitung "selesai hari ini" dan filter tanggal riwayat.
 */
function koporLocalDayUtcRange(?string $localDate = null): array {
    $tz  = new DateTimeZone(KOPOR_TZ);
    $utc = new DateTimeZone('UTC');
    $day = ($localDate !== null && $localDate !== '')
        ? $localDate
        : (new DateTime('now', $tz))->format('Y-m-d');

    $start = new DateTime($day . ' 00:00:00', $tz);
    $end   = new DateTime($day . ' 23:59:59', $tz);

    return [
        $start->setTimezone($utc)->format('Y-m-d H:i:s'),
        $end->setTimezone($utc)->format('Y-m-d H:i:s'),
    ];
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $needInit = !file_exists(DB_FILE);
        $pdo = new PDO('sqlite:' . DB_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON;');

        initDatabase($pdo);
    }
    return $pdo;
}

function initDatabase(PDO $pdo): void {
    // 1. Categories
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT UNIQUE NOT NULL
        );
    ");

    // 2. Products
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            description TEXT,
            price INTEGER NOT NULL DEFAULT 0,
            image_url TEXT,
            can_hot INTEGER NOT NULL DEFAULT 1,
            can_ice INTEGER NOT NULL DEFAULT 1,
            allow_sweetness INTEGER NOT NULL DEFAULT 1,
            allow_shot INTEGER NOT NULL DEFAULT 1,
            allow_beans INTEGER NOT NULL DEFAULT 1,
            is_available INTEGER NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        );
    ");

    // Pastikan kolom allow_sweetness, allow_shot & allow_beans ada jika tabel products sudah ada sebelumnya
    try {
        $cols = $pdo->query("PRAGMA table_info(products)")->fetchAll();
        $colNames = array_column($cols, 'name');
        if (!in_array('allow_sweetness', $colNames)) {
            $pdo->exec("ALTER TABLE products ADD COLUMN allow_sweetness INTEGER NOT NULL DEFAULT 1");
        }
        if (!in_array('allow_shot', $colNames)) {
            $pdo->exec("ALTER TABLE products ADD COLUMN allow_shot INTEGER NOT NULL DEFAULT 1");
        }
        if (!in_array('allow_beans', $colNames)) {
            $pdo->exec("ALTER TABLE products ADD COLUMN allow_beans INTEGER NOT NULL DEFAULT 1");
        }
    } catch (Exception $e) {}

    // Pastikan kolom bean ada di order_items (pilihan beans customer)
    try {
        $cols = $pdo->query("PRAGMA table_info(order_items)")->fetchAll();
        $colNames = array_column($cols, 'name');
        if (!in_array('bean', $colNames)) {
            $pdo->exec("ALTER TABLE order_items ADD COLUMN bean TEXT NOT NULL DEFAULT ''");
        }
        // Jumlah cup per item pesanan (fitur kuantitas).
        if (!in_array('quantity', $colNames)) {
            $pdo->exec("ALTER TABLE order_items ADD COLUMN quantity INTEGER NOT NULL DEFAULT 1");
        }
    } catch (Exception $e) {}

    // Pastikan kolom tip_amount ada di orders (tip yang diberikan customer dari
    // halaman "Pantau Pesanan", terpisah dari tip pada ulasan).
    try {
        $cols = $pdo->query("PRAGMA table_info(orders)")->fetchAll();
        $colNames = array_column($cols, 'name');
        if (!in_array('tip_amount', $colNames)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN tip_amount INTEGER NOT NULL DEFAULT 0");
        }
        // Waktu terakhir pengingat "belum dikonfirmasi" dikirim ke barista.
        // Mencegah notifikasi berulang dikirim terlalu sering (rate limit).
        if (!in_array('reminder_sent_at', $colNames)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN reminder_sent_at DATETIME");
        }
        // Waktu pesanan benar-benar selesai (dipakai untuk "Selesai Hari Ini"
        // dan riwayat). Tidak memakai updated_at karena tip juga memperbaruinya.
        if (!in_array('completed_at', $colNames)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN completed_at DATETIME");
        }
        // Backfill data lama: pesanan selesai sebelum kolom ini ada.
        $pdo->exec("UPDATE orders SET completed_at = updated_at
                    WHERE status = 'selesai' AND completed_at IS NULL");
        // Kolom pembatalan: alasan + siapa yang membatalkan + waktu batal.
        // Dipakai fitur "Batalkan pesanan + alasan" (admin & customer).
        if (!in_array('cancel_reason', $colNames)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN cancel_reason TEXT NOT NULL DEFAULT ''");
        }
        if (!in_array('cancelled_by', $colNames)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN cancelled_by TEXT NOT NULL DEFAULT ''");
        }
        if (!in_array('cancelled_at', $colNames)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN cancelled_at DATETIME");
        }
        // Backfill: pesanan dibatalkan lama ikut terisi completed_at agar masuk rekap.
        $pdo->exec("UPDATE orders SET completed_at = COALESCE(completed_at, updated_at)
                    WHERE status = 'dibatalkan' AND completed_at IS NULL");
    } catch (Exception $e) {}

    // 4b. Master Beans (Pilihan Biji Kopi) + relasi per-menu
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS beans (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT UNIQUE NOT NULL,
            description TEXT DEFAULT '',
            is_available INTEGER NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS product_beans (
            product_id INTEGER NOT NULL,
            bean_id INTEGER NOT NULL,
            PRIMARY KEY (product_id, bean_id),
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            FOREIGN KEY (bean_id) REFERENCES beans(id) ON DELETE CASCADE
        );
    ");

    // Seed master beans jika kosong
    $beanCount = (int)$pdo->query("SELECT COUNT(*) FROM beans")->fetchColumn();
    if ($beanCount === 0) {
        $seedBeans = [
            ['House Blend Kopor', 'Racikan standar barista, seimbang & aman untuk semua menu susu', 1],
            ['Arabika Gayo Wine Process', 'Fruity, winey, aroma kuat — untuk pecinta kopi spesial', 1],
            ['Arabika Toraja Sapan', 'Bold, earthy, pahit mantap khas Toraja', 1],
            ['Robusta Lampung Single Origin', 'Kafein tinggi, pahit tegas, crema tebal', 1],
            ['Arabika Kintamani Bali', 'Ringan, citrusy, aftertaste bersih', 1],
            ['Decaf Colombia (Tanpa Kafein)', 'Rasa kopi tanpa kafein, aman diminum malam hari', 1],
        ];
        $stmtBean = $pdo->prepare("INSERT OR IGNORE INTO beans (name, description, is_available) VALUES (?, ?, ?)");
        foreach ($seedBeans as $b) {
            $stmtBean->execute($b);
        }
    }

    // Untuk produk lama: aktifkan allow_beans untuk menu kopi (non Non-Coffee),
    // dan tautkan ke semua beans yang tersedia bila belum ada relasi sama sekali
    try {
        $nonCoffeeId = $pdo->query("SELECT id FROM categories WHERE slug = 'non-coffee' LIMIT 1")->fetchColumn();
        if ($nonCoffeeId) {
            $pdo->prepare("UPDATE products SET allow_beans = 0 WHERE category_id = ? AND allow_beans = 1")->execute([$nonCoffeeId]);
        }
        $relCount = (int)$pdo->query("SELECT COUNT(*) FROM product_beans")->fetchColumn();
        if ($relCount === 0) {
            $availBeanIds = $pdo->query("SELECT id FROM beans WHERE is_available = 1")->fetchAll(PDO::FETCH_COLUMN);
            $coffeeProductIds = $pdo->query("SELECT id FROM products WHERE allow_beans = 1")->fetchAll(PDO::FETCH_COLUMN);
            $stmtRel = $pdo->prepare("INSERT OR IGNORE INTO product_beans (product_id, bean_id) VALUES (?, ?)");
            foreach ($coffeeProductIds as $pid) {
                foreach ($availBeanIds as $bid) {
                    $stmtRel->execute([$pid, $bid]);
                }
            }
        }
    } catch (Exception $e) {}

    // 3. Orders
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_code TEXT UNIQUE NOT NULL,
            customer_name TEXT NOT NULL,
            room TEXT NOT NULL,
            table_no TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'diterima',
            total_price INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            cancel_reason TEXT NOT NULL DEFAULT '',
            cancelled_by TEXT NOT NULL DEFAULT '',
            cancelled_at DATETIME
        );
    ");

    // 3b. Pastikan kolom pembatalan ada untuk DB lama yang dibuat sebelum fitur batal.
    // (Blok migrasi di atas berjalan SEBELUM tabel orders dibuat, sehingga untuk
    // database fresh perlu dipastikan lagi di sini.)
    try {
        $orderCols = array_column($pdo->query("PRAGMA table_info(orders)")->fetchAll(), 'name');
        if (!in_array('cancel_reason', $orderCols)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN cancel_reason TEXT NOT NULL DEFAULT ''");
        }
        if (!in_array('cancelled_by', $orderCols)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN cancelled_by TEXT NOT NULL DEFAULT ''");
        }
        if (!in_array('cancelled_at', $orderCols)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN cancelled_at DATETIME");
        }
        $pdo->exec("UPDATE orders SET completed_at = COALESCE(completed_at, updated_at)
                    WHERE status = 'dibatalkan' AND completed_at IS NULL");
    } catch (Exception $e) {}

    // 4. Order Items
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            product_id INTEGER,
            product_name TEXT NOT NULL,
            price INTEGER NOT NULL DEFAULT 0,
            temperature TEXT NOT NULL DEFAULT 'ice',
            sweetness TEXT NOT NULL DEFAULT 'normal',
            espresso_shot TEXT NOT NULL DEFAULT 'one_shot',
            notes TEXT,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        );
    ");

    // 5. Feedbacks
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS feedbacks (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER UNIQUE NOT NULL,
            rating INTEGER NOT NULL,
            comments TEXT,
            tip_amount INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        );
    ");

    // 6. App Settings (Branding, Status Barista, Tip Configuration)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS app_settings (
            id INTEGER PRIMARY KEY CHECK (id = 1),
            app_name TEXT NOT NULL DEFAULT 'KOPOR',
            app_tagline TEXT NOT NULL DEFAULT 'Kopi Kantor',
            app_description TEXT NOT NULL DEFAULT 'Layanan Kopi Meja Kerja Gratis Kantor',
            app_logo_url TEXT DEFAULT '',
            barista_status TEXT NOT NULL DEFAULT 'aktif',
            barista_offline_message TEXT NOT NULL DEFAULT 'Barista sedang di luar / tidak masuk. Pemesanan kopi sementara ditutup.',
            tip_enabled INTEGER NOT NULL DEFAULT 1,
            tip_options TEXT NOT NULL DEFAULT '[2000, 5000, 10000, 20000]',
            qris_image_url TEXT DEFAULT 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=00020101021226580014ID.CO.QRIS.WWW01189360099900000100025204581253033605802ID5910KOPOR%20BARISTA6007JAKARTA',
            admin_username TEXT NOT NULL DEFAULT 'admin',
            admin_password_hash TEXT NOT NULL DEFAULT '',
            customer_texts TEXT NOT NULL DEFAULT ''
        );
    ");

    // Migrasi kolom kredensial admin untuk DB lama + seed password default
    try {
        $cols = $pdo->query("PRAGMA table_info(app_settings)")->fetchAll();
        $colNames = array_column($cols, 'name');
        if (!in_array('admin_username', $colNames)) {
            $pdo->exec("ALTER TABLE app_settings ADD COLUMN admin_username TEXT NOT NULL DEFAULT 'admin'");
        }
        if (!in_array('admin_password_hash', $colNames)) {
            $pdo->exec("ALTER TABLE app_settings ADD COLUMN admin_password_hash TEXT NOT NULL DEFAULT ''");
        }
        if (!in_array('customer_texts', $colNames)) {
            $pdo->exec("ALTER TABLE app_settings ADD COLUMN customer_texts TEXT NOT NULL DEFAULT ''");
        }
    } catch (Exception $e) {}

    // Inisialisasi baris tunggal settings jika belum ada
    $pdo->exec("
        INSERT OR IGNORE INTO app_settings (id, app_name, app_tagline, app_description, barista_status, barista_offline_message, tip_enabled, tip_options)
        VALUES (1, 'KOPOR', 'Kopi Kantor', 'Layanan Kopi Meja Kerja Gratis Kantor', 'aktif', 'Barista sedang di luar / tidak masuk. Pemesanan kopi sementara ditutup.', 1, '[2000, 5000, 10000, 20000]');
    ");

    // Seed kredensial admin default bila masih kosong (username: admin, password: kopor123)
    try {
        $hash = $pdo->query("SELECT admin_password_hash FROM app_settings WHERE id = 1")->fetchColumn();
        if (!$hash) {
            $pdo->prepare("UPDATE app_settings SET admin_username = 'admin', admin_password_hash = ? WHERE id = 1")
                ->execute([password_hash('kopor123', PASSWORD_DEFAULT)]);
        }
    } catch (Exception $e) {}

    // 7. Rooms & Tables (Master Ruangan dan Meja Dinamis)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rooms (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT UNIQUE NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tables (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            room_id INTEGER NOT NULL,
            table_name TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
        );
    ");

    // Seed master ruangan & meja jika masih kosong
    $roomCount = (int)$pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
    if ($roomCount === 0) {
        $initialRooms = [
            'Lt. 1 - Lobby & Reception' => ['Meja Tamu 1', 'Meja Tamu 2', 'Sofa Lounge'],
            'Lt. 2 - Open Workspace A' => ['Meja A-01', 'Meja A-02', 'Meja A-03', 'Meja A-04', 'Meja A-05', 'Meja A-06', 'Meja A-07', 'Meja A-08'],
            'Lt. 2 - Open Workspace B' => ['Meja B-01', 'Meja B-02', 'Meja B-03', 'Meja B-04', 'Meja B-05', 'Meja B-06'],
            'Lt. 3 - Ruang Meeting Alpha' => ['Meja Utama (Alpha)'],
            'Lt. 3 - Ruang Meeting Beta' => ['Meja Utama (Beta)'],
            'Lt. 4 - Executive & Boardroom' => ['Meja Rapat Board', 'Meja Direksi 1', 'Meja Direksi 2']
        ];

        $stmtRoom = $pdo->prepare("INSERT INTO rooms (name) VALUES (?)");
        $stmtTable = $pdo->prepare("INSERT INTO tables (room_id, table_name) VALUES (?, ?)");

        foreach ($initialRooms as $roomName => $tablesList) {
            $stmtRoom->execute([$roomName]);
            $roomId = $pdo->lastInsertId();
            foreach ($tablesList as $tableName) {
                $stmtTable->execute([$roomId, $tableName]);
            }
        }
    }

    // 8. Categories Seeding
    $catCount = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    if ($catCount === 0) {
        $categories = [
            ['Signature', 'signature'],
            ['Espresso Based', 'espresso-based'],
            ['Non-Coffee', 'non-coffee'],
            ['Manual Brew', 'manual-brew']
        ];
        $stmtCat = $pdo->prepare("INSERT OR IGNORE INTO categories (name, slug) VALUES (?, ?)");
        foreach ($categories as $cat) {
            $stmtCat->execute($cat);
        }
    }

    // 9. Purchases (Pencatatan Belanja Bahan Kopi & Operasional)
    //    Satu baris = satu barang. Dikelompokkan oleh transaction_id.
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS purchases (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            item_name TEXT NOT NULL,
            category TEXT NOT NULL DEFAULT 'Bahan Baku',
            quantity REAL NOT NULL DEFAULT 1,
            unit TEXT NOT NULL DEFAULT 'pcs',
            price_per_unit INTEGER NOT NULL DEFAULT 0,
            total_price INTEGER NOT NULL DEFAULT 0,
            purchased_by TEXT DEFAULT 'Barista',
            purchased_at DATETIME NOT NULL,
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 9b. Header transaksi belanja (satu transaksi bisa berisi banyak barang)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS purchase_transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            transaction_code TEXT UNIQUE NOT NULL,
            purchased_at DATETIME NOT NULL,
            purchased_by TEXT DEFAULT 'Barista',
            notes TEXT,
            total_price INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // Hubungkan baris belanja lama ke transaksi (satu baris lama = satu transaksi),
    // agar data produksi yang sudah ada tetap tampil setelah fitur multi-item aktif.
    try {
        $purchCols = array_column($pdo->query("PRAGMA table_info(purchases)")->fetchAll(), 'name');
        if (!in_array('transaction_id', $purchCols)) {
            $pdo->exec("ALTER TABLE purchases ADD COLUMN transaction_id INTEGER");
        }

        $legacyRows = $pdo->query("SELECT * FROM purchases WHERE transaction_id IS NULL ORDER BY id ASC")->fetchAll();
        if (!empty($legacyRows)) {
            $insHeader = $pdo->prepare("
                INSERT INTO purchase_transactions
                    (transaction_code, purchased_at, purchased_by, notes, total_price, created_at)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $updItem = $pdo->prepare("UPDATE purchases SET transaction_id = ? WHERE id = ?");

            $pdo->beginTransaction();
            foreach ($legacyRows as $p) {
                $code = 'TRX-LEGACY-' . str_pad((string)$p['id'], 6, '0', STR_PAD_LEFT);
                $insHeader->execute([
                    $code,
                    $p['purchased_at'],
                    $p['purchased_by'] ?: 'Barista',
                    $p['notes'] ?? '',
                    (int)($p['total_price'] ?? 0),
                    $p['created_at'] ?: $p['purchased_at'],
                ]);
                $updItem->execute([(int)$pdo->lastInsertId(), $p['id']]);
            }
            $pdo->commit();
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
    }

    // Index untuk mempercepat filter riwayat & hitung "selesai hari ini".
    try {
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(status)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_orders_completed_at ON orders(completed_at)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_purchases_transaction ON purchases(transaction_id)");
    } catch (Exception $e) {}

    // Catatan: tidak ada seed contoh — tabel belanja dibiarkan kosong
    // agar deploy produksi mulai bersih dari awal.

    // 10. Push Subscriptions (Web Push / notifikasi saat PWA tertutup)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS push_subscriptions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            endpoint TEXT UNIQUE NOT NULL,
            p256dh TEXT NOT NULL,
            auth TEXT NOT NULL,
            user_agent TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            last_seen_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 11. Push Config (menyimpan kunci VAPID agar tidak berubah-ubah).
    // Disimpan di database karena folder config/ belum tentu writable di shared hosting.
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS push_config (
            key TEXT PRIMARY KEY,
            value TEXT NOT NULL
        );
    ");
}

// Daftar teks/deskripsi halaman customer yang bisa diedit admin.
// Format: key => [label, default, tipe('text'|'textarea'), placeholder opsional]
// Placeholder yang didukung: {app_name} pada hero_title, {table} pada status_diantar_desc.
function koporCustomerTextGroups(): array {
    return [
        'Header & Hero' => [
            'brand_subtitle' => ['Subjudul di bawah nama aplikasi', 'Layanan Kopi Meja Kerja', 'text'],
            'hero_badge'     => ['Badge kecil di hero', 'Freshly Brewed for Your Focus', 'text'],
            'hero_title'     => ['Judul besar hero (boleh pakai {app_name})', 'Pesan Kopi Tanpa Antre, Diantar ke Meja!', 'text'],
        ],
        'Katalog Menu' => [
            'menu_section_title'      => ['Judul daftar menu', 'Daftar Menu Kopi', 'text'],
            'menu_search_placeholder' => ['Placeholder kolom pencarian', 'Cari nama kopi, rasa, atau bahan...', 'text'],
            'product_default_desc'    => ['Deskripsi default menu tanpa deskripsi', 'Pilihan racikan kopi segar dari barista kantor.', 'text'],
            'menu_empty_title'        => ['Judul saat menu tidak ditemukan', 'Menu Tidak Ditemukan', 'text'],
            'menu_empty_desc'         => ['Deskripsi saat menu tidak ditemukan', 'Coba gunakan kata kunci lain.', 'text'],
        ],
        'Lokasi & Meja' => [
            'location_modal_title' => ['Judul modal lokasi', 'Lokasi Meja Pemesan', 'text'],
            'location_modal_desc'  => ['Deskripsi modal lokasi', 'Agar barista mengantar kopi tepat ke meja Anda', 'text'],
            'location_hint'        => ['Catatan kecil di modal lokasi', 'Jika Anda memindai QR code di meja, data ini otomatis terisi.', 'text'],
        ],
        'Kustomisasi & Konfirmasi' => [
            'customize_modal_desc' => ['Deskripsi modal kustomisasi', 'Pilihan kustomisasi racikan barista', 'text'],
            'confirm_modal_desc'   => ['Deskripsi modal konfirmasi', 'Periksa detail pesanan Anda', 'text'],
            'confirm_name_hint'    => ['Catatan di bawah input nama pemesan', 'Nama ini akan dipanggil barista saat kopi diantar ke meja.', 'text'],
        ],
        'Pelacakan Pesanan' => [
            'tracking_modal_title'   => ['Judul modal pelacakan', 'Status Pesanan Kopi', 'text'],
            'status_menunggu_title'  => ['Status: Menunggu Konfirmasi — judul', 'Menunggu Konfirmasi Barista', 'text'],
            'status_menunggu_desc'   => ['Status: Menunggu Konfirmasi — deskripsi', 'Pesanan Anda sedang menunggu dikonfirmasi oleh barista. Mohon tunggu sebentar ya.', 'text'],
            'status_diterima_title'  => ['Status: Diterima — judul', 'Pesanan Diterima Barista', 'text'],
            'status_diterima_desc'   => ['Status: Diterima — deskripsi', 'Pesanan masuk antrean barista kantor.', 'text'],
            'status_diproses_title'  => ['Status: Diproses — judul', 'Kopi Sedang Diracik', 'text'],
            'status_diproses_desc'   => ['Status: Diproses — deskripsi', 'Barista sedang meracik kopi pesanan Anda.', 'text'],
            'status_diantar_title'   => ['Status: Diantar — judul', 'Kopi Sedang Diantar!', 'text'],
            'status_diantar_desc'    => ['Status: Diantar — deskripsi (boleh pakai {table})', 'Kopi sudah siap dan dibawa menuju meja Anda.', 'text'],
            'status_selesai_title'   => ['Status: Selesai — judul', 'Kopi Telah Sampai!', 'text'],
            'status_selesai_desc'    => ['Status: Selesai — deskripsi', 'Selamat menikmati kopi kantor! Semoga harimu menyenangkan.', 'text'],
            'track_tip_title'        => ['Tip di halaman pantau — judul', 'Dukung Barista Kita ☕', 'text'],
            'track_tip_caption'      => ['Tip di halaman pantau — ajakan/caption', 'Sambil menunggu kopi, Anda bisa memberi tip untuk barista dengan scan QRIS di bawah. Apresiasi Anda sangat berarti!', 'textarea'],
            'track_tip_pay_button'   => ['Tip di halaman pantau — label tombol konfirmasi bayar', 'Saya Sudah Bayar Tip', 'text'],
            'track_tip_thanks'       => ['Tip di halaman pantau — ucapan terima kasih', 'Terima kasih! Tip Anda sudah tercatat untuk barista kami.', 'text'],
            'wait_reminder_title'    => ['Pengingat barista belum konfirmasi — judul', 'Barista Belum Mengonfirmasi Pesanan', 'text'],
            'wait_reminder_desc'     => ['Pengingat barista belum konfirmasi — deskripsi', 'Pesanan Anda sudah lebih dari 2 menit menunggu konfirmasi. Mohon tunggu, barista akan segera merespons.', 'textarea'],
            'wait_reminder_late'     => ['Pengingat tambahan setelah 5 menit', 'Sudah lebih dari 5 menit. Jika mendesak, silakan hubungi barista langsung.', 'text'],
            'wait_reminder_toast'    => ['Pesan toast pengingat', 'Pesanan Anda belum dikonfirmasi barista. Mohon tunggu sebentar ya.', 'text'],
            'wait_reminder_notif_title' => ['Judul notifikasi browser pengingat', 'Pesanan Menunggu Konfirmasi', 'text'],
            'wait_reminder_notif_body'  => ['Isi notifikasi browser pengingat', 'Barista belum mengonfirmasi pesanan Anda. Ketuk untuk memantau pesanan.', 'text'],
        ],
        'Ulasan & Tip' => [
            'feedback_title'  => ['Judul modal ulasan', 'Bagaimana Rasa Kopinya?', 'text'],
            'feedback_desc'   => ['Deskripsi modal ulasan', 'Penilaian Anda sangat berharga bagi barista kantor kami', 'text'],
            'tip_label'       => ['Label bagian tip', 'Beri Tip Barista (Opsional)', 'text'],
            'tip_qris_hint'   => ['Instruksi scan QRIS', 'Scan QRIS Barista di bawah via GoPay/OVO/Dana/BCA:', 'text'],
            'tip_team_name'   => ['Nama penerima tip', 'Kopor Barista Team', 'text'],
            'tip_auto_note'   => ['Catatan otomatis selesai setelah tip', 'Setelah transaksi tip berhasil, pesanan otomatis ditandai SELESAI.', 'text'],
        ],
        'Barista Offline' => [
            'offline_banner_title' => ['Judul banner saat barista di luar', 'Barista Sedang di Luar / Tidak Masuk', 'text'],
        ],
    ];
}

function koporCustomerTextDefaults(): array {
    $flat = [];
    foreach (koporCustomerTextGroups() as $fields) {
        foreach ($fields as $key => $meta) {
            $flat[$key] = $meta[1];
        }
    }
    return $flat;
}
