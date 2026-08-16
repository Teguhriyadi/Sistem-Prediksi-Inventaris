<?php

require_once __DIR__ . '/../../config/helper.php';

if (!is_post()) {
    redirect('/modules/kelola-akun/index');
}

try {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/kelola-akun/index');
    }

    if (auth() && auth()['id'] == $id) {
        set_flash('error', 'Tidak dapat menghapus akun yang sedang login.', 'danger');
        redirect('/modules/kelola-akun/index');
    }

    $sql = "SELECT nama_lengkap, username FROM users WHERE id = $id LIMIT 1";
    $result = query($sql);
    $row = fetch_one($result);

    if (!$row) {
        set_flash('error', 'Data tidak ditemukan.', 'danger');
        redirect('/modules/kelola-akun/index');
    }

    $nama = $row['nama_lengkap'];

    $sql = "DELETE FROM users WHERE id = $id";
    query($sql);

    log_aktivitas('Hapus', 'users', $id, 'Hapus akun user: ' . $nama);

    set_flash('success', 'Akun user berhasil dihapus.', 'success');
    redirect('/modules/kelola-akun/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Data gagal dihapus.', 'danger');
    redirect('/modules/kelola-akun/index');
}
