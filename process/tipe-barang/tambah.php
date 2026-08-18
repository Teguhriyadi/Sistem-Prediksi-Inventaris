<?php

/**
 * Memuat file fungsi-fungsi helper global aplikasi dan file aturan validasi untuk tipe barang.
 */
require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/tipe-barang.php';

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
     * Melakukan validasi data input dari form tambah tipe barang ($_POST) menggunakan fungsi validate_tipe_barang().
     */
    $validation = validate_tipe_barang($_POST);

    /**
     * Jika proses validasi gagal:
     * Simpan data input lama ke session (_old), simpan daftar pesan error validasi, 
     * set pesan flash peringatan, lalu arahkan kembali pengguna ke halaman form tambah tipe barang.
     */
    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/tipe-barang/tambah');
    }

    /**
     * Mengambil data yang telah divalidasi dan dibersihkan.
     */
    $data = $validation['data'];

    /**
     * Melakukan sanitasi input kode, nama, dan deskripsi tipe barang agar aman sebelum masuk ke query database.
     */
    $kode = escape($data['kode_tipe']);
    $nama = escape($data['nama_tipe']);
    $deskripsi = escape($data['deskripsi']);

    /**
     * Membentuk dan menjalankan query SQL untuk memasukkan (INSERT) data tipe barang baru ke dalam database.
     */
    $sql = "INSERT INTO tipe_barang (kode_tipe, nama_tipe, deskripsi) VALUES ('$kode', '$nama', '$deskripsi')";
    query($sql);

    /**
     * Mengambil ID dari data tipe barang yang baru saja berhasil dimasukkan, 
     * lalu mencatat log aktivitas penambahan tipe barang tersebut.
     */
    $id_data = insert_id();
    log_aktivitas('Tambah', 'tipe_barang', $id_data, 'Tambah tipe barang: ' . $nama);

    /**
     * Menyetel pesan flash sukses dan mengalihkan pengguna kembali ke halaman indeks tipe barang.
     */
    set_flash('success', 'tipe barang berhasil ditambahkan.', 'success');
    redirect('/modules/tipe-barang/index');

} catch (Exception $e) {
    /**
     * Penanganan error: Jika terjadi kesalahan sistem atau database saat proses penyimpanan,
     * set pesan flash error dan arahkan kembali pengguna ke halaman form tambah tipe barang.
     */
    set_flash('error', 'Terjadi kesalahan. Data gagal disimpan.', 'danger');
    redirect('/modules/tipe-barang/tambah');
}
