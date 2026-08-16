<?php

/**
 * Memuat file fungsi-fungsi helper global aplikasi.
 */
require_once __DIR__ . '/../../config/helper.php';

/**
 * Pengecekan metode request:
 * Jika halaman diakses bukan menggunakan metode HTTP POST,
 * maka pengguna akan dialihkan kembali ke halaman indeks data barang.
 */
if (!is_post()) {
    redirect('/modules/barang/index');
}

try {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    /**
     * Jika ID tidak valid (kurang dari atau sama dengan 0), 
     * set pesan flash error dan alihkan kembali ke halaman indeks barang.
     */
    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/barang/index');
    }

    /**
     * Memeriksa keberadaan data barang di dalam database berdasarkan ID 
     * sekaligus mengambil nama barang untuk kebutuhan pencatatan log aktivitas.
     */
    $sql = "SELECT nama_barang FROM barang WHERE id = $id LIMIT 1";
    $result = query($sql);
    $row = fetch_one($result);

    /**
     * Jika data barang tidak ditemukan di database, 
     * set pesan flash error dan alihkan kembali ke halaman indeks barang.
     */
    if (!$row) {
        set_flash('error', 'Data tidak ditemukan.', 'danger');
        redirect('/modules/barang/index');
    }

    $nama = $row['nama_barang'];

    /**
     * Membentuk dan menjalankan query SQL untuk menghapus data barang berdasarkan ID.
     */
    $sql = "DELETE FROM barang WHERE id = $id";
    query($sql);

    /**
     * Mencatat log aktivitas penghapusan data barang ke dalam sistem.
     */
    log_aktivitas('Hapus', 'barang', $id, 'Hapus barang: ' . $nama);

    /**
     * Menyetel pesan flash sukses dan mengalihkan pengguna kembali ke halaman indeks barang.
     */
    set_flash('success', 'Barang berhasil dihapus.', 'success');
    redirect('/modules/barang/index');

} catch (Exception $e) {
    /**
     * Penanganan error: Jika terjadi kesalahan (misalnya kendala relasi foreign key 
     * karena data barang masih digunakan di tabel transaksi), set pesan flash error 
     * dan alihkan kembali ke halaman indeks barang.
     */
    set_flash('error', 'Terjadi kesalahan. Data gagal dihapus. Mungkin data masih digunakan.', 'danger');
    redirect('/modules/barang/index');
}
