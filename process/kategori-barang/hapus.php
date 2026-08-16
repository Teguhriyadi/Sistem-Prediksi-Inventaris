<?php

/**
 * Memuat file fungsi-fungsi helper global aplikasi.
 */
require_once __DIR__ . '/../../config/helper.php';

/**
 * Pengecekan metode request:
 * Jika halaman diakses bukan menggunakan metode HTTP POST,
 * maka pengguna akan dialihkan kembali ke halaman indeks kategori barang.
 */
if (!is_post()) {
    redirect('/modules/kategori-barang/index');
}

try {
    /**
     * Mengambil dan membersihkan ID kategori barang yang dikirimkan melalui data POST,
     * memastikan nilainya berupa integer positif.
     */
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    /**
     * Jika ID tidak valid (kurang dari atau sama dengan 0), 
     * set pesan flash error dan alihkan kembali ke halaman indeks kategori barang.
     */
    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/kategori-barang/index');
    }

    /**
     * Memeriksa keberadaan data kategori barang di dalam database berdasarkan ID 
     * sekaligus mengambil nama kategori untuk kebutuhan pencatatan log aktivitas.
     */
    $sql = "SELECT nama_kategori FROM kategori_barang WHERE id = $id LIMIT 1";
    $result = query($sql);
    $row = fetch_one($result);

    /**
     * Jika data kategori barang tidak ditemukan di database, 
     * set pesan flash error dan alihkan kembali ke halaman indeks kategori barang.
     */
    if (!$row) {
        set_flash('error', 'Data tidak ditemukan.', 'danger');
        redirect('/modules/kategori-barang/index');
    }

    $nama = $row['nama_kategori'];

    /**
     * Membentuk dan menjalankan query SQL untuk menghapus data kategori barang berdasarkan ID.
     */
    $sql = "DELETE FROM kategori_barang WHERE id = $id";
    query($sql);

    /**
     * Mencatat log aktivitas penghapusan data kategori barang ke dalam sistem.
     */
    log_aktivitas('Hapus', 'kategori_barang', $id, 'Hapus kategori barang: ' . $nama);

    /**
     * Menyetel pesan flash sukses dan mengalihkan pengguna kembali ke halaman indeks kategori barang.
     */
    set_flash('success', 'Kategori barang berhasil dihapus.', 'success');
    redirect('/modules/kategori-barang/index');

} catch (Exception $e) {
    /**
     * Penanganan error: Jika terjadi kesalahan (misalnya kendala relasi foreign key 
     * karena kategori barang masih direferensikan oleh tabel barang), set pesan flash error 
     * dan alihkan kembali ke halaman indeks kategori barang.
     */
    set_flash('error', 'Terjadi kesalahan. Data gagal dihapus. Mungkin data masih digunakan.', 'danger');
    redirect('/modules/kategori-barang/index');
}
