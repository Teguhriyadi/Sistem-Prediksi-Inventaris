<?php

require_once __DIR__ . '/../../config/helper.php';

if (!is_post()) {
    redirect('/modules/kelola-akun/index');
}

try {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $password_baru = isset($_POST['password_baru']) ? trim($_POST['password_baru']) : '';

    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/kelola-akun/index');
    }

    if (strlen($password_baru) < 6) {
        set_flash('error', 'Password minimal 6 karakter.', 'danger');
        redirect('/modules/kelola-akun/edit?id=' . $id);
    }

    $sql = "SELECT nama_lengkap FROM users WHERE id = $id LIMIT 1";
    $result = query($sql);
    $row = fetch_one($result);

    if (!$row) {
        set_flash('error', 'Data tidak ditemukan.', 'danger');
        redirect('/modules/kelola-akun/index');
    }

    $nama = $row['nama_lengkap'];
    $password_hash = password_hash($password_baru, PASSWORD_BCRYPT);

    $sql = "UPDATE users SET password = '$password_hash' WHERE id = $id";
    query($sql);

    log_aktivitas('Reset Password', 'users', $id, 'Reset password akun: ' . $nama);

    set_flash('success', 'Password akun berhasil direset.', 'success');
    redirect('/modules/kelola-akun/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Password gagal direset.', 'danger');
    redirect('/modules/kelola-akun/edit?id=' . ($id ?? 0));
}
