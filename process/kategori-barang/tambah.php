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
     * Melakukan validasi data input dari form tambah kategori barang ($_POST) menggunakan fungsi validate_kategori_barang().
     */
    $validation = validate_kategori_barang($_POST);

    /**
     * Jika proses validasi gagal:
     * Simpan data input lama ke session (_old), simpan daftar pesan error validasi, 
     * set pesan flash peringatan, lalu arahkan kembali pengguna ke halaman form tambah kategori barang.
     */
    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/kategori-barang/tambah');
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
     * Membentuk dan menjalankan query SQL untuk memasukkan (INSERT) data kategori barang baru ke dalam database.
     */
    $sql = "INSERT INTO kategori_barang (kode_kategori, nama_kategori, deskripsi) VALUES ('$kode', '$nama', '$deskripsi')";
    query($sql);

    /**
     * Mengambil ID dari data kategori barang yang baru saja berhasil dimasukkan, 
     * lalu mencatat log aktivitas penambahan kategori barang tersebut.
     */
    $id_data = insert_id();
    log_aktivitas('Tambah', 'kategori_barang', $id_data, 'Tambah kategori barang: ' . $nama);

    /**
     * Menyetel pesan flash sukses dan mengalihkan pengguna kembali ke halaman indeks kategori barang.
     */
    set_flash('success', 'Kategori barang berhasil ditambahkan.', 'success');
    redirect('/modules/kategori-barang/index');

} catch (Exception $e) {
    /**
     * Penanganan error: Jika terjadi kesalahan sistem atau database saat proses penyimpanan,
     * set pesan flash error dan arahkan kembali pengguna ke halaman form tambah kategori barang.
     */
    set_flash('error', 'Terjadi kesalahan. Data gagal disimpan.', 'danger');
    redirect('/modules/kategori-barang/tambah');
}
