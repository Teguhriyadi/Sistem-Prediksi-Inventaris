<?php

require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/akun.php';

if (!is_post()) {
    redirect('/modules/kelola-akun/index');
}

try {
    $validation = validate_akun($_POST, null, false);

    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/kelola-akun/tambah');
    }

    $data = $validation['data'];

    $nama_lengkap = escape($data['nama_lengkap']);
    $username = escape($data['username']);
    $password = password_hash($data['password'], PASSWORD_BCRYPT);
    $email = escape($data['email']);
    $no_telepon = escape($data['no_telepon']);
    $role = escape($data['role']);

    $sql = "INSERT INTO users (nama_lengkap, username, password, email, no_telepon, role) VALUES (";
    $sql .= "'$nama_lengkap', '$username', '$password', '$email', '$no_telepon', '$role')";
    query($sql);

    $id_data = insert_id();
    log_aktivitas('Tambah', 'users', $id_data, 'Tambah akun user: ' . $nama_lengkap . ' (' . $role . ')');

    set_flash('success', 'Akun user berhasil ditambahkan.', 'success');
    redirect('/modules/kelola-akun/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Data gagal disimpan.', 'danger');
    redirect('/modules/kelola-akun/tambah');
}
