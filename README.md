# Kopor (Kopi Kantor) ☕🏢 - Versi 2.0

Aplikasi layanan pemesanan kopi internal kantor **gratis** bagi seluruh karyawan dan tamu perusahaan. Dilengkapi antarmuka **Mobile Web** untuk pemesan dan **Dashboard Kanban** untuk operasional Barista.

---

## 🌟 Fitur Utama Terbaru (Versi 1.1)

1. **Bebas Biaya (Tanpa Harga):** Kopi kantor disediakan 100% gratis untuk karyawan dan tamu perusahaan. Tidak ada input harga atau total tagihan.
2. **Status Barista Aktif / Nonaktif:** Admin dapat mengubah status barista menjadi *"Sedang di Luar / Tidak Masuk"*. Ketika nonaktif, customer akan melihat banner peringatan dan pemesanan kopi ditutup sementara.
3. **Kustomisasi Minuman Per Menu:** Admin dapat mengatur apakah menu kopi tertentu mengizinkan kustomisasi *Tingkat Kemanisan (No Sugar, Less, Normal)* dan *Shot Espresso (1 Shot, Double, Triple)* selain suhu *Ice/Hot*.
4. **Visualisasi Menu Habis:** Menu yang habis tidak dihapus dari katalog customer, melainkan diberi badge **"HABIS"**, gambar berwarna abu-abu (**grayscale filter**), dan tombol pemesanan dinonaktifkan.
5. **Kustomisasi Tampilan & Branding:** Admin dapat mengubah Nama Aplikasi, Tagline/Slogan, Deskripsi Sambutan, dan Logo khusus kantor.
6. **Kustomisasi Uang Tip & QRIS:** Admin dapat mengaktifkan/menonaktifkan tip, mengatur opsi nominal tip (misal: 2rb, 5rb, 10rb, 20rb), serta mengganti barcode QRIS barista.
7. **Manajemen Kategori Kopi Dinamis:** Fitur CRUD Kategori Kopi di CMS Admin (Tambah, Edit nama, Hapus kategori).
8. **Manajemen Ruangan & Nomor Meja Kantor:** Fitur CRUD Ruangan dan Meja kantor tersimpan di SQLite, langsung terintegrasi dengan pemilih meja customer dan generator QR code meja.
9. **Desain Mobile-First & Responsif:** Pengalaman interaktif yang dioptimalkan untuk perangkat mobile dan smartphone.

---

## 🔄 Revisi Terbaru (Versi 1.2)

1. **Pop-up Notifikasi Pesanan (PWA Admin):** Saat PWA admin sedang dibuka dan ada pesanan baru (atau masih menunggu saat aplikasi dibuka), muncul pop-up besar di dalam aplikasi lengkap dengan suara. Notifikasi sistem tetap dikirim bila izin notifikasi sudah aktif, dan ada banner ajakan mengaktifkan izin notifikasi.
2. **Sesi Login Tahan Lama:** Admin tidak akan logout sendiri saat aplikasi ditutup atau HP di-restart. Sesi berlaku 30 hari dan hanya berakhir jika admin menekan tombol **Logout**.
3. **QR Meja Polos + Unduh Gambar:** Hasil generate QR kini polos (hanya barcode hitam-putih, tanpa branding/tulisan) dan bisa diunduh sebagai **PNG** atau **JPG** resolusi tinggi, serta tetap bisa dicetak.
4. **Refresh Tetap di Halaman yang Sama:** Setiap halaman/tab yang sedang dibuka disimpan, sehingga me-refresh PWA tetap berada di halaman itu (tidak dilempar kembali ke Antrean Pesanan).
5. **Bottom Navigation Bar (Mobile):** Sidebar mobile diganti dengan bottom navigation bar berisi 5 menu utama: **Katalog Menu**, **Ulasan & Tip**, **Antrean Pesanan**, **Belanja Bahan**, dan **Lainnya** (berisi Kategori Kopi, Pilihan Beans, Ruangan & Meja, Tampilan & Branding, Uang Tip & QRIS, Keamanan, QR Meja, dan Logout).

---

## 🔄 Revisi Terbaru (Versi 1.3)

1. **Menu Pengaturan Dipecah:** Menu lama *Tampilan & Tip* kini dipisah menjadi tiga menu tersendiri: **Tampilan & Branding** (identitas aplikasi + editor seluruh teks customer), **Uang Tip & QRIS** (pengaturan tip & barcode QRIS), dan **Keamanan** (PWA & Push Notifikasi + Keamanan Login Admin).
2. **Editor Semua Teks Halaman Customer:** Selain Deskripsi Sambutan dan Slogan, kini admin dapat mengubah **seluruh tulisan yang dilihat customer** melalui menu *Tampilan & Branding > Teks & Deskripsi Halaman Customer* (hero, katalog menu, lokasi meja, kustomisasi, konfirmasi, status pelacakan, ulasan, tip, banner barista offline). Field kosong otomatis kembali ke teks default. Mendukung placeholder `{app_name}` (nama aplikasi) dan `{table}` (nomor meja).

---

## 🔄 Revisi Terbaru (Versi 1.4)

1. **Konfirmasi Pesanan oleh Barista:** Pesanan baru kini berstatus **Menunggu Konfirmasi Barista**. Customer harus menunggu sampai barista menekan tombol **"Konfirmasi Pesanan Diterima"** di kolom *Pesanan Masuk*. Setelah dikonfirmasi, status berubah menjadi *Diterima* dan barista dapat melanjutkan ("Mulai Racik Kopi" → Diproses → Diantar → Selesai). Halaman pelacakan customer menampilkan status "Menunggu Konfirmasi Barista" (teksnya dapat diedit di *Tampilan & Branding*).
2. **Tip Mengunci Tombol Ulasan:** Jika customer memilih nominal tip, tombol **"Kirim Ulasan & Selesai"** otomatis dinonaktifkan (tidak bisa diklik) karena pesanan akan selesai otomatis setelah pembayaran. Muncul tombol hijau **"Saya Sudah Bayar Tip — Selesaikan"** sebagai pemicu penyelesaian otomatis. Jika tip tidak dipilih ("Tidak Dulu"), tombol "Kirim Ulasan & Selesai" aktif seperti biasa.
3. **Unduh Barcode QRIS Tip:** Tersedia tombol **"Unduh QRIS"** di bawah barcode tip pada halaman customer (modal ulasan & tip) dan tombol **"Unduh QRIS Saat Ini"** di menu admin *Uang Tip & QRIS*. Gambar disimpan sebagai `qris-tip-kopor.png` (dengan fallback membuka gambar di tab baru bila unduhan lintas-domain diblokir).

---

## 🛠️ Perbaikan & Pembersihan (Versi 1.5)

1. **Keamanan API Belanja Bahan:** Endpoint `api/purchases.php` (daftar & ekspor) kini **wajib login admin**. Sebelumnya daftar belanja bisa dibaca tanpa login.
2. **Validasi Upload Gambar:** Upload logo & barcode QRIS kini divalidasi ekstensi **dan** tipe MIME asli (menggunakan `getimagesize`), sehingga file skrip yang disamarkan sebagai gambar ditolak. Ditambah `uploads/.htaccess` untuk mematikan eksekusi skrip di folder uploads.
3. **Pencegahan XSS (Stored):** Data dari customer (nama pemesan, catatan, ulasan) kini di-escape saat dirender di dashboard admin (kanban, pop-up pesanan, daftar ulasan).
4. **Service Worker Lebih Aman:** Service Worker tidak lagi menyimpan respons halaman PHP/API ke cache (mencegah halaman dashboard ber-sesi bocor/basi), hanya menangani request same-origin, dan memakai fallback "offline" sederhana. Cache dinaikkan ke `kopor-admin-v1.7`.
5. **Utilitas Dev Diblokir dari Web:** `generate_icons.php` dan `run.bat` tidak dapat diakses lewat browser (aturan `.htaccess`).
6. **Database Bersih Siap Deploy:** Seluruh data operasional (pesanan, item pesanan, ulasan, belanja, produk, relasi beans) dikosongkan. Hanya tersisa **kredensial admin** (`admin` / `kopor123`) dan data master dasar (kategori, ruangan & meja, pilihan beans) agar aplikasi langsung bisa dipakai dari nol. File gambar upload lama dan file sesi lama juga dibersihkan.

---

## 🔄 Revisi (Versi 1.6)

1. **Menu Customer 2 Kolom:** Katalog menu di halaman customer kini tampil **2 kolom** dengan foto di atas dan tombol **Pesan** penuh di bawah tiap kartu, jauh lebih nyaman dipakai di layar HP.
2. **Katalog Menu Admin Lebih Besar (Mobile):** Daftar menu di dashboard admin tampil sebagai **kartu besar** di layar HP (foto besar 112px, nama & deskripsi lebih besar, tombol **Tersedia/Habis** lebar penuh + tombol Edit/Hapus besar), sedangkan tampilan tabel tetap dipakai di layar desktop.
3. **Pop-up Notifikasi Melayang:** Pop-up pesanan baru kini **timbul/melayang** dari atas dengan animasi masuk, cincin cahaya (glow), ikon lonceng bergetar, dan **getaran HP** (vibrate) saat muncul, agar langsung terlihat jelas oleh admin.
4. **Notifikasi saat PWA Tertutup (Web Push):** Ditambahkan **Web Push** sungguhan (VAPID + enkripsi `aes128gcm`, implementasi murni PHP). Saat ada pesanan baru, **server** mengirim notifikasi ke HP admin, sehingga notifikasi **tetap muncul walau PWA/web sedang tidak dibuka**. Perangkat otomatis didaftarkan setelah izin notifikasi diberikan. Di menu **Keamanan** tersedia status *Web Push* dan tombol **Uji Notifikasi Server (HP Tertutup)**.
   - Kunci VAPID dibuat otomatis sekali di `config/vapid.json` (tidak dapat diakses dari web).
   - Prasyarat di produksi: **HTTPS**, izin notifikasi diberikan, dan HP terhubung internet.
   - Perangkat yang tokennya kedaluwarsa (HTTP 404/410) otomatis dihapus dari database.

---

## 🔄 Revisi (Versi 1.7) — Perbaikan Notifikasi

1. **Bug Kunci VAPID (penyebab utama notifikasi gagal):** kunci VAPID sebelumnya disimpan ke file
   `config/vapid.json`. Di shared hosting folder `config/` sering **tidak writable**, sehingga
   penyimpanan gagal diam-diam dan kunci dibuat ulang **setiap request**. Akibatnya kunci saat
   *subscribe* berbeda dengan kunci saat *kirim* → FCM menolak **403 VapidPkHashMismatch** →
   notifikasi tidak pernah muncul. Kini kunci disimpan di tabel **`push_config`** (database selalu writable).
2. **Daftar Ulang Otomatis:** bila kunci VAPID server berubah, aplikasi mendeteksinya dan
   **membuang langganan lama lalu mendaftar ulang** secara otomatis (tanpa perlu hapus data manual).
3. **Langganan Mati Dibersihkan:** respons **HTTP 403/404/410** kini juga menghapus langganan
   (sebelumnya hanya 404/410), agar tidak ada perangkat "hantu" yang terus menggagalkan pengiriman.
4. **Service Worker Lebih Andal:** `showNotification` memakai opsi lengkap (heads-up: `requireInteraction`,
   `vibrate`, `actions`) dengan **fallback minimal** bila browser menolak opsi lanjutan — notifikasi
   tidak lagi gagal senyap. Cache dinaikkan ke `kopor-admin-v1.9`.
5. **Tombol Diagnostik Notifikasi:** menu **Keamanan** kini punya tombol **Diagnostik Notifikasi** yang
   menampilkan izin browser, jumlah perangkat terdaftar, hasil pengiriman, dan **arti kode HTTP**
   (401/403/404/410) — jadi penyebab kegagalan bisa langsung diketahui dari HP.

---

## 🔄 Revisi (Versi 1.8) — Tip di Halaman Pantau & Pengingat Otomatis

1. **Tip Barista di Halaman "Pantau Pesanan":** Customer tidak perlu menunggu kopi sampai untuk memberi tip.
   Di modal **Pantau**, tersedia kartu **"Dukung Barista Kita ☕"** berisi pilihan nominal tip, **barcode QRIS**
   yang bisa di-scan langsung, tombol **Unduh QRIS**, dan tombol **"Saya Sudah Bayar Tip"**.
   Caption/teksnya bisa diubah admin di **Tampilan & Branding → Teks Halaman Customer → Pelacakan Pesanan**.
   - Tip dari halaman pantau disimpan di `orders.tip_amount` dan **tidak mengubah status pesanan**,
     sehingga pesanan yang masih diproses tidak dianggap selesai.
   - Tip yang masuk tampil sebagai badge **"Tip dari customer"** di kartu pesanan dashboard barista
     dan ikut dijumlahkan pada laporan **Total Tip**.
2. **Pengingat Berulang (Spam Notif) Bila Barista Lambat Konfirmasi:** Jika status pesanan masih
   **`menunggu`** lebih dari **2 menit**, customer otomatis mendapat pengingat berulang:
   - Kartu peringatan merah di modal Pantau beserta **hitungan waktu berjalan**.
   - Toast + **getaran HP** setiap **30 detik** (efek "spam notif") dan kilatan pada bilah Pantau melayang.
   - Bilah Pantau berubah merah dan menampilkan durasi tunggu.
   - Setelah **5 menit**, muncul pesan tambahan agar customer menghubungi barista.
   - Bila halaman sedang tidak dilihat, dikirim **notifikasi browser** (bila izin sudah diberikan).
   - Semua berhenti otomatis begitu barista mengonfirmasi pesanan (`diterima`/status berikutnya).
3. **Teks Baru yang Bisa Diedit:** 10 teks baru ditambahkan ke editor admin (judul/caption tip pantau,
   label tombol bayar, ucapan terima kasih, judul/deskripsi/pesan pengingat, dan judul/isi notifikasi browser).
4. **Migrasi Aman:** kolom `orders.tip_amount` ditambahkan otomatis lewat `ALTER TABLE` terjaga —
   data pesanan, menu, ulasan, dan pengaturan lama **tidak berubah**.

---

## 🔄 Revisi (Versi 1.9) — Spam Notifikasi Juga ke Barista

1. **Pengingat Berulang ke Barista (bukan hanya customer):** Jika ada pesanan berstatus
   **`menunggu`** lebih dari **2 menit**, barista sekarang juga mendapat peringatan berulang:
   - **Banner merah melayang** di dashboard admin (tetap terlihat di semua tab) berisi jumlah pesanan,
     kode pesanan, meja, dan durasi tunggu.
   - **Pop-up kuat** saat pesanan pertama kali melewati 2 menit (getar + bel berbunyi).
   - **Toast + getaran setiap 30 detik** dan kilatan banner (efek "spam notif").
   - Pop-up diulang setiap **90 detik** selama pesanan belum dikonfirmasi.
   - Semua berhenti otomatis setelah barista menekan **Konfirmasi Pesanan Diterima**.
2. **Web Push Pengingat (walau PWA admin tertutup):** server juga mengirim **notifikasi sistem**
   ke HP barista untuk pesanan yang belum dikonfirmasi:
   - Dipicu oleh polling customer/admin setelah respons dikirim (tidak memperlambat customer).
   - Dikirim ulang maksimal **1x per 60 detik per pesanan** (dikontrol atomik lewat kolom
     `orders.reminder_sent_at`, sehingga tidak dobel walau banyak perangkat polling bersamaan).
   - Tetap sampai walau PWA admin sedang **tertutup**, selama ada perangkat yang membuka
     halaman pesanan/pantau (customer yang menunggu atau dashboard admin).
3. **Migrasi Aman:** kolom `orders.reminder_sent_at` ditambahkan otomatis dengan `ALTER TABLE`
   terjaga — data lama tidak berubah.
4. **Anti Dobel:** pengingat hanya dikirim untuk status `menunggu`; begitu status berubah
   (`diterima`/`diproses`/dst.), pengingat langsung berhenti.

> **Catatan:** tanpa cron di hosting, pengingat Web Push dipicu oleh aktivitas halaman
> (customer memantau atau dashboard admin terbuka). Jika ingin pengingat tetap berjalan
> **tanpa ada halaman yang terbuka sama sekali**, perlu cron job di cPanel — beri tahu saya
> bila ingin ditambahkan.

---

## 🔄 Revisi (Versi 2.0) — Kuantitas, Riwayat, Waktu & Belanja Multi-Item

1. **Jumlah Pesanan (Kuantitas):** Pop-up kustomisasi sekarang punya pemilih jumlah **1–50 cup**
   dengan tombol − / +. Jumlah tampil di konfirmasi pesanan, halaman Pantau, kartu kanban admin,
   pop-up notifikasi, dan riwayat. Kolom `order_items.quantity` ditambahkan otomatis
   (`ALTER TABLE` terjaga) dan data lama otomatis bernilai **1**.
2. **Menu Riwayat Pesanan Selesai:** Tab baru **Riwayat Pesanan** (desktop) dan di menu **Lainnya**
   (mobile). Bisa difilter:
   - Rentang tanggal selesai (Dari / Sampai) + tombol cepat **Hari Ini / 7 Hari / 30 Hari / Semua**.
   - Status **Selesai / Dibatalkan / Semua**.
   - Pencarian kode pesanan, nama customer, ruangan, meja, atau nama menu.
   - Ringkasan total pesanan, total cup, rata-rata rating, dan total tip mengikuti filter.
   - Kanban antrean kini hanya menampilkan pesanan **aktif + yang selesai hari ini**, sehingga
     tidak menumpuk. Semua pesanan selesai lama tetap tersedia lengkap di Riwayat.
3. **Waktu Pesanan Sesuai Waktu Lokal (WIB):** Timestamp SQLite tetap UTC, tetapi semua tampilan
   (kartu kanban, riwayat, pop-up) sekarang mem-parse UTC dengan benar lalu menampilkan waktu
   **Asia/Jakarta**. Sebelumnya jam tampil mundur 7 jam. Kode pesanan & tanggal transaksi juga
   memakai tanggal WIB.
4. **Belanja Multi-Item per Transaksi:** Menu **Belanja Bahan** sekarang mencatat **satu transaksi
   berisi banyak barang**:
   - Form memiliki tombol **Tambah Barang**; tiap baris punya nama, kategori, qty, satuan,
     harga satuan, dan subtotal otomatis.
   - Total transaksi dihitung otomatis; edit/hapus berlaku untuk seluruh transaksi.
   - Tabel menampilkan daftar barang + qty + subtotal per transaksi, plus total pengeluaran.
   - Ekspor Excel dan cetak mengikuti format transaksi multi-item.
   - Tabel baru `purchase_transactions` + kolom `purchases.transaction_id`. Data belanja lama
     **otomatis dimigrasikan** menjadi satu transaksi per baris lama (kode `TRX-LEGACY-...`),
     jadi tidak ada data yang hilang.
5. **“Selesai Hari Ini” Benar-Benar Hari Ini:** Statistik **Selesai Hari Ini** kini menghitung
   pesanan berstatus `selesai` yang **waktu selesainya** jatuh pada tanggal hari ini (WIB), bukan
   seluruh pesanan selesai sepanjang masa. Ditambahkan kolom `orders.completed_at` yang diisi saat
   status berubah menjadi `selesai` (termasuk penyelesaian otomatis setelah tip). Data selesai lama
   di-backfill dari `updated_at`. Angka **Total Pesanan Sukses** di tab Ulasan tetap menghitung
   seluruh pesanan selesai (all-time).

> **Catatan migrasi:** tip yang diberikan dari halaman Pantau tidak lagi mengacaukan waktu selesai,
> karena `completed_at` terpisah dari `updated_at`. Semua kolom/tabel baru dibuat dengan
> `CREATE TABLE IF NOT EXISTS` / `ALTER TABLE` terjaga, sehingga data produksi tidak terhapus.

---

## 🔔 Notifikasi Tidak Muncul? (Panduan Diagnostik)

Web Push mengirim notifikasi **lewat sistem operasi** (heads-up banner), sehingga tetap muncul
walau Anda sedang memakai aplikasi lain atau PWA sedang tertutup. Jika belum muncul, periksa berurutan:

### 1. Buka menu **Keamanan → Diagnostik Notifikasi**
Tombol ini menampilkan status nyata dari HP Anda:

| Yang ditampilkan | Arti |
| :--- | :--- |
| `Izin browser: DENIED` | **Penyebab paling umum.** Notifikasi diblokir browser. |
| `Izin browser: GRANTED` + `Hasil kirim: 1 sukses` | Server berhasil kirim → masalah ada di setelan HP. |
| `Hasil kirim: 0 sukses, 1 gagal — HTTP 403` | Kunci VAPID tidak cocok → tekan *Aktifkan Izin Notifikasi* untuk daftar ulang. |
| `Perangkat di server: 0` | HP belum terdaftar → buka aplikasi sekali & aktifkan izin. |

### 2. Jika izin `DENIED` (diblokir)
Browser **tidak bisa** meminta izin ulang lewat tombol. Harus dibuka manual:

- **Android Chrome:** ketuk ikon 🔒 (gembok) di address bar → **Permissions** → **Notifications** → **Allow**.
- **Desktop Chrome:** klik ikon 🔒 → **Site settings** → **Notifications** → **Allow**.
- Setelah itu **reload** halaman admin dan tekan *Aktifkan Izin Notifikasi* lagi.

### 3. Jika izin sudah `GRANTED` tapi tetap tidak muncul
- **Android:** *Setelan → Aplikasi → Chrome → Notifikasi* harus **aktif**.
- Matikan **mode Jangan Ganggu (Do Not Disturb)** dan mode hemat baterai yang membatasi Chrome.
- **Notifikasi TIDAK muncul saat aplikasi sedang terbuka di depan layar** — ini perilaku normal browser
  (Chrome menahan notifikasi untuk origin yang sedang fokus). Uji dengan: buka admin di HP →
  tekan *Uji Notifikasi Server* → segera tekan tombol Home. Notifikasi akan muncul.
- Pastikan situs diakses lewat **HTTPS** (bukan HTTP). Web Push tidak berjalan di HTTP.

### 4. Perangkat lama otomatis dibersihkan
Bila kunci VAPID berubah atau langganan kedaluwarsa, server menerima **HTTP 403/404/410** dan
langganan itu **dihapus otomatis**. Cukup tekan *Aktifkan Izin Notifikasi* sekali untuk mendaftar ulang.

> **Catatan teknis:** kunci VAPID disimpan di tabel `push_config` (database), **bukan** di file.
> Ini penting karena folder `config/` sering tidak writable di shared hosting — bila kunci gagal
> disimpan, kunci berubah tiap request dan semua notifikasi ditolak FCM (403 VapidPkHashMismatch).

---

## 🚀 Cara Menjalankan Aplikasi

### Menggunakan File Batch (Windows)
Cukup klik ganda (*double click*):
```
run.bat
```
Script akan otomatis mendeteksi instalasi PHP lokal (seperti Laragon PHP 8.3) dan meluncurkan server pada port `8000`.

### Manual melalui Terminal / PowerShell
```powershell
& "C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe" -S 127.0.0.1:8000
```
atau jika PHP sudah terdaftar di sistem PATH:
```bash
php -S 127.0.0.1:8000
```

---

## 🌐 Alamat Akses Halaman

| Halaman | URL | Keterangan |
| :--- | :--- | :--- |
| **Customer Web (Mobile)** | `http://localhost:8000` | Memilih meja & ruangan secara manual / tersimpan di perangkat |
| **Customer Web (Scan QR Meja)** | `http://localhost:8000/?ruangan=Lt.%202%20-%20Open%20Workspace%20A&meja=Meja%20A-03` | Langsung terdeteksi lokasi ruangan & meja |
| **Admin / Barista Dashboard** | `http://localhost:8000/admin.php` | Kanban antrean, CMS menu & kategori, CRUD meja, pengaturan branding & status barista. **Diproteksi login** (default `admin` / `kopor123`, bisa diganti di menu **Keamanan**) |

---

## 🗄️ Struktur Database SQLite (`kopor.sqlite`)

- `app_settings`: Pengaturan nama aplikasi, slogan, deskripsi, logo, status barista on/off, pesan offline, konfigurasi uang tip & QRIS, kredensial admin, serta teks/deskripsi halaman customer (`customer_texts`, JSON).
- `categories`: Master kategori menu kopi kantor.
- `products`: Master menu kopi beserta opsi kustomisasi (`can_hot`, `can_ice`, `allow_sweetness`, `allow_shot`, `allow_beans`, `is_available`).
- `beans`: Master pilihan biji kopi (nama, deskripsi, `is_available`).
- `product_beans`: Relasi beans yang diizinkan per menu (customer memilih 1 saat kustomisasi).
- `rooms`: Master ruangan kantor.
- `tables`: Master nomor meja per ruangan.
- `orders`: Antrean pesanan kopi (kode order, nama pemesan, lokasi meja, status).
- `order_items`: Detail kustomisasi minuman yang dipesan.
- `feedbacks`: Ulasan kepuasan bintang 1–5, kritik/saran, dan tip barista.

---

## 🗂️ Catatan Deploy (cPanel)

- Upload isi folder ini ke `public_html/coffee` (document root subdomain `coffee.bmicorp.co.id`).
- Wajib **HTTPS** agar Service Worker, install PWA, dan notifikasi berfungsi.
- Pastikan folder berikut **writable** oleh PHP: `uploads/`, `config/sessions/` (dibuat otomatis, untuk menyimpan sesi login), dan file `kopor.sqlite`.
- File `.htaccess` di root memaksa HTTPS, memblokir unduhan `kopor.sqlite`, dan menutup akses ke folder `config/` serta `tests/`.
- **Database sudah bersih siap pakai:** hanya berisi kredensial admin (`admin` / `kopor123`) + data master dasar (kategori, ruangan & meja, pilihan beans). Tidak ada pesanan/produk/ulasan/belanja contoh. File sesi lama & gambar upload lama sudah dihapus.
- **Boleh dihapus saat upload (khusus pengembangan):** folder `tests/`, `run.bat`, dan `generate_icons.php`. Ketiganya sudah diblokir dari web, tetapi aman untuk tidak diunggah.
- Setelah naik produksi, segera ganti username/password default lewat menu **Keamanan**.

---

## 🔁 Update Aplikasi TANPA Kehilangan Data (PENTING)

Gunakan langkah ini jika aplikasi **sudah pernah dipakai** di hosting dan Anda ingin memasang versi terbaru
tetapi **semua data lama tetap utuh** (menu, pesanan, ulasan, belanja, pengaturan, username & password admin).

### ⚠️ Jangan lakukan ini
**JANGAN meng-upload `kopor.sqlite` dari komputer lokal.** File itu adalah database kosong/bersih untuk
instalasi baru. Jika ditimpa ke server, seluruh data produksi akan hilang.

### Langkah update (cara paling aman: timpa file, jangan hapus)

1. **Backup dulu (wajib).** Di cPanel → *File Manager*, masuk ke `public_html/coffee`, klik kanan
   `kopor.sqlite` → **Compress** → unduh `.zip`-nya. Lakukan hal sama untuk folder `uploads/`.
2. **Upload paket deploy** (`kopor-deploy.zip`) ke `public_html/coffee`, lalu **Extract**.
   Saat muncul konfirmasi *overwrite*, pilih **Yes / Overwrite**.
   Paket ini **tidak berisi** `kopor.sqlite`, `config/vapid.json`, `config/sessions/`, maupun
   foto-foto di `uploads/`, sehingga file-file tersebut **tidak akan tersentuh**.
3. **Buka `https://coffee.bmicorp.co.id/admin.php` sekali.** Migrasi skema berjalan **otomatis**:
   tabel `push_subscriptions` & `purchase_transactions` dibuat, dan kolom baru (`customer_texts`,
   `allow_beans`, `bean`, `order_items.quantity`, `orders.tip_amount`, `orders.reminder_sent_at`,
   `orders.completed_at`, `purchases.transaction_id`, dll.) ditambahkan **tanpa menghapus/mengubah
   baris data yang ada**. Baris belanja lama otomatis dikelompokkan menjadi transaksi legacy.
4. **Login memakai username & password LAMA Anda.** Kredensial admin tidak di-reset.
5. **Refresh PWA di HP** (tutup lalu buka lagi). Service Worker versi baru (`kopor-admin-v2.0`) akan aktif
   otomatis. Bila belum, buka *Keamanan* → pastikan status Service Worker **Aktif**.
6. **Aktifkan Web Push di tiap HP admin:** buka *Keamanan* → **Aktifkan Izin Notifikasi** →
   lalu tekan **Uji Notifikasi Server (HP Tertutup)**. Notifikasi kini muncul walau PWA tertutup.

> Jika hosting Anda **tidak mendukung Extract ZIP**, upload file satu per satu dengan struktur folder
> yang sama. Yang wajib diganti hanya: `admin.php`, `index.php`, `sw.js`, `manifest.json`, `.htaccess`,
> isi `api/`, `config/auth_guard.php`, `config/database.php`, `config/webpush.php` (baru), dan
> `uploads/.htaccess`.

### Yang berubah otomatis saat migrasi
| Item | Perilaku |
| :--- | :--- |
| Semua data lama (produk, pesanan, ulasan, belanja, ruangan, meja) | **Tidak berubah / aman** |
| Branding, teks customer, pengaturan tip, QRIS | **Dipertahankan** |
| Username & password admin | **Dipertahankan** |
| Kolom baru (`customer_texts`, `allow_beans`, `bean`, `quantity`, `completed_at`, `transaction_id`) | Ditambahkan dengan nilai default aman |
| Tabel `push_subscriptions` | Dibuat baru (kosong) |
| Tabel `purchase_transactions` | Dibuat baru; data belanja lama otomatis dimigrasikan 1 baris = 1 transaksi |
| Kunci VAPID (`config/vapid.json`) | Dibuat otomatis saat pertama dibutuhkan |

> Catatan: `config/vapid.json` berisi kunci privat notifikasi. Jangan pernah membagikannya dan jangan
> meng-upload file ini dari komputer lain. Jika folder `config/` ikut terhapus, kunci akan dibuat ulang
> otomatis — perangkat admin hanya perlu mendaftar ulang (buka *Keamanan* → aktifkan notifikasi).

