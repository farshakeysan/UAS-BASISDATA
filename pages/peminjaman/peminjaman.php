<?php
require_once __DIR__ . '/../../includes/library_helpers.php';
$isStaff = in_array($_SESSION['user']['level'] ?? '', ['admin', 'petugas'], true);
$userId = (int)$_SESSION['user']['id_user'];
$sql = "SELECT p.*, u.nama, u.username, b.judul, e.barcode, d.total_denda, d.status AS status_denda
        FROM peminjaman p JOIN user u ON u.id_user=p.id_user JOIN buku b ON b.id_buku=p.id_buku
        LEFT JOIN eksemplar_buku e ON e.id_eksemplar=p.id_eksemplar
        LEFT JOIN denda d ON d.id_peminjaman=p.id_peminjaman";
if (!$isStaff) $sql .= ' WHERE p.id_user = ?';
$sql .= " ORDER BY (p.status_peminjaman = 'dipinjam') DESC, p.tanggal_peminjaman DESC";
$stmt = mysqli_prepare($koneksi, $sql);
if (!$isStaff) mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$loans = mysqli_stmt_get_result($stmt);
$rate = daily_fine_rate($koneksi);
?>
<?php include __DIR__ . '/../../includes/flash_messages.php'; ?>
<div class="container-fluid py-2">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><span class="text-uppercase text-xs font-weight-bold text-muted">RIWAYAT SIRKULASI</span><h4 class="mb-0"><?= $isStaff ? 'Data Peminjaman' : 'Peminjaman Saya' ?></h4><p class="text-sm text-muted mb-0">Pantau barcode eksemplar, batas pengembalian, dan denda.</p></div><div class="d-flex gap-2"><a class="btn btn-outline-dark" href="../pages/index.php?page=denda">Lihat denda</a><?php if ($isStaff): ?><a class="btn btn-dark" href="../pages/index.php?page=peminjaman_tambah">+ Catat Peminjaman</a><?php endif; ?></div></div>
  <div class="card"><div class="table-responsive"><table class="table align-items-center mb-0"><thead><tr><th>No.</th><?php if ($isStaff): ?><th>Anggota</th><?php endif; ?><th>Buku / Barcode</th><th>Tanggal Pinjam</th><th>Batas Kembali</th><th>Status</th><th>Denda</th><?php if ($isStaff): ?><th>Aksi</th><?php endif; ?></tr></thead><tbody>
  <?php if (!$loans || mysqli_num_rows($loans) === 0): ?><tr><td colspan="8" class="text-center py-5 text-muted">Belum ada data peminjaman.</td></tr>
  <?php else: $number = 1; while ($loan = mysqli_fetch_assoc($loans)): $dueObject = !empty($loan['tanggal_pengembalian']) ? DateTimeImmutable::createFromFormat('Y-m-d', $loan['tanggal_pengembalian']) : false; $todayObject = new DateTimeImmutable(date('Y-m-d')); $overdue = $loan['status_peminjaman'] === 'dipinjam' && $dueObject && $dueObject < $todayObject; $daysLate = $overdue ? (int)$dueObject->diff($todayObject)->days : 0; $fineValue = $loan['total_denda'] !== null ? (float)$loan['total_denda'] : ($daysLate * $rate); ?>
    <tr><td class="text-sm"><?= $number++ ?></td><?php if ($isStaff): ?><td><p class="text-sm mb-0"><?= e($loan['nama'] ?: $loan['username']) ?></p></td><?php endif; ?><td><p class="text-sm font-weight-bold mb-0"><?= e($loan['judul']) ?></p><small class="text-muted"><?= e($loan['barcode'] ?: 'Tanpa barcode lama') ?></small></td><td class="text-sm"><?= e($loan['tanggal_peminjaman']) ?></td><td class="text-sm"><?= e($loan['tanggal_pengembalian']) ?></td><td><?php if ($loan['status_peminjaman'] === 'dikembalikan'): ?><span class="badge bg-gradient-success">Dikembalikan</span><?php elseif ($overdue): ?><span class="badge bg-gradient-danger">Terlambat <?= $daysLate ?> hari</span><?php else: ?><span class="badge bg-gradient-info">Dipinjam</span><?php endif; ?></td><td class="text-sm"><?php if ($fineValue > 0): ?><span class="font-weight-bold"><?= e(idr($fineValue)) ?></span><?php if ($loan['status_denda']): ?><small class="d-block text-muted"><?= $loan['status_denda']==='lunas'?'Lunas':($loan['status_denda']==='dibebaskan'?'Dibebaskan':'Belum dibayar') ?></small><?php else: ?><small class="d-block text-muted">Estimasi</small><?php endif; ?><?php else: ?>—<?php endif; ?></td>
    <?php if ($isStaff): ?><td><?php if ($loan['status_peminjaman'] === 'dipinjam'): ?><a class="btn btn-sm btn-outline-dark mb-0" href="../pages/index.php?page=peminjaman_ubah&id=<?= (int)$loan['id_peminjaman'] ?>">Proses</a><?php else: ?><span class="text-xs text-muted">Selesai</span><?php endif; ?></td><?php endif; ?></tr>
  <?php endwhile; endif; ?></tbody></table></div></div>
</div>
