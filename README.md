# 📦 Sistem Manajemen Inventaris Barang
**PT Cybersmart Network Asia - Service Point Cirebon**

Sistem Informasi Manajemen Inventaris (Inventory Management System) berbasis Web PHP yang dirancang untuk mengelola stok barang, transaksi masuk & keluar, proses permintaan barang oleh teknisi, validasi supervisor (SPL), pemantauan stok *real-time*, hingga peramalan/prediksi kebutuhan stok menggunakan metode *Simple Moving Average (SMA)*.

---

## 🚀 Fitur Utama & Modul Sistem

### 1. Autentikasi (Login & Logout)
* Sistem keamanan berbasis *session* dengan pemisahan hak akses peran (**SPL** dan **Teknisi**).
* Setiap aktivitas login dan logout tercatat secara otomatis pada tabel `log_aktivitas`.

### 2. Dashboard Interaktif
* **Ringkasan Data:** Total jumlah barang, total stok keseluruhan, jumlah barang dengan stok menipis, serta total transaksi bulanan.
* **Grafik Visual:** Menampilkan grafik riwayat barang masuk dan keluar selama 6 bulan terakhir.
* **Peran Khusus:** Tampilan dashboard disesuaikan dengan role user (SPL untuk monitoring total & validasi, Teknisi untuk tugas harian & shortcut).

### 3. Manajemen Data Barang (Master Data)
* **CRUD Barang:** Tambah, ubah, dan hapus data barang lengkap dengan unggah foto produk.
* **Validasi Keamanan:** Sistem mencegah penghapusan barang yang sudah memiliki riwayat transaksi agar integritas data tetap terjaga.
* **Pencarian & Filter:** Fitur *search* berdasarkan nama/kode barang, *filter* berdasarkan tipe, serta *pagination*.

### 4. Transaksi Barang Masuk
* Pembuatan kode transaksi otomatis (contoh: `BM-YYYYMMDD-001`).
* **Sistem Trigger Otomatis:** Ketika transaksi masuk disimpan, stok barang akan bertambah secara otomatis dan rekap riwayat bulanan diperbarui.

### 5. Permintaan Barang (Khusus Teknisi)
* Teknisi dapat mengajukan permintaan barang dengan status awal **Pending**.
* Memantau status permintaan secara *real-time* (Pending / Disetujui / Ditolak) beserta catatan dari SPL.

### 6. Validasi Permintaan Barang (Khusus SPL)
* SPL memverifikasi daftar permintaan dari teknisi dengan indikator warna stok (Merah = Habis, Kuning = Kurang, Hijau = Cukup).
* **Transaksi Atomik (`mysqli_begin_transaction`):** Jika disetujui, sistem otomatis mengurangi stok, mencatat transaksi keluar, memperbarui riwayat stok, dan menghubungkan data transaksi secara aman.

### 7. Transaksi Barang Keluar Langsung (Khusus SPL)
* Pencatatan barang keluar secara manual tanpa melalui permintaan teknisi (untuk keperluan darurat/khusus).
* Validasi otomatis terhadap ketersediaan stok saat ini.

### 8. Monitoring Stok Real-Time & Peringatan
* Sistem melacak stok secara langsung dan memberikan badge status warna:
  * 🟢 **Hijau (Aman):** Stok di atas stok minimum.
  * 🟡 **Kuning (Menipis):** Stok di bawah atau sama dengan stok minimum.
  * 🔴 **Merah (Habis):** Stok kosong ($0$).

### 9. Prediksi Kebutuhan Stok (Simple Moving Average / SMA)
* Perhitungan peramalan stok menggunakan metode rata-rata bergerak (*Moving Average*).
* Menentukan *window size* ($3, 4,$ atau $6$ bulan) untuk memprediksi kebutuhan periode berikutnya.
* Dilengkapi evaluasi tingkat error (MAE) dan rekomendasi jumlah pengadaan.

### 10. Laporan Sistem
* **Laporan Data Barang:** Rekap inventaris lengkap dengan status stok dan filter tipe.
* **Laporan Stok Bulanan:** Analisis stok awal, masuk, keluar, dan akhir per periode beserta nilai total inventaris.
* **Laporan Transaksi Masuk & Keluar:** Filter berdasarkan rentang tanggal dan tujuan.
* **Laporan Evaluasi Prediksi:** Sebagai bahan pertimbangan manajemen dalam pengadaan barang.

### 11. Kelola Akun (Manajemen User)
* Hak akses eksklusif bagi role **SPL** untuk menambah, mengedit, menonaktifkan, atau mereset password akun pengguna (SPL & Teknisi).

---

## 👥 Hak Akses Pengguna (Role Permission)

| Modul / Fitur | SPL (Supervisor Logistik) | Teknisi |
| :--- | :---: | :---: |
| **Dashboard & Monitoring** | Full Akses (Semua Data) | Ringkasan & Tugas Harian |
| **Data Master Barang** | Tambah, Edit, Hapus, Lihat | Hanya Lihat (Read-Only) |
| **Transaksi Masuk** | Akses Penuh | Bisa Membantu Mencatat |
| **Permintaan Barang** | - (Melakukan Validasi) | Buat & Lihat Milik Sendiri |
| **Validasi Permintaan** | **Akses Penuh** (Setujui / Tolak) | - |
| **Transaksi Keluar Manual** | **Akses Penuh** | - |
| **Prediksi Stok (SMA)** | **Akses Penuh** | - |
| **Laporan Sistem** | Semua Jenis Laporan | Terbatas (Nota Terkait) |
| **Kelola Akun** | **Akses Penuh** | - |

---

## 🛠️ Instalasi & Konfigurasi

1. Pastikan server lokal seperti **XAMPP** (PHP 8.x dan MySQL) sudah terpasang.
2. Buat database baru di MySQL (misal: `db_inventaris`).
3. Import file struktur database SQL yang disediakan ke dalam database tersebut (cek : `database/schema.sql`).
4. Sesuaikan konfigurasi koneksi database pada file koneksi proyek (misal: `config.php/database.php`).
5. Buka terminal atau CMD (Command Prompt) dan ketikkan `php -S localhost:8000 index.php` (kalau tidak ditaruh di `htdocs`)
6. Jalankan project melalui browser:
   ```text
   http://localhost/nama-folder-project/