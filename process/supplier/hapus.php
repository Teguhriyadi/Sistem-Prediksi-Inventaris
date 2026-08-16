<?php

require_once __DIR__ . '/../../config/helper.php';

if (!is_post()) {
    redirect('/modules/supplier/index');
}

try {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/supplier/index');
    }

    $sql = "SELECT nama_supplier FROM supplier WHERE id = $id LIMIT 1";
    $result = query($sql);
    $row = fetch_one($result);

    if (!$row) {
        set_flash('error', 'Data tidak ditemukan.', 'danger');
        redirect('/modules/supplier/index');
    }

    $nama = $row['nama_supplier'];

    $sql = "DELETE FROM supplier WHERE id = $id";
    query($sql);

    log_aktivitas('Hapus', 'supplier', $id, 'Hapus supplier: ' . $nama);

    set_flash('success', 'Supplier berhasil dihapus.', 'success');
    redirect('/modules/supplier/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Data gagal dihapus. Mungkin data masih digunakan.', 'danger');
    redirect('/modules/supplier/index');
}
