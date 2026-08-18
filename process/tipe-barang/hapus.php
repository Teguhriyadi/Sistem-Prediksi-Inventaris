<?php

/**
 * Memuat file fungsi-fungsi helper global aplikasi.
 */
require_once __DIR__ . '/../../config/helper.php';

/**
 * Pengecekan metode request:
 * Jika halaman diakses bukan menggunakan metode HTTP POST,
 * maka pengguna akan dialihkan kembali ke halaman indeks tipe barang.
 */
if (!is_post()) {
    redirect('/modules/tipe-barang/index');
}

try {
    /**
     * Mengambil dan membersihkan ID tipe barang yang dikirimkan melalui data POST,
     * memastikan nilainya berupa integer positif.
     */
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    /**
     * Jika ID tidak valid (kurang dari atau sama dengan 0), 
     * set pesan flash error dan alihkan kembali ke halaman indeks tipe barang.
     */
    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/tipe-barang/index');
    }

    /**
     * Memeriksa keberadaan data tipe barang di dalam database berdasarkan ID 
     * sekaligus mengambil nama tipe untuk kebutuhan pencatatan log aktivitas.
     */
    $sql = "SELECT nama_tipe FROM tipe_barang WHERE id = $id LIMIT 1";
    $result = query($sql);
    $row = fetch_one($result);

    /**
     * Jika data tipe barang tidak ditemukan di database, 
     * set pesan flash error dan alihkan kembali ke halaman indeks tipe barang.
     */
    if (!$row) {
        set_flash('error', 'Data tidak ditemukan.', 'danger');
        redirect('/modules/tipe-barang/index');
    }

    $nama = $row['nama_tipe'];

    /**
     * Membentuk dan menjalankan query SQL untuk menghapus data tipe barang berdasarkan ID.
     */
    $sql = "DELETE FROM tipe_barang WHERE id = $id";
    query($sql);

    /**
     * Mencatat log aktivitas penghapusan data tipe barang ke dalam sistem.
     */
    log_aktivitas('Hapus', 'tipe_barang', $id, 'Hapus tipe barang: ' . $nama);

    /**
     * Menyetel pesan flash sukses dan mengalihkan pengguna kembali ke halaman indeks tipe barang.
     */
    set_flash('success', 'Tipe barang berhasil dihapus.', 'success');
    redirect('/modules/tipe-barang/index');

} catch (Exception $e) {
    /**
     * Penanganan error: Jika terjadi kesalahan (misalnya kendala relasi foreign key 
     * karena tipe barang masih direferensikan oleh tabel barang), set pesan flash error 
     * dan alihkan kembali ke halaman indeks tipe barang.
     */
    set_flash('error', 'Terjadi kesalahan. Data gagal dihapus. Mungkin data masih digunakan.', 'danger');
    redirect('/modules/tipe-barang/index');
}
