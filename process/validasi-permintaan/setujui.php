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
        $sqlLock = "SELECT pb.*, b.nama_barang, b.stok
                    FROM permintaan_barang pb
                    LEFT JOIN barang b ON b.id = pb.id_barang
                    WHERE pb.id = $id_permintaan FOR UPDATE";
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

        $id_barang = (int)$p['id_barang'];
        $jumlah_keluar = (int)$p['jumlah_permintaan'];
        $stokSkr = (int)($p['stok'] ?? 0);

        if ($stokSkr < $jumlah_keluar) {
            mysqli_rollback($conn);
            $_back = '/modules/validasi-permintaan/detail?id=' . $id_permintaan;
            set_flash('error', 'Stok tidak mencukupi. Tersedia: ' . $stokSkr . ' , diminta: ' . $jumlah_keluar . '. Silakan tolak permintaan atau tambah stok via barang masuk terlebih dahulu.', 'danger');
            redirect($_back);
        }

        $tanggal_keluar = date('Y-m-d', strtotime($p['tanggal_permintaan']));
        $tujuan = escape($p['tujuan'] ?? '');
        $penerima = escape($p['nama_pemohon'] ?? '');
        $no_permintaan = escape($p['kode_permintaan']);
        $catatan_trx = $catatan_validasi ? escape('Permintaan: ' . $p['kode_permintaan'] . '. ' . $catatan_validasi) : escape('Permintaan: ' . $p['kode_permintaan']);

        $kode_transaksi = generate_kode('BK', 'transaksi_keluar', 'kode_transaksi');

        $sqlIns = "INSERT INTO transaksi_keluar (kode_transaksi, tanggal_keluar, id_barang, jumlah_keluar, tujuan, penerima, no_permintaan, catatan, id_user) VALUES (";
        $sqlIns .= "'$kode_transaksi', '$tanggal_keluar', $id_barang, $jumlah_keluar, '$tujuan', '$penerima', '$no_permintaan', '$catatan_trx', $id_user_validasi)";
        query($sqlIns);
        $id_transaksi_keluar = insert_id();

        query("UPDATE barang SET stok = stok - $jumlah_keluar WHERE id = $id_barang LIMIT 1");

        $baris = fetch_one(query("SELECT stok FROM barang WHERE id = $id_barang LIMIT 1"));
        $stokAkhir = (int)($baris['stok'] ?? 0);
        $stokAwal  = $stokAkhir + $jumlah_keluar;
        $periode   = date('Y-m-01', strtotime($tanggal_keluar));

        query("INSERT INTO riwayat_stok (id_barang, periode, jumlah_keluar, stok_awal, stok_akhir)
               VALUES ($id_barang, '$periode', $jumlah_keluar, $stokAwal, $stokAkhir)
               ON DUPLICATE KEY UPDATE
                 jumlah_keluar = jumlah_keluar + VALUES(jumlah_keluar),
                 stok_akhir    = VALUES(stok_akhir)");

        $cv = escape($catatan_validasi);
        query("UPDATE permintaan_barang
               SET status = 'Disetujui',
                   id_user_validasi = $id_user_validasi,
                   tanggal_validasi = '$tanggal_validasi',
                   catatan_validasi = '$cv',
                   id_transaksi_keluar = $id_transaksi_keluar
               WHERE id = $id_permintaan LIMIT 1");

        mysqli_commit($conn);

        log_aktivitas('Validasi-Setujui', 'permintaan_barang', $id_permintaan, 'SPL menyetujui permintaan ' . $p['kode_permintaan'] . ' → transaksi keluar ' . $kode_transaksi);
        log_aktivitas('Tambah', 'transaksi_keluar', $id_transaksi_keluar, 'Tambah transaksi keluar dari permintaan: ' . $p['kode_permintaan'] . ' (-' . $jumlah_keluar . ')');

        set_flash('success', 'Permintaan disetujui. Stok barang otomatis diperbarui dan transaksi keluar terbentuk.', 'success');
        redirect('/modules/validasi-permintaan/detail?id=' . $id_permintaan);

    } catch (Exception $e) {
        mysqli_rollback($conn);
        throw $e;
    }

} catch (Exception $e) {
    $back = isset($_GET['id']) ? '/modules/validasi-permintaan/detail?id=' . (int)$_GET['id'] : '/modules/validasi-permintaan/index';
    if (!isset($_SESSION['_flash']) || empty($_SESSION['_flash'])) {
        set_flash('error', 'Terjadi kesalahan saat menyetujui permintaan. Silakan coba kembali.', 'danger');
    }
    redirect($back);
}
