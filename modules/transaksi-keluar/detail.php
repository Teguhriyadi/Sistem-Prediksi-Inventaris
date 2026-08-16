<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$sql = "SELECT tk.*, b.kode_barang, b.nama_barang, b.satuan, u.nama_lengkap AS nama_user
        FROM transaksi_keluar tk
        LEFT JOIN barang b ON b.id = tk.id_barang
        LEFT JOIN users u ON u.id = tk.id_user
        WHERE tk.id = {$id}";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);

if (!$row) {
    echo '<div class="alert alert-danger">Data transaksi tidak ditemukan.</div>';
    echo '<a href="' . BASE_URL . '/modules/transaksi-keluar/index" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>';
    return;
}

function format_indo($tanggal) {
    if (!$tanggal) return '-';
    $t = explode('-', $tanggal);
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $t[2] . ' ' . $bulan[(int)$t[1]] . ' ' . $t[0];
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="m-0 font-weight-bold text-primary">Detail Transaksi Barang Keluar</h6>
    <a href="<?= BASE_URL ?>/modules/transaksi-keluar/index" class="btn btn-secondary btn-sm">
        <i class="fas fa-arrow-left mr-1"></i>Kembali
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-header bg-gradient-danger text-white py-3">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="m-0 font-weight-bold"><i class="fas fa-dolly mr-2"></i><?= htmlspecialchars($row['kode_transaksi']) ?></h5>
            <span class="badge badge-light badge-pill"><?= format_indo($row['tanggal_keluar']) ?></span>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="form-group row mb-2">
                    <label class="col-sm-4 col-form-label text-sm font-weight-bold">Kode Transaksi</label>
                    <div class="col-sm-8">
                        <p class="form-control-static text-sm"><?= htmlspecialchars($row['kode_transaksi']) ?></p>
                    </div>
                </div>
                <div class="form-group row mb-2">
                    <label class="col-sm-4 col-form-label text-sm font-weight-bold">Tanggal Keluar</label>
                    <div class="col-sm-8">
                        <p class="form-control-static text-sm"><?= format_indo($row['tanggal_keluar']) ?></p>
                    </div>
                </div>
                <div class="form-group row mb-2">
                    <label class="col-sm-4 col-form-label text-sm font-weight-bold">Tujuan</label>
                    <div class="col-sm-8">
                        <p class="form-control-static text-sm"><?= htmlspecialchars($row['tujuan'] ?: '-') ?></p>
                    </div>
                </div>
                <div class="form-group row mb-2">
                    <label class="col-sm-4 col-form-label text-sm font-weight-bold">Penerima</label>
                    <div class="col-sm-8">
                        <p class="form-control-static text-sm"><?= htmlspecialchars($row['penerima'] ?: '-') ?></p>
                    </div>
                </div>
                <div class="form-group row mb-2">
                    <label class="col-sm-4 col-form-label text-sm font-weight-bold">No. Permintaan</label>
                    <div class="col-sm-8">
                        <p class="form-control-static text-sm"><?= htmlspecialchars($row['no_permintaan'] ?: '-') ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group row mb-2">
                    <label class="col-sm-4 col-form-label text-sm font-weight-bold">Kode Barang</label>
                    <div class="col-sm-8">
                        <p class="form-control-static text-sm"><?= htmlspecialchars($row['kode_barang']) ?></p>
                    </div>
                </div>
                <div class="form-group row mb-2">
                    <label class="col-sm-4 col-form-label text-sm font-weight-bold">Nama Barang</label>
                    <div class="col-sm-8">
                        <p class="form-control-static text-sm font-weight-bold"><?= htmlspecialchars($row['nama_barang']) ?></p>
                    </div>
                </div>
                <div class="form-group row mb-2">
                    <label class="col-sm-4 col-form-label text-sm font-weight-bold">Jumlah Keluar</label>
                    <div class="col-sm-8">
                        <p class="form-control-static text-sm">
                            <span class="badge badge-danger"><?= number_format($row['jumlah_keluar'], 0, ',', '.') ?> <?= htmlspecialchars($row['satuan']) ?></span>
                        </p>
                    </div>
                </div>
                <div class="form-group row mb-2">
                    <label class="col-sm-4 col-form-label text-sm font-weight-bold">Catatan</label>
                    <div class="col-sm-8">
                        <p class="form-control-static text-sm"><?= htmlspecialchars($row['catatan'] ?: '-') ?></p>
                    </div>
                </div>
                <div class="form-group row mb-2">
                    <label class="col-sm-4 col-form-label text-sm font-weight-bold">Input oleh</label>
                    <div class="col-sm-8">
                        <p class="form-control-static text-sm"><?= htmlspecialchars($row['nama_user'] ?: '-') ?><br><small class="text-muted"><?= $row['created_at'] ?></small></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer text-right">
        <a href="<?= BASE_URL ?>/modules/transaksi-keluar/index" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i>Kembali
        </a>
        <a href="#" data-delete="<?= BASE_URL ?>/process/transaksi-keluar/hapus?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm">
            <i class="fas fa-trash mr-1"></i>Hapus Transaksi
        </a>
    </div>
</div>
