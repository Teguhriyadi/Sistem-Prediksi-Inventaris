<?php

require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/permintaan-barang.php';

if (!is_post()) {
    redirect('/modules/permintaan-barang/index');
}

try {
    if (!auth()) {
        set_flash('error', 'Anda harus login terlebih dahulu.', 'danger');
        redirect('/auth/login');
    }

    if (role() !== 'Teknisi' && role() !== 'SPL') {
        set_flash('error', 'Hanya pengguna dengan peran Teknisi atau SPL yang dapat mengajukan permintaan.', 'danger');
        redirect('/modules/dashboard');
    }

    $validation = validate_permintaan_barang($_POST);

    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', implode('. ', $validation['errors']) ?: 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/permintaan-barang/tambah');
    }

    $data = $validation['data'];

    $tanggal_permintaan = isset($_POST['tanggal_permintaan']) ? escape(trim($_POST['tanggal_permintaan'])) : date('Y-m-d');
    if (!$tanggal_permintaan) $tanggal_permintaan = date('Y-m-d');

    $id_barang = (int)$data['id_barang'];
    $jumlah_permintaan = (int)$data['jumlah_permintaan'];
    $tujuan = escape($data['tujuan']);
    $keterangan = escape($data['keterangan']);
    $id_user_pemohon = (int)auth()['id'];

    if ($jumlah_permintaan <= 0) {
        set_flash('error', 'Jumlah permintaan harus lebih dari 0.', 'danger');
        redirect('/modules/permintaan-barang/tambah');
    }

    $cekBarang = fetch_one(query("SELECT id, nama_barang FROM barang WHERE id = $id_barang LIMIT 1"));
    if (!$cekBarang) {
        set_flash('error', 'Barang yang dipilih tidak valid / tidak ditemukan.', 'danger');
        redirect('/modules/permintaan-barang/tambah');
    }

    $kode_permintaan = generate_kode('PRF', 'permintaan_barang', 'kode_permintaan');

    mysqli_begin_transaction($conn);

    try {
        $sql = "INSERT INTO permintaan_barang (kode_permintaan, tanggal_permintaan, id_user_pemohon, id_barang, jumlah_permintaan, tujuan, keterangan, status) VALUES (";
        $sql .= "'$kode_permintaan', '$tanggal_permintaan', $id_user_pemohon, $id_barang, $jumlah_permintaan, '$tujuan', '$keterangan', 'Pending')";
        query($sql);
        $id_data = insert_id();

        mysqli_commit($conn);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        throw $e;
    }

    log_aktivitas('Tambah', 'permintaan_barang', $id_data, 'Pengajuan permintaan: ' . $kode_permintaan . ' (+' . $jumlah_permintaan . ' unit barang ID ' . $id_barang . ')');

    set_flash('success', 'Permintaan barang berhasil diajukan. Silakan tunggu validasi dari SPL.', 'success');
    redirect('/modules/permintaan-barang/detail?id=' . $id_data);

} catch (Exception $e) {
    if (!isset($_SESSION['_flash']) || empty($_SESSION['_flash'])) {
        set_flash('error', 'Terjadi kesalahan. Permintaan gagal diajukan.', 'danger');
    }
    redirect('/modules/permintaan-barang/tambah');
}
