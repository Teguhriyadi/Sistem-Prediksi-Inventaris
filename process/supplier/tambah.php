<?php

require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/supplier.php';

if (!is_post()) {
    redirect('/modules/supplier/index');
}

try {
    $validation = validate_supplier($_POST);

    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/supplier/tambah');
    }

    $data = $validation['data'];

    $kode = escape($data['kode_supplier']);
    $nama = escape($data['nama_supplier']);
    $alamat = escape($data['alamat']);
    $no_telepon = escape($data['no_telepon']);
    $email = escape($data['email']);
    $nama_kontak = escape($data['nama_kontak']);

    $sql = "INSERT INTO supplier (kode_supplier, nama_supplier, alamat, no_telepon, email, nama_kontak) VALUES ('$kode', '$nama', '$alamat', '$no_telepon', '$email', '$nama_kontak')";
    query($sql);

    $id_data = insert_id();
    log_aktivitas('Tambah', 'supplier', $id_data, 'Tambah supplier: ' . $nama);

    set_flash('success', 'Supplier berhasil ditambahkan.', 'success');
    redirect('/modules/supplier/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Data gagal disimpan.', 'danger');
    redirect('/modules/supplier/tambah');
}
