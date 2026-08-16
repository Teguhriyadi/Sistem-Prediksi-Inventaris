<?php

require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/supplier.php';

if (!is_post()) {
    redirect('/modules/supplier/index');
}

try {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/supplier/index');
    }

    $validation = validate_supplier($_POST, $id);

    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/supplier/edit?id=' . $id);
    }

    $data = $validation['data'];

    $kode = escape($data['kode_supplier']);
    $nama = escape($data['nama_supplier']);
    $alamat = escape($data['alamat']);
    $no_telepon = escape($data['no_telepon']);
    $email = escape($data['email']);
    $nama_kontak = escape($data['nama_kontak']);

    $sql = "UPDATE supplier SET kode_supplier = '$kode', nama_supplier = '$nama', alamat = '$alamat', no_telepon = '$no_telepon', email = '$email', nama_kontak = '$nama_kontak' WHERE id = $id";
    query($sql);

    log_aktivitas('Edit', 'supplier', $id, 'Edit supplier: ' . $nama);

    set_flash('success', 'Supplier berhasil diperbarui.', 'success');
    redirect('/modules/supplier/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Data gagal diperbarui.', 'danger');
    redirect('/modules/supplier/edit?id=' . ($id ?? 0));
}
