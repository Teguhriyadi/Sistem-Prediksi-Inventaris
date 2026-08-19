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
     * Pengecekan tambahan untuk Foto Barang (Wajib diisi)
     */
    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
        $_SESSION['_old'] = $_POST;
        set_flash('error', 'Foto Barang tidak boleh kosong.', 'danger');
        redirect('/modules/barang/tambah');
    }

    $foto = $_FILES['foto'];
    $allowed_extensions = ['jpg', 'jpeg', 'png'];
    $file_extension = strtolower(pathinfo($foto['name'], PATHINFO_EXTENSION));

    // Validasi ekstensi file
    if (!in_array($file_extension, $allowed_extensions)) {
        $_SESSION['_old'] = $_POST;
        set_flash('error', 'Format foto harus berupa JPG, JPEG, atau PNG.', 'danger');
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
    $id_tipe = (int)$data['id_tipe'];
    $stok = $data['stok'] !== '' ? (int)$data['stok'] : 0;
    $stok_minimum = $data['stok_minimum'] !== '' ? (int)$data['stok_minimum'] : 0;
    $stok_maksimum = $data['stok_maksimum'] !== '' ? (int)$data['stok_maksimum'] : 0;
    $deskripsi = escape($data['deskripsi']);

    /**
     * Proses Upload, Penamaan Unik, dan Kompresi Gambar
     */
    $target_dir = __DIR__ . '/../../uploads/barang/'; // Sesuaikan folder penyimpanan Anda
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    // Buat nama file unik (gabungan timestamp, string acak, dan ekstensi aman)
    $nama_file_unik = 'barang_' . time() . '_' . uniqid() . '.' . ($file_extension === 'png' ? 'png' : 'jpg');
    $target_file = $target_dir . $nama_file_unik;

    // Fungsi Kompresi Sederhana Menggunakan GD Library PHP
    $tmp_name = $foto['tmp_name'];
    $quality = 75; // Kualitas kompresi (1 - 100)

    if ($file_extension === 'png') {
        $image = imagecreatefrompng($tmp_name);
        // PNG kompresi skala 0-9
        imagepng($image, $target_file, 6);
        imagedestroy($image);
    } else {
        $image = imagecreatefromjpeg($tmp_name);
        imagejpeg($image, $target_file, $quality);
        imagedestroy($image);
    }

    $nama_foto_db = escape($nama_file_unik);

    /**
     * Membentuk query SQL untuk memasukkan (INSERT) data barang baru ke dalam tabel database.
     */
    $sql = "INSERT INTO barang (kode_barang, nama_barang, id_tipe, stok, stok_minimum, stok_maksimum, deskripsi, foto_barang) VALUES (";
    $sql .= "'$kode', '$nama', $id_tipe, $stok, $stok_minimum, $stok_maksimum, '$deskripsi', '$nama_foto_db')";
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
