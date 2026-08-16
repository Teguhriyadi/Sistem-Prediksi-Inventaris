<?php

/**
 * Memuat file fungsi-fungsi helper global aplikasi dan file aturan validasi untuk data barang.
 */
require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/barang.php';

/**
 * Pengecekan metode request:
 * Jika halaman diakses bukan menggunakan metode HTTP POST (misalnya diakses langsung via URL browser),
 * maka pengguna akan dialihkan kembali ke halaman indeks data barang.
 */
if (!is_post()) {
    redirect('/modules/barang/index');
}

try {
    /**
     * Melakukan validasi data input dari form tambah barang ($_POST) menggunakan fungsi validate_barang().
     */
    $validation = validate_barang($_POST);

    /**
     * Jika proses validasi gagal:
     * Simpan data input lama ke session (_old), simpan daftar pesan error validasi, 
     * set pesan flash peringatan, lalu arahkan kembali pengguna ke halaman form tambah barang.
     */
    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/barang/tambah');
    }

    /**
     * Mengambil data yang telah divalidasi dan dibersihkan.
     */
    $data = $validation['data'];

    /**
     * Melakukan sanitasi dan konversi tipe data input agar aman dan sesuai dengan struktur database.
     */
    $kode = escape($data['kode_barang']);
    $nama = escape($data['nama_barang']);
    $id_kategori = (int)$data['id_kategori'];
    $satuan = escape($data['satuan']);
    $harga_beli = $data['harga_beli'] !== '' ? (float)$data['harga_beli'] : 0;
    $harga_jual = $data['harga_jual'] !== '' ? (float)$data['harga_jual'] : 0;
    $stok = $data['stok'] !== '' ? (int)$data['stok'] : 0;
    $stok_minimum = $data['stok_minimum'] !== '' ? (int)$data['stok_minimum'] : 0;
    $stok_maksimum = $data['stok_maksimum'] !== '' ? (int)$data['stok_maksimum'] : 0;
    $lokasi_rak = escape($data['lokasi_rak']);
    $deskripsi = escape($data['deskripsi']);

    /**
     * Membentuk query SQL untuk memasukkan (INSERT) data barang baru ke dalam tabel database.
     */
    $sql = "INSERT INTO barang (kode_barang, nama_barang, id_kategori, satuan, harga_beli, harga_jual, stok, stok_minimum, stok_maksimum, lokasi_rak, deskripsi) VALUES (";
    $sql .= "'$kode', '$nama', $id_kategori, '$satuan', $harga_beli, $harga_jual, $stok, $stok_minimum, $stok_maksimum, '$lokasi_rak', '$deskripsi')";
    query($sql);

    /**
     * Mengambil ID dari data barang yang baru saja berhasil dimasukkan, 
     * lalu mencatat log aktivitas penambahan data barang tersebut.
     */
    $id_data = insert_id();
    log_aktivitas('Tambah', 'barang', $id_data, 'Tambah barang: ' . $nama);

    /**
     * Menyetel pesan flash sukses dan mengalihkan pengguna kembali ke halaman daftar barang.
     */
    set_flash('success', 'Barang berhasil ditambahkan.', 'success');
    redirect('/modules/barang/index');

} catch (Exception $e) {
    /**
     * Penanganan error: Jika terjadi kegagalan sistem atau database saat proses penyimpanan,
     * set pesan flash error dan arahkan kembali pengguna ke halaman form tambah.
     */
    set_flash('error', 'Terjadi kesalahan. Data gagal disimpan.', 'danger');
    redirect('/modules/barang/tambah');
}
