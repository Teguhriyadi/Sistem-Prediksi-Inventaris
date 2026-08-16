<?php

require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/transaksi-masuk.php';

if (!is_post()) {
    redirect('/modules/transaksi-masuk/index');
}

try {
    $validation = validate_transaksi_masuk($_POST);

    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/transaksi-masuk/tambah');
    }

    $data = $validation['data'];

    $kode_transaksi = generate_kode('BM', 'transaksi_masuk', 'kode_transaksi');
    $tanggal_masuk = escape($data['tanggal_masuk']);
    $id_supplier = $data['id_supplier'] !== '' ? (int)$data['id_supplier'] : 'NULL';
    $id_barang = (int)$data['id_barang'];
    $jumlah_masuk = (int)$data['jumlah_masuk'];
    $harga_satuan = $data['harga_satuan'] !== '' ? (float)$data['harga_satuan'] : 0;
    $total_harga = $jumlah_masuk * $harga_satuan;
    $no_surat_jalan = escape($data['no_surat_jalan']);
    $catatan = escape($data['catatan']);
    $id_user = auth() ? (int)auth()['id'] : 0;
    $periode = date('Y-m-01', strtotime($data['tanggal_masuk']));

    if ($jumlah_masuk <= 0) {
        set_flash('error', 'Jumlah masuk harus lebih dari 0.', 'danger');
        redirect('/modules/transaksi-masuk/tambah');
    }

    mysqli_begin_transaction($conn);

    try {
        $sql = "INSERT INTO transaksi_masuk (kode_transaksi, tanggal_masuk, id_supplier, id_barang, jumlah_masuk, harga_satuan, total_harga, no_surat_jalan, catatan, id_user) VALUES (";
        $sql .= "'$kode_transaksi', '$tanggal_masuk', $id_supplier, $id_barang, $jumlah_masuk, $harga_satuan, $total_harga, '$no_surat_jalan', '$catatan', $id_user)";
        query($sql);
        $id_data = insert_id();

        query("UPDATE barang SET stok = stok + $jumlah_masuk WHERE id = $id_barang LIMIT 1");

        $baris = fetch_one(query("SELECT stok FROM barang WHERE id = $id_barang LIMIT 1"));
        $stokAkhir = (int)($baris['stok'] ?? 0);
        $stokAwal  = $stokAkhir - $jumlah_masuk;

        query("INSERT INTO riwayat_stok (id_barang, periode, jumlah_masuk, stok_awal, stok_akhir)
               VALUES ($id_barang, '$periode', $jumlah_masuk, $stokAwal, $stokAkhir)
               ON DUPLICATE KEY UPDATE
                 jumlah_masuk = jumlah_masuk + VALUES(jumlah_masuk),
                 stok_akhir   = VALUES(stok_akhir)");

        mysqli_commit($conn);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        throw $e;
    }

    log_aktivitas('Tambah', 'transaksi_masuk', $id_data, 'Tambah transaksi masuk: ' . $kode_transaksi . ' (+' . $jumlah_masuk . ')');

    set_flash('success', 'Transaksi masuk berhasil ditambahkan. Stok barang otomatis diperbarui.', 'success');
    redirect('/modules/transaksi-masuk/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan. Data gagal disimpan.', 'danger');
    redirect('/modules/transaksi-masuk/tambah');
}
