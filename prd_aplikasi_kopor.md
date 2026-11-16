# Product Requirements Document (PRD)
**Nama Produk:** Kopor (Kopi Kantor)
**Platform:** Web App / Mobile Web (Customer) & Web Dashboard (Admin)
**Versi:** 1.0

---

## 1. Pendahuluan
**Kopor (Kopi Kantor)** adalah aplikasi layanan pemesanan kopi internal kantor yang dirancang untuk memberikan kemudahan bagi karyawan atau tamu dalam memesan kopi langsung dari meja mereka. Dengan memindai QR Code yang terintegrasi dengan nomor meja dan ruangan, pengguna dapat melihat menu, melakukan kustomisasi pesanan, melacak status pesanan, dan memberikan feedback.

## 2. Tujuan Produk
- Mempercepat dan mempermudah proses pemesanan kopi di lingkungan kantor tanpa perlu antre.
- Menghindari kesalahan pesanan melalui fitur kustomisasi dan konfirmasi nama pemesan.
- Membantu pengelola (admin/barista) dalam mengelola inventaris, menu, dan antrean pesanan secara sistematis.

## 3. Target Pengguna (Roles)
1. **Customer:** Karyawan atau tamu kantor yang ingin memesan kopi ke meja mereka.
2. **Admin/Barista:** Petugas yang menerima pesanan, membuat kopi, dan mengelola katalog produk.

---

## 4. Fitur & Kebutuhan Fungsional

### 4.1. Sisi Customer (End-User)
Sisi customer dirancang berfokus pada kecepatan dan kemudahan akses melalui _mobile browser_.

*   **1. Pemindaian QR & Identifikasi Lokasi**
    *   Customer memindai QR code yang ada di meja.
    *   Sistem secara otomatis menangkap data **Nomor Meja** dan **Ruangan** dari QR code tersebut tanpa perlu input manual.
*   **2. Halaman Menu Utama**
    *   Sistem langsung mengarahkan pengguna ke halaman katalog menu Kopor.
    *   Menampilkan seluruh daftar minuman/kopi yang tersedia.
    *   Terdapat fitur **Sort/Filter berdasarkan Kategori** (misal: Signature, Espresso Based, Non-Coffee).
*   **3. Detail Produk & Call to Action (CTA)**
    *   Setiap item menu menampilkan informasi lengkap (Nama, Harga, dan Deskripsi Menu).
    *   Terdapat tombol CTA (misal: "Pesan" atau "Tambah") pada setiap item.
*   **4. Pop-up Kustomisasi Pesanan**
    *   Setelah tombol CTA diklik, akan muncul pop-up untuk kustomisasi pesanan yang meliputi:
        *   **Suhu:** Hot / Ice
        *   **Tingkat Kemanisan:** No Sugar / Less Sugar / Normal
        *   **Jumlah Shot Espresso:** One Shot / Double Shot / Triple Shot
    *   Terdapat tombol "Lanjut Pesan" setelah kustomisasi dipilih.
*   **5. Pop-up Konfirmasi Pesanan**
    *   Sebelum pesanan dikirim ke admin, muncul form konfirmasi.
    *   Customer **wajib menginput Nama Pemesan**.
    *   Terdapat dua tombol:
        1.  **"Konfirmasi Pesanan"**: Mengirim pesanan ke sistem.
        2.  **"Ubah Pesanan"**: Kembali ke halaman sebelumnya jika ada kesalahan.
*   **6. Pelacakan Status Pesanan (Live Tracking)**
    *   Setelah konfirmasi, customer dialihkan ke halaman pelacakan status.
    *   Status pesanan harus *real-time* atau otomatis di-refresh:
        *   **Diterima:** Pesanan masuk ke sistem admin.
        *   **Diproses:** Kopi sedang dibuat oleh barista.
        *   **Diantar:** Kopi sedang dalam perjalanan ke meja customer.
*   **7. Post-Order (Penilaian & Tipping)**
    *   Setelah status pesanan selesai/sampai, sistem akan menampilkan halaman ulasan.
    *   Customer dapat memberikan:
        *   **Penilaian (Rating):** Bintang 1-5.
        *   **Kritik & Saran:** Input teks *free-form*.
        *   **Tip (Opsional):** Fitur pemberian tip untuk barista menggunakan scan barcode e-wallet (QRIS) atau metode lainnya.

### 4.2. Sisi Admin (Dashboard)
Dashboard admin dirancang untuk penggunaan di tablet atau desktop (PC) untuk operasional barista.

*   **1. Manajemen Katalog Kopi (CMS)**
    *   Admin dapat menambah (Add), mengedit (Edit), menghapus (Delete), dan menyembunyikan/menampilkan (Toggle Ketersediaan) menu kopi.
    *   **Halaman Input Kopi:** Menyediakan form untuk:
        *   Upload Gambar Menu.
        *   Nama dan Deskripsi Menu.
        *   Harga (opsional, tergantung kebijakan kantor).
        *   Pilihan Kustomisasi (mengatur opsi apa saja yang bisa diakses di menu ini, misal: menu tertentu tidak bisa "Hot").
*   **2. Manajemen Pesanan (Order Management)**
    *   Dashboard menampilkan daftar antrean pesanan masuk.
    *   Dikelompokkan menjadi tiga kolom/tab status:
        *   **Pesanan Masuk (Tersedia):** Pesanan baru yang belum dikerjakan. Menampilkan nama pemesan, nomor meja, ruangan, dan detail kustomisasi.
        *   **Diproses:** Pesanan yang sedang diracik.
        *   **Selesai:** Pesanan yang sudah jadi dan diserahkan/diantar. (Admin bisa mengubah status ini dengan satu kali klik).
*   **3. Laporan Feedback & Tip**
    *   Pada detail riwayat pesanan yang sudah selesai, admin dapat melihat rating, kritik, serta saran dari customer.
    *   Menampilkan rekap histori penerimaan Tip (jika ada sistem rekam jejak tipping).

---

## 5. User Flow Singkat

1. **Scan QR** -> 2. **Pilih Kopi (Sort/Filter)** -> 3. **Klik Pesan** -> 4. **Pilih Kustomisasi (Hot/Ice, Sugar, Shot)** -> 5. **Isi Nama & Konfirmasi** -> 6. **Pantau Status (Diterima -> Diproses -> Diantar)** -> 7. **Kopi Diterima** -> 8. **Isi Rating, Saran, & Beri Tip (Opsional)**.

---

## 6. Asumsi & Kebutuhan Teknis Lanjutan
1. **QR Code Generator:** Admin harus bisa men-generate QR Code statis yang isinya URL mengandung parameter `?ruangan=X&meja=Y`.
2. **Real-time Update:** Disarankan menggunakan *WebSockets* atau sistem *polling* sederhana agar layar status pesanan di sisi customer otomatis berubah saat admin mengklik tombol "Proses/Antar" tanpa harus menekan tombol *refresh*.
3. **Database:** Perlu mendesain skema relasi antara tabel `Users/Admins`, `Products`, `Orders`, `Order_Details`, dan `Feedbacks`.