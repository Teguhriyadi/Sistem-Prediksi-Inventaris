<?php
if (!role('SPL')) {
    set_flash('error', 'Hanya SPL yang dapat mengakses halaman validasi permintaan.', 'danger');
    redirect('/modules/dashboard');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    set_flash('error', 'Data permintaan tidak valid.', 'danger');
    redirect('/modules/validasi-permintaan/index');
}

$sql = "SELECT pb.*, b.nama_barang, b.stok, b.kode_barang, b.harga_beli, b.foto_barang,
               u.nama_lengkap AS nama_pemohon, u.username AS username_pemohon,
               uv.nama_lengkap AS nama_validasi
        FROM permintaan_barang pb
        LEFT JOIN barang b ON b.id = pb.id_barang
        LEFT JOIN users u ON u.id = pb.id_user_pemohon
        LEFT JOIN users uv ON uv.id = pb.id_user_validasi
        WHERE pb.id = {$id} LIMIT 1";
$result = query($sql);
$row = fetch_one($result);

if (!$row) {
    set_flash('error', 'Permintaan tidak ditemukan.', 'danger');
    redirect('/modules/validasi-permintaan/index');
}

$stok = (int)$row['stok'];
$jml_permintaan = (int)$row['jumlah_permintaan'];
$stok_cukup = $stok >= $jml_permintaan;

function format_indo_vd($tanggal) {
    if (!$tanggal) return '-';
    $t = explode('-', explode(' ', $tanggal)[0]);
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $jam = explode(' ', $tanggal);
    $res = $t[2] . ' ' . $bulan[(int)$t[1]] . ' ' . $t[0];
    if (count($jam) > 1) $res .= ' · ' . $jam[1];
    return $res;
}

function status_badge_vd($s) {
    $map = ['Pending'=>'warning','Disetujui'=>'success','Ditolak'=>'danger'];
    $cls = $map[$s] ?? 'secondary';
    return '<span class="badge badge-'.$cls.' py-1 px-2">'.htmlspecialchars($s).'</span>';
}
?>

<?php show_flash(); ?>

<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-clipboard-check mr-2"></i>Validasi Permintaan Barang</h6>
                <a href="<?= BASE_URL ?>/modules/validasi-permintaan/index" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Kembali
                </a>
            </div>
            <div class="card-body">
                <div class="row mb-3 pb-3 border-bottom">
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td width="40%" class="text-muted">Kode Permintaan</td>
                                <td class="font-weight-bold"><?= htmlspecialchars($row['kode_permintaan']) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Tanggal Permintaan</td>
                                <td><?= format_indo_vd($row['tanggal_permintaan']) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Pemohon</td>
                                <td><?= htmlspecialchars($row['nama_pemohon']) ?> <small class="text-muted">(<?= htmlspecialchars($row['username_pemohon']) ?>)</small></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Status</td>
                                <td><?= status_badge_vd($row['status']) ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td width="40%" class="text-muted">Divalidasi Oleh</td>
                                <td><?= $row['nama_validasi'] ? htmlspecialchars($row['nama_validasi']) : '<span class="text-muted">-</span>' ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Tanggal Validasi</td>
                                <td><?= $row['tanggal_validasi'] ? format_indo_vd($row['tanggal_validasi']) : '<span class="text-muted">-</span>' ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Dibuat</td>
                                <td><?= format_indo_vd($row['created_at']) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Diperbarui</td>
                                <td><?= format_indo_vd($row['updated_at']) ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <h6 class="font-weight-bold mb-3 mt-2 text-primary"><i class="fas fa-cube mr-1"></i>Detail Barang &amp; Permintaan</h6>
                <table class="table table-sm table-borderless mb-3">
                    <tr>
                        <td width="25%" class="text-muted">Kode Barang</td>
                        <td class="font-weight-bold"><?= htmlspecialchars($row['kode_barang']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Nama Barang</td>
                        <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Jumlah Diminta</td>
                        <td class="font-weight-bold text-primary"><?= number_format($jml_permintaan, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Stok Saat Ini</td>
                        <td>
                            <?php
                                $cls = $stok <= 0 ? 'danger' : ($stok < $jml_permintaan ? 'warning' : 'success');
                                echo '<span class="text-'.$cls.' font-weight-bold">'.number_format($stok, 0, ',', '.').'</span>';
                                if (!$stok_cukup) echo ' <small class="text-danger font-weight-bold">(Stok TIDAK mencukupi!)</small>';
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Tujuan / Keperluan</td>
                        <td><?= htmlspecialchars($row['tujuan'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Keterangan Pemohon</td>
                        <td><?= htmlspecialchars($row['keterangan'] ?: '-') ?></td>
                    </tr>
                </table>

                <?php if ($row['status'] === 'Pending'): ?>

                <hr>
                <h6 class="font-weight-bold mb-3 text-primary"><i class="fas fa-gavel mr-1"></i>Form Validasi</h6>

                <?php if (!$stok_cukup): ?>
                <div class="alert alert-danger py-2 px-3 small mb-3">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    <b>Perhatian:</b> Stok saat ini (<?= number_format($stok, 0, ',', '.') ?>) <b>tidak mencukupi</b> untuk permintaan sejumlah <?= number_format($jml_permintaan, 0, ',', '.') ?>. Pertimbangkan untuk menolak permintaan ini.
                </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Catatan Validasi (opsional)</label>
                        <textarea name="catatan_validasi" rows="2" class="form-control" placeholder="Sampaikan catatan untuk pemohon (alasan ditolak / keterangan tambahan saat disetujui)"></textarea>
                    </div>
                    <div class="form-group mb-0 mt-3 d-flex flex-wrap gap-2">
                        <button type="submit" formaction="<?= BASE_URL ?>/process/validasi-permintaan/tolak?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm mr-2 mb-2">
                            <i class="fas fa-times-circle mr-1"></i>Tolak Permintaan
                        </button>
                        <button type="submit" formaction="<?= BASE_URL ?>/process/validasi-permintaan/setujui?id=<?= $row['id'] ?>"
                                class="btn btn-success btn-sm mb-2"
                                <?= $stok_cukup ? '' : 'onclick="return confirm(\'Stok barang TIDAK mencukupi. Tetap lanjutkan menyetujui permintaan ini? Stok bisa menjadi minus.\');"' ?>>
                            <i class="fas fa-check-circle mr-1"></i>Setujui &amp; Keluarkan Stok
                        </button>
                    </div>
                </form>

                <?php else: ?>

                <div class="card <?= $row['status'] === 'Disetujui' ? 'border-success' : 'border-danger' ?> mb-0">
                    <div class="card-header py-2 <?= $row['status'] === 'Disetujui' ? 'bg-success text-white' : 'bg-danger text-white' ?>">
                        <h6 class="font-weight-bold mb-0 small"><i class="fas fa-clipboard-check mr-1"></i>Hasil Validasi</h6>
                    </div>
                    <div class="card-body py-3">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td width="25%" class="text-muted">Keputusan</td>
                                <td><?= status_badge_vd($row['status']) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Catatan Validasi</td>
                                <td><?= htmlspecialchars($row['catatan_validasi'] ?: '-') ?></td>
                            </tr>
                            <?php if ($row['status'] === 'Disetujui' && $row['id_transaksi_keluar']): ?>
                            <tr>
                                <td class="text-muted">No. Transaksi Keluar</td>
                                <td>
                                    <a href="<?= BASE_URL ?>/modules/transaksi-keluar/detail?id=<?= (int)$row['id_transaksi_keluar'] ?>" class="text-primary font-weight-bold">
                                        <i class="fas fa-external-link-alt mr-1"></i>Lihat Bukti Transaksi Keluar
                                    </a>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>

                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-image mr-2"></i>Foto Barang</h6>
            </div>
            <div class="card-body text-center">
                <?php 
                $foto = $row['foto_barang'] ?? '';
                $foto_path = __DIR__ . '/../../uploads/barang/' . $foto;
                if (!empty($foto) && file_exists($foto_path)): 
                ?>
                    <img src="<?= BASE_URL ?>/uploads/barang/<?= htmlspecialchars($foto) ?>" alt="Foto Barang" class="img-fluid rounded shadow-sm mb-2" style="max-height: 220px; object-fit: contain;">
                    <div class="small font-weight-bold text-dark"><?= htmlspecialchars($row['nama_barang']) ?></div>
                <?php else: ?>
                    <div class="bg-light rounded d-flex flex-column align-items-center justify-content-center text-muted border py-4">
                        <i class="fas fa-box-open fa-3x mb-2 text-gray-400"></i>
                        <span class="small">Tidak ada foto barang</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-info-circle mr-2"></i>Panduan Validasi</h6>
            </div>
            <div class="card-body small">
                <ul class="mb-0 pl-3">
                    <li class="mb-2">Pastikan <b>stok barang mencukupi</b> sebelum menyetujui permintaan.</li>
                    <li class="mb-2"><b>Setujui</b> → permintaan dieksekusi, stok otomatis berkurang, terbentuk transaksi keluar.</li>
                    <li class="mb-2"><b>Tolak</b> → permintaan ditutup, stok tidak berubah. Berikan alasan pada catatan validasi.</li>
                    <li>Permintaan yang sudah divalidasi (Disetujui/Ditolak) tidak dapat diubah kembali.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
