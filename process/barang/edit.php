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
    $id_kategori = (int)$data['id_kategori'];
    $satuan = escape($data['satuan']);
    $harga_beli = $data['harga_beli'] !== '' ? (float)$data['harga_beli'] : 0;
    $harga_jual = $data['harga_jual'] !== '' ? (float)$data['harga_jual'] : 0;
    $stok = $data['stok'] !== '' ? (int)$data['stok'] : 0;
    $stok_minimum = $data['stok_minimum'] !== '' ? (int)$data['stok_minimum'] : 0;
    $stok_maksimum = $data['stok_maksimum'] !== '' ? (int)$data['stok_maksimum'] : 0;
    $lokasi_rak = escape($data['lokasi_rak']);
    $deskripsi = escape($data['deskripsi']);

    $sql = "UPDATE barang SET kode_barang = '$kode', nama_barang = '$nama', id_kategori = $id_kategori, satuan = '$satuan', harga_beli = $harga_beli, harga_jual = $harga_jual, stok = $stok, stok_minimum = $stok_minimum, stok_maksimum = $stok_maksimum, lokasi_rak = '$lokasi_rak', deskripsi = '$deskripsi' WHERE id = $id";
    query($sql);

    log_aktivitas('Edit', 'barang', $id, 'Edit barang: ' . $nama);

    set_flash('success', 'Barang berhasil diperbarui.', 'success');
    redirect('/modules/barang/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Data gagal diperbarui.', 'danger');
    redirect('/modules/barang/edit?id=' . ($id ?? 0));
}
