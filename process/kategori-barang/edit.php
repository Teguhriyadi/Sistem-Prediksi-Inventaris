<?php

/**
 * Memuat file fungsi-fungsi helper global aplikasi dan file aturan validasi untuk kategori barang.
 */
require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/kategori-barang.php';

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
     * Melakukan validasi data input dari form edit kategori barang ($_POST) menggunakan fungsi validate_kategori_barang(),
     * dengan menyertakan $id agar pengecekan keunikan (unique) mengabaikan data milik sendiri.
     */
    $validation = validate_kategori_barang($_POST, $id);

    /**
     * Jika proses validasi gagal:
     * Simpan data input lama ke session (_old), simpan daftar pesan error validasi, 
     * set pesan flash peringatan, lalu arahkan kembali pengguna ke halaman form edit kategori barang terkait.
     */
    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/kategori-barang/edit?id=' . $id);
    }

    /**
     * Mengambil data yang telah divalidasi dan dibersihkan.
     */
    $data = $validation['data'];

    /**
     * Melakukan sanitasi input kode, nama, dan deskripsi kategori barang agar aman sebelum masuk ke query database.
     */
    $kode = escape($data['kode_kategori']);
    $nama = escape($data['nama_kategori']);
    $deskripsi = escape($data['deskripsi']);

    /**
     * Membentuk dan menjalankan query SQL untuk memperbarui (UPDATE) data kategori barang berdasarkan ID.
     */
    $sql = "UPDATE kategori_barang SET kode_kategori = '$kode', nama_kategori = '$nama', deskripsi = '$deskripsi' WHERE id = $id";
    query($sql);

    /**
     * Mencatat log aktivitas perubahan data kategori barang ke dalam sistem.
     */
    log_aktivitas('Edit', 'kategori_barang', $id, 'Edit kategori barang: ' . $nama);

    /**
     * Menyetel pesan flash sukses dan mengalihkan pengguna kembali ke halaman indeks kategori barang.
     */
    set_flash('success', 'Kategori barang berhasil diperbarui.', 'success');
    redirect('/modules/kategori-barang/index');

} catch (Exception $e) {
    /**
     * Penanganan error: Jika terjadi kesalahan sistem atau database saat proses pembaruan data,
     * set pesan flash error dan arahkan kembali pengguna ke halaman form edit (atau indeks jika ID belum terdefinisi).
     */
    set_flash('error', 'Terjadi kesalahan. Data gagal diperbarui.', 'danger');
    redirect('/modules/kategori-barang/edit?id=' . ($id ?? 0));
}
