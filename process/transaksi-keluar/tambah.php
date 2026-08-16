<?php

require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/transaksi-keluar.php';

if (!is_post()) {
    redirect('/modules/transaksi-keluar/index');
}

try {
    $validation = validate_transaksi_keluar($_POST);

    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', implode('. ', $validation['errors']) ?: 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/transaksi-keluar/tambah');
    }

    $data = $validation['data'];

    $tanggal_keluar = escape($data['tanggal_keluar']);
    $id_barang = (int)$data['id_barang'];
    $jumlah_keluar = (int)$data['jumlah_keluar'];
    $tujuan = escape($data['tujuan']);
    $penerima = escape($data['penerima']);
    $no_permintaan = escape($data['no_permintaan']);
    $catatan = escape($data['catatan']);
    $id_user = auth() ? (int)auth()['id'] : 0;
    $periode = date('Y-m-01', strtotime($data['tanggal_keluar']));

    if ($jumlah_keluar <= 0) {
        set_flash('error', 'Jumlah keluar harus lebih dari 0.', 'danger');
        redirect('/modules/transaksi-keluar/tambah');
    }

    $rowBrg = fetch_one(query("SELECT nama_barang, stok FROM barang WHERE id = $id_barang LIMIT 1"));
    $stokSkr = (int)($rowBrg['stok'] ?? 0);
    $namaBrg = $rowBrg['nama_barang'] ?? '';

    if ($stokSkr < $jumlah_keluar) {
        $_SESSION['_old'] = $_POST;
        set_flash('error', 'Stok barang tidak mencukupi. Tersedia: ' . $stokSkr . ' unit ' . htmlspecialchars($namaBrg) . ', diminta: ' . $jumlah_keluar . ' unit.', 'danger');
        redirect('/modules/transaksi-keluar/tambah');
    }

    $kode_transaksi = generate_kode('BK', 'transaksi_keluar', 'kode_transaksi');

    mysqli_begin_transaction($conn);

    try {
        $sql = "INSERT INTO transaksi_keluar (kode_transaksi, tanggal_keluar, id_barang, jumlah_keluar, tujuan, penerima, no_permintaan, catatan, id_user) VALUES (";
        $sql .= "'$kode_transaksi', '$tanggal_keluar', $id_barang, $jumlah_keluar, '$tujuan', '$penerima', '$no_permintaan', '$catatan', $id_user)";
        query($sql);
        $id_data = insert_id();

        query("UPDATE barang SET stok = stok - $jumlah_keluar WHERE id = $id_barang LIMIT 1");

        $baris = fetch_one(query("SELECT stok FROM barang WHERE id = $id_barang LIMIT 1"));
        $stokAkhir = (int)($baris['stok'] ?? 0);
        $stokAwal  = $stokAkhir + $jumlah_keluar;

        query("INSERT INTO riwayat_stok (id_barang, periode, jumlah_keluar, stok_awal, stok_akhir)
               VALUES ($id_barang, '$periode', $jumlah_keluar, $stokAwal, $stokAkhir)
               ON DUPLICATE KEY UPDATE
                 jumlah_keluar = jumlah_keluar + VALUES(jumlah_keluar),
                 stok_akhir    = VALUES(stok_akhir)");

        mysqli_commit($conn);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        throw $e;
    }

    log_aktivitas('Tambah', 'transaksi_keluar', $id_data, 'Tambah transaksi keluar: ' . $kode_transaksi . ' (-' . $jumlah_keluar . ')');

    set_flash('success', 'Transaksi keluar berhasil ditambahkan. Stok barang otomatis diperbarui.', 'success');
    redirect('/modules/transaksi-keluar/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Data gagal disimpan.', 'danger');
    redirect('/modules/transaksi-keluar/tambah');
}
