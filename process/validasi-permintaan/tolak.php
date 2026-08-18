<?php

require_once __DIR__ . '/../../config/helper.php';

if (!is_post()) {
    redirect('/modules/validasi-permintaan/index');
}

try {
    if (!auth() || role() !== 'SPL') {
        set_flash('error', 'Hanya SPL yang dapat memvalidasi permintaan.', 'danger');
        redirect('/modules/dashboard');
    }

    $id_permintaan = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
    $catatan_validasi = isset($_POST['catatan_validasi']) ? escape(trim($_POST['catatan_validasi'])) : '';
    $id_user_validasi = (int)auth()['id'];
    $tanggal_validasi = date('Y-m-d H:i:s');

    if ($id_permintaan <= 0) {
        set_flash('error', 'Data permintaan tidak valid.', 'danger');
        redirect('/modules/validasi-permintaan/index');
    }

    mysqli_begin_transaction($conn);

    try {
        $sqlLock = "SELECT * FROM permintaan_barang WHERE id = $id_permintaan FOR UPDATE";
        $p = fetch_one(query($sqlLock));

        if (!$p) {
            mysqli_rollback($conn);
            set_flash('error', 'Permintaan tidak ditemukan.', 'danger');
            redirect('/modules/validasi-permintaan/index');
        }

        if ($p['status'] !== 'Pending') {
            mysqli_rollback($conn);
            set_flash('warning', 'Permintaan ini sudah divalidasi sebelumnya dengan status: ' . $p['status'] . '.', 'warning');
            redirect('/modules/validasi-permintaan/detail?id=' . $id_permintaan);
        }

        $cv = $catatan_validasi ?: escape('Ditolak oleh SPL tanpa catatan tambahan.');
        query("UPDATE permintaan_barang
               SET status = 'Ditolak',
                   id_user_validasi = $id_user_validasi,
                   tanggal_validasi = '$tanggal_validasi',
                   catatan_validasi = '$cv'
               WHERE id = $id_permintaan LIMIT 1");

        mysqli_commit($conn);

        log_aktivitas('Validasi-Tolak', 'permintaan_barang', $id_permintaan, 'SPL menolak permintaan: ' . $p['kode_permintaan']);

        set_flash('success', 'Permintaan ditolak. Pemohon akan melihat status dan catatan penolakan.', 'success');
        redirect('/modules/validasi-permintaan/detail?id=' . $id_permintaan);

    } catch (Exception $e) {
        mysqli_rollback($conn);
        throw $e;
    }

} catch (Exception $e) {
    $back = isset($_GET['id']) ? '/modules/validasi-permintaan/detail?id=' . (int)$_GET['id'] : '/modules/validasi-permintaan/index';
    if (!isset($_SESSION['_flash']) || empty($_SESSION['_flash'])) {
        set_flash('error', 'Terjadi kesalahan saat menolak permintaan.', 'danger');
    }
    redirect($back);
}
