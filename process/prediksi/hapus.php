<?php

require_once __DIR__ . '/../../config/helper.php';

if (!is_post()) {
    redirect('/modules/prediksi/index');
}

try {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/prediksi/index');
    }

    $sql = "DELETE FROM prediksi WHERE id = $id";
    query($sql);

    log_aktivitas('Hapus', 'prediksi', $id, 'Hapus data prediksi');

    set_flash('success', 'Data prediksi berhasil dihapus.', 'success');
    redirect('/modules/prediksi/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Data gagal dihapus.', 'danger');
    redirect('/modules/prediksi/index');
}
