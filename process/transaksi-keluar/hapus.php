<?php

require_once __DIR__ . '/../../config/helper.php';

if (!is_post()) {
    redirect('/modules/transaksi-keluar/index');
}

try {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/transaksi-keluar/index');
    }

    mysqli_begin_transaction($conn);

    try {
        $sql = "SELECT id_barang, jumlah_keluar, tanggal_keluar, kode_transaksi FROM transaksi_keluar WHERE id = $id LIMIT 1";
        $row = fetch_one(query($sql));

        if (!$row) {
            mysqli_rollback($conn);
            set_flash('error', 'Data tidak ditemukan.', 'danger');
            redirect('/modules/transaksi-keluar/index');
        }

        $id_barang = (int)$row['id_barang'];
        $jumlah_keluar = (int)$row['jumlah_keluar'];
        $periode = date('Y-m-01', strtotime($row['tanggal_keluar']));
        $kode = $row['kode_transaksi'];

        query("DELETE FROM transaksi_keluar WHERE id = $id LIMIT 1");

        query("UPDATE barang SET stok = stok + $jumlah_keluar WHERE id = $id_barang LIMIT 1");

        query("UPDATE riwayat_stok
                SET jumlah_keluar = GREATEST(0, jumlah_keluar - $jumlah_keluar),
                    stok_akhir    = stok_akhir + $jumlah_keluar
              WHERE id_barang = $id_barang AND periode = '$periode' LIMIT 1");

        mysqli_commit($conn);
    } catch (Exception $e) {
        @mysqli_rollback($conn);
        throw $e;
    }

    log_aktivitas('Hapus', 'transaksi_keluar', $id, 'Hapus transaksi keluar: ' . $kode . ' (+' . $jumlah_keluar . ')');

    set_flash('success', 'Transaksi keluar berhasil dihapus. Stok barang otomatis dikembalikan.', 'success');
    redirect('/modules/transaksi-keluar/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Data gagal dihapus. Mungkin data masih digunakan.', 'danger');
    redirect('/modules/transaksi-keluar/index');
}
