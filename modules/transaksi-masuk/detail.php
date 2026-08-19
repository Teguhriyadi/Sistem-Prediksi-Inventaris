<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$sql = "SELECT tm.*, b.kode_barang, b.nama_barang, b.foto_barang, u.nama_lengkap AS nama_user
        FROM transaksi_masuk tm
        LEFT JOIN barang b ON b.id = tm.id_barang
        LEFT JOIN users u ON u.id = tm.id_user
        WHERE tm.id = {$id}";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);

if (!$row) {
    echo '<div class="alert alert-danger shadow-sm">Data transaksi tidak ditemukan.</div>';
    echo '<a href="' . BASE_URL . '/modules/transaksi-masuk/index" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>';
    return;
}

/**
 * Format Tanggal Indonesia (Contoh: 29 September 2002)
 */
function format_indo($tanggal) {
    if (!$tanggal || $tanggal == '0000-00-00') return '-';
    $t = explode('-', $tanggal);
    if (count($t) < 3) return $tanggal;
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $bln_idx = (int)$t[1];
    return $t[2] . ' ' . ($bulan[$bln_idx] ?? '') . ' ' . $t[0];
}

/**
 * Format Tanggal & Waktu Lengkap (Contoh: 29 September 2002, 10:10:10)
 */
function format_datetime_indo($datetime) {
    if (!$datetime || $datetime == '0000-00-00 00:00:00') return '-';
    $parts = explode(' ', $datetime);
    $tanggal = format_indo($parts[0] ?? '');
    $waktu = $parts[1] ?? '';
    return $tanggal . ($waktu ? ', ' . $waktu : '');
}
?>

<!-- Header Halaman -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Detail Transaksi Masuk</h1>
        <p class="text-muted small mb-0">Informasi lengkap rincian barang masuk ke inventaris.</p>
    </div>
    <a href="<?= BASE_URL ?>/modules/transaksi-masuk/index" class="btn btn-outline-secondary btn-sm shadow-sm">
        <i class="fas fa-arrow-left mr-1"></i>Kembali
    </a>
</div>

<div class="row">
    <!-- Kolom Kiri: Foto & Ringkasan Singkat -->
    <div class="col-xl-4 col-lg-5 mb-4">
        <div class="card shadow border-0 h-100">
            <div class="card-header bg-light py-3">
                <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-image mr-2 text-primary"></i>Foto Barang</h6>
            </div>
            <div class="card-body text-center d-flex flex-column justify-content-center align-items-center">
                <?php 
                $foto = $row['foto_barang'] ?? '';
                $foto_path = __DIR__ . '/../../uploads/barang/' . $foto;
                if (!empty($foto) && file_exists($foto_path)): 
                ?>
                    <img src="<?= BASE_URL ?>/uploads/barang/<?= htmlspecialchars($foto) ?>" alt="Foto Barang" class="img-fluid rounded shadow-sm mb-3" style="max-height: 240px; object-fit: contain;">
                    <div class="text-xs text-muted font-weight-bold"><?= htmlspecialchars($row['nama_barang']) ?></div>
                <?php else: ?>
                    <div class="bg-light rounded d-flex flex-column align-items-center justify-content-center text-muted border w-100 py-5 mb-3" style="min-height: 200px;">
                        <i class="fas fa-box-open fa-3x mb-2 text-gray-400"></i>
                        <span class="small">Tidak ada foto barang</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Rincian Data Transaksi -->
    <div class="col-xl-8 col-lg-7 mb-4">
        <div class="card shadow border-0 mb-4">
            <div class="card-header bg-gradient-primary text-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="m-0 font-weight-bold">
                    <i class="fas fa-receipt mr-2"></i><?= htmlspecialchars($row['kode_transaksi']) ?>
                </h5>
                <span class="badge badge-light badge-pill px-3 py-2 text-primary font-weight-bold shadow-sm">
                    <i class="far fa-calendar-alt mr-1"></i> <?= format_indo($row['tanggal_masuk']) ?>
                </span>
            </div>
            <div class="card-body px-4 py-4">
                <div class="row mb-3">
                    <div class="col-sm-4 text-muted font-weight-bold small">Kode Transaksi</div>
                    <div class="col-sm-8 font-weight-bold text-dark"><?= htmlspecialchars($row['kode_transaksi']) ?></div>
                </div>
                <hr class="my-2">
                <div class="row mb-3">
                    <div class="col-sm-4 text-muted font-weight-bold small">Tanggal Masuk</div>
                    <div class="col-sm-8 text-dark"><?= format_indo($row['tanggal_masuk']) ?></div>
                </div>
                <hr class="my-2">
                <div class="row mb-3">
                    <div class="col-sm-4 text-muted font-weight-bold small">No. Surat Jalan</div>
                    <div class="col-sm-8">
                        <?php if(!empty($row['no_surat_jalan'])): ?>
                            <span class="badge badge-secondary font-weight-normal px-2 py-1"><?= htmlspecialchars($row['no_surat_jalan']) ?></span>
                        <?php else: ?>
                            <span class="text-muted font-italic">-</span>
                        <?php endif; ?>
                    </div>
                </div>
                <hr class="my-2">
                <div class="row mb-3">
                    <div class="col-sm-4 text-muted font-weight-bold small">Kode Barang</div>
                    <div class="col-sm-8"><span class="badge badge-light border text-dark"><?= htmlspecialchars($row['kode_barang']) ?></span></div>
                </div>
                <hr class="my-2">
                <div class="row mb-3">
                    <div class="col-sm-4 text-muted font-weight-bold small">Nama Barang</div>
                    <div class="col-sm-8 font-weight-bold text-primary"><?= htmlspecialchars($row['nama_barang']) ?></div>
                </div>
                <hr class="my-2">
                <div class="row mb-3">
                    <div class="col-sm-4 text-muted font-weight-bold small">Jumlah Masuk</div>
                    <div class="col-sm-8">
                        <span class="badge badge-success px-3 py-2 font-weight-bold" style="font-size: 0.9rem;">
                            + <?= number_format($row['jumlah_masuk'], 0, ',', '.') ?> Unit
                        </span>
                    </div>
                </div>
                <hr class="my-2">
                <div class="row mb-3">
                    <div class="col-sm-4 text-muted font-weight-bold small">Catatan</div>
                    <div class="col-sm-8 text-dark"><?= nl2br(htmlspecialchars($row['catatan'] ?: '-')) ?></div>
                </div>
                <hr class="my-2">
                <div class="row mb-1">
                    <div class="col-sm-4 text-muted font-weight-bold small">Dicatat Oleh</div>
                    <div class="col-sm-8">
                        <div class="font-weight-bold text-dark"><?= htmlspecialchars($row['nama_user'] ?: '-') ?></div>
                        <div class="text-xs text-muted"><i class="far fa-clock mr-1"></i><?= format_datetime_indo($row['created_at']) ?></div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between align-items-center">
                <a href="<?= BASE_URL ?>/modules/transaksi-masuk/index" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Kembali
                </a>
                <a href="#" data-delete="<?= BASE_URL ?>/process/transaksi-masuk/hapus?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm shadow-sm">
                    <i class="fas fa-trash mr-1"></i>Hapus Transaksi
                </a>
            </div>
        </div>
    </div>
</div>