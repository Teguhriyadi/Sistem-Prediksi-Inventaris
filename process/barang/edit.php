<?php

require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/barang.php';

if (!is_post()) {
    redirect('/modules/barang/index');
}

try {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/barang/index');
    }

    $validation = validate_barang($_POST, $id);

    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/barang/edit?id=' . $id);
    }

    $data = $validation['data'];

    $kode = escape($data['kode_barang']);
    $nama = escape($data['nama_barang']);
    $id_tipe = (int)$data['id_tipe'];
    $stok = $data['stok'] !== '' ? (int)$data['stok'] : 0;
    $stok_minimum = $data['stok_minimum'] !== '' ? (int)$data['stok_minimum'] : 0;
    $stok_maksimum = $data['stok_maksimum'] !== '' ? (int)$data['stok_maksimum'] : 0;
    $deskripsi = escape($data['deskripsi']);

    /**
     * Logika Penanganan Foto (Upload, Kompresi, dan Ganti Foto Lama)
     */
    $target_dir = __DIR__ . '/../../uploads/barang/';
    
    // Ambil foto lama dari database berdasarkan kolom foto_barang
    $row_lama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT foto_barang FROM barang WHERE id = $id"));
    $foto_lama = $row_lama['foto_barang'] ?? '';
    $nama_foto_db = $foto_lama; // Default tetap pakai foto lama jika tidak ada upload baru

    // Cek apakah user mengupload foto baru (menggunakan 'foto' sesuai name di input file HTML)
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        $foto = $_FILES['foto'];
        $allowed_extensions = ['jpg', 'jpeg', 'png'];
        $file_extension = strtolower(pathinfo($foto['name'], PATHINFO_EXTENSION));

        // Validasi ekstensi
        if (!in_array($file_extension, $allowed_extensions)) {
            $_SESSION['_old'] = $_POST;
            set_flash('error', 'Format foto harus berupa JPG, JPEG, atau PNG.', 'danger');
            redirect('/modules/barang/edit?id=' . $id);
        }

        // Pastikan direktori ada
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }

        // Buat nama file unik
        $nama_file_unik = 'barang_' . time() . '_' . uniqid() . '.' . ($file_extension === 'png' ? 'png' : 'jpg');
        $target_file = $target_dir . $nama_file_unik;

        // Kompresi Gambar Menggunakan GD Library PHP
        $tmp_name = $foto['tmp_name'];
        $quality = 75;

        if ($file_extension === 'png') {
            $image = imagecreatefrompng($tmp_name);
            imagepng($image, $target_file, 6);
            imagedestroy($image);
        } else {
            $image = imagecreatefromjpeg($tmp_name);
            imagejpeg($image, $target_file, $quality);
            imagedestroy($image);
        }

        $nama_foto_db = escape($nama_file_unik);

        // Hapus file foto lama di folder jika ada file fisiknya
        if (!empty($foto_lama)) {
            $path_foto_lama = $target_dir . $foto_lama;
            if (file_exists($path_foto_lama) && is_file($path_foto_lama)) {
                unlink($path_foto_lama);
            }
        }
    }

    /**
     * Membentuk query SQL untuk memperbarui (UPDATE) data barang termasuk kolom foto_barang.
     */
    $sql = "UPDATE barang SET 
            kode_barang = '$kode', 
            nama_barang = '$nama', 
            id_tipe = $id_tipe, 
            stok = $stok, 
            stok_minimum = $stok_minimum, 
            stok_maksimum = $stok_maksimum, 
            deskripsi = '$deskripsi',
            foto_barang = '$nama_foto_db'
            WHERE id = $id";
    query($sql);

    log_aktivitas('Edit', 'barang', $id, 'Edit barang: ' . $nama);

    set_flash('success', 'Barang berhasil diperbarui.', 'success');
    redirect('/modules/barang/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Data gagal diperbarui: ' . $e->getMessage(), 'danger');
    redirect('/modules/barang/edit?id=' . ($id ?? 0));
}