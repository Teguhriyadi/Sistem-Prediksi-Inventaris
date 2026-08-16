<?php

/**
 * Memuat file fungsi-fungsi pembantu (helper) global aplikasi.
 */
require_once __DIR__ . '/../../config/helper.php';

/**
 * Pengecekan otorisasi:
 * Memastikan bahwa pengguna sudah login dan memiliki role 'SPL'. 
 * Jika tidak memenuhi syarat, pengguna akan dialihkan ke halaman dashboard.
 */
if (!auth() || !role('SPL')) {
    redirect('/modules/dashboard');
}

/**
 * Mengambil parameter URL 'back' untuk menentukan halaman tujuan pengalihan setelah proses selesai. 
 * Menggunakan nilai default '/modules/dashboard' jika parameter tidak ada.
 */
$back = $_GET['back'] ?? '/modules/dashboard';

/**
 * Mengambil parameter 'id_barang' jika proses sinkronisasi stok hanya ingin dijalankan 
 * untuk barang tertentu (filter ID barang). Jika bernilai 0, maka proses dilakukan untuk semua barang.
 */
$id_barang_filter = isset($_GET['id_barang']) ? (int)$_GET['id_barang'] : 0;

/**
 * Mengatur agar eksekusi script tidak memiliki batasan waktu (set_time_limit(0)) 
 * dan mengizinkan script tetap berjalan meskipun klien/browser menutup koneksi (ignore_user_abort(true)),
 * karena proses rekapitulasi stok besar bisa memakan waktu lama.
 */
set_time_limit(0);
ignore_user_abort(true);

try {
    /**
 * Memulai transaksi database secara manual dengan mematikan autocommit 
 * serta melakukan penguncian tabel (LOCK TABLES) untuk menjaga konsistensi data stok 
 * dari potensi race condition saat proses hitung ulang (rebuild).
     */
    mysqli_query($conn, "SET autocommit = 0");
    mysqli_query($conn, "LOCK TABLES barang WRITE, transaksi_masuk WRITE, transaksi_keluar WRITE, riwayat_stok WRITE");

    /**
     * Membersihkan (menghapus) data riwayat stok sebelumnya. 
     * Jika $id_barang_filter diisi, penghapusan hanya berlaku pada barang tersebut; 
     * jika tidak, seluruh data riwayat stok akan dikosongkan untuk dibangun ulang.
    */
    $sqlClearRiwayat = "DELETE FROM riwayat_stok" . ($id_barang_filter > 0 ? " WHERE id_barang = $id_barang_filter" : "");
    query($sqlClearRiwayat);

    /**
        * Mengambil daftar data barang yang akan diproses (bisa seluruh barang atau berdasarkan filter ID).
     */
    $sqlBarang = "SELECT id, kode_barang, nama_barang FROM barang " . ($id_barang_filter > 0 ? " WHERE id = $id_barang_filter " : "") . " ORDER BY id";
    $resBarang = query($sqlBarang);
    $barang_all = fetch_all($resBarang);

    // Inisialisasi variabel penghitung statistik proses
    $totalBarang = 0;
    $totalMasuk  = 0;
    $totalKeluar = 0;

    // Melakukan perulangan untuk setiap barang guna menghitung ulang mutasi stok per periode
    foreach ($barang_all as $brg) {
        $id_b = (int)$brg['id'];
        $totalBarang++;

        /**
         * Mengambil total jumlah barang masuk yang dikelompokkan berdasarkan periode bulanan (YYYY-MM-01).
         */
        $qMasuk = "SELECT DATE_FORMAT(tanggal_masuk, '%Y-%m-01') AS periode,
                          COALESCE(SUM(jumlah_masuk), 0) AS jml
                   FROM transaksi_masuk
                   WHERE id_barang = $id_b
                   GROUP BY periode ORDER BY periode ASC";
        $rMasuk = fetch_all(query($qMasuk));
        $masukPeriode = [];
        foreach ($rMasuk as $mm) { $masukPeriode[$mm['periode']] = (int)$mm['jml']; $totalMasuk += (int)$mm['jml']; }

        /**
         * Mengambil total jumlah barang keluar yang dikelompokkan berdasarkan periode bulanan (YYYY-MM-01).
         */
        $qKeluar = "SELECT DATE_FORMAT(tanggal_keluar, '%Y-%m-01') AS periode,
                           COALESCE(SUM(jumlah_keluar), 0) AS jml
                    FROM transaksi_keluar
                    WHERE id_barang = $id_b
                    GROUP BY periode ORDER BY periode ASC";
        $rKeluar = fetch_all(query($qKeluar));
        $keluarPeriode = [];
        foreach ($rKeluar as $kk) { $keluarPeriode[$kk['periode']] = (int)$kk['jml']; $totalKeluar += (int)$kk['jml']; }

        /**
         * Menggabungkan daftar seluruh periode unik dari transaksi masuk dan keluar, 
         * lalu mengurutkannya secara kronologis.
         */
        $periodes = array_unique(array_merge(array_keys($masukPeriode), array_keys($keluarPeriode)));
        sort($periodes, SORT_STRING);

        $stokAkhirSebelumnya = 0;

        // (Opsional/Cadangan) Pengecekan stok awal barang dari database jika diperlukan
        $qAwalManual = "SELECT stok_awal FROM barang WHERE id = $id_b LIMIT 1";
        $rowAwal = fetch_one(query($qAwalManual));
        $stokAwalBarang = isset($rowAwal['stok']) ? null : null;

        $stokBerjalan = 0;

        /**
         * Melakukan iterasi per periode bulan untuk menghitung stok awal, mutasi, 
         * dan stok akhir secara berkesinambungan (running balance).
         */
        foreach ($periodes as $periode) {
            $jmlMasuk = $masukPeriode[$periode] ?? 0;
            $jmlKeluar = $keluarPeriode[$periode] ?? 0;
            $sAwal = $stokBerjalan;
            $sAkhir = $stokBerjalan + $jmlMasuk - $jmlKeluar;

            // Menyimpan hasil kalkulasi riwayat stok per periode ke dalam database
            query("INSERT INTO riwayat_stok (id_barang, periode, jumlah_masuk, jumlah_keluar, stok_awal, stok_akhir)
                   VALUES ($id_b, '$periode', $jmlMasuk, $jmlKeluar, $sAwal, $sAkhir)");

            $stokBerjalan = $sAkhir;
        }

        // Memperbarui nilai stok akhir saat ini pada tabel master barang
        query("UPDATE barang SET stok = $stokBerjalan WHERE id = $id_b LIMIT 1");
    }

    /**
     * Membuka kembali kunci tabel (UNLOCK TABLES) dan menyimpan perubahan secara permanen (COMMIT) 
     * setelah seluruh proses iterasi barang selesai tanpa kendala.
     */
    mysqli_query($conn, "UNLOCK TABLES");
    mysqli_query($conn, "COMMIT");

    // Mencatat log aktivitas sinkronisasi stok yang dilakukan oleh pengguna
    log_aktivitas('Maintenance', 'rebuild_stok', null, "Rebuild stok & riwayat: $totalBarang barang, total masuk=$totalMasuk, keluar=$totalKeluar.");

    // Menyetel pesan sukses dan mengalihkan pengguna kembali ke halaman asal
    set_flash('success', "Sinkronisasi stok selesai! $totalBarang barang, total masuk=$totalMasuk, keluar=$totalKeluar. Dashboard, laporan, prediksi sekarang realtime.", 'success');
    redirect($back);

} catch (Exception $e) {
    /**
     * Penanganan error: Jika terjadi kegagalan/exception di tengah proses, 
     * batalkan seluruh perubahan database (ROLLBACK) dan lepaskan kunci tabel (UNLOCK TABLES), 
     * lalu catat pesan error ke flash session.
     */
    @mysqli_query($conn, "ROLLBACK");
    @mysqli_query($conn, "UNLOCK TABLES");
    set_flash('error', 'Gagal rebuild stok: ' . $e->getMessage(), 'danger');
    redirect($back);
}
