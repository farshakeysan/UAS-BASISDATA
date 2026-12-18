<?php
require_once __DIR__ . '/../../includes/library_helpers.php';
$userId = (int)$_SESSION['user']['id_user'];
$isStaff = in_array($_SESSION['user']['level'] ?? '', ['admin', 'petugas'], true);
$sql = "SELECT r.*, b.judul, b.penulis, e.barcode, u.nama AS nama_peminjam, u.username,
        petugas.nama AS nama_petugas
        FROM reservasi_buku r
        JOIN buku b ON b.id_buku=r.id_buku
        LEFT JOIN eksemplar_buku e ON e.id_eksemplar=r.id_eksemplar
        JOIN user u ON u.id_user=r.id_user
        LEFT JOIN user petugas ON petugas.id_user=r.diproses_oleh";
if (!$isStaff) {
    $sql .= ' WHERE r.id_user = ?';
}
$sql .= ' ORDER BY FIELD(r.status, \'menunggu\', \'disetujui\', \'dipinjam\', \'ditolak\', \'dibatalkan\', \'selesai\'), r.tanggal_reservasi DESC';
$stmt = mysqli_prepare($koneksi, $sql);
if (!$isStaff) {
    mysqli_stmt_bind_param($stmt, 'i', $userId);
}
mysqli_stmt_execute($stmt);
$reservations = mysqli_stmt_get_result($stmt);
$statusLabels = [
    'menunggu' => ['Menunggu', 'warning'], 'disetujui' => ['Disetujui · Menunggu diambil', 'success'],
    'ditolak' => ['Ditolak', 'danger'], 'dibatalkan' => ['Dibatalkan', 'secondary'],
    'dipinjam' => ['Sedang dipinjam', 'info'], 'selesai' => ['Selesai', 'secondary']
];
?>
<?php include __DIR__ . '/../../includes/flash_messages.php'; ?>
<div class="container-fluid py-2">
  <div class="mb-3"><span class="text-uppercase text-xs font-weight-bold text-muted">SIRKULASI BUKU</span><h4 class="mb-0"><?= $isStaff ? 'Permintaan Peminjaman' : 'Permintaan Buku Saya' ?></h4><p class="text-sm text-muted mb-0"><?= $isStaff ? 'Tinjau permintaan anggota, setujui, tolak, atau catat saat buku diserahkan.' : 'Lihat status permintaan dan informasi dari petugas.' ?></p></div>
  <div class="card"><div class="table-responsive"><table class="table align-items-center mb-0">
    <thead><tr><th class="text-uppercase text-secondary text-xxs font-weight-bolder">Buku</th><?php if ($isStaff): ?><th class="text-uppercase text-secondary text-xxs font-weight-bolder">Anggota</th><?php endif; ?><th class="text-uppercase text-secondary text-xxs font-weight-bolder">Tanggal</th><th class="text-uppercase text-secondary text-xxs font-weight-bolder">Status</th><th class="text-uppercase text-secondary text-xxs font-weight-bolder">Catatan petugas</th><th class="text-uppercase text-secondary text-xxs font-weight-bolder">Aksi</th></tr></thead>
    <tbody>
    <?php if (!$reservations || mysqli_num_rows($reservations) === 0): ?><tr><td colspan="6" class="text-center py-5 text-muted">Belum ada permintaan peminjaman.</td></tr>
    <?php else: while ($row = mysqli_fetch_assoc($reservations)): $badge = $statusLabels[$row['status']] ?? ['Tidak diketahui', 'secondary']; ?>
      <tr>
        <td><div class="px-2 py-1"><h6 class="mb-0 text-sm"><?= e($row['judul']) ?></h6><p class="text-xs text-muted mb-0"><?= e($row['penulis']) ?></p><?php if ($row['barcode']): ?><small class="text-muted">Barcode: <?= e($row['barcode']) ?></small><?php endif; ?></div></td>
        <?php if ($isStaff): ?><td><p class="text-sm mb-0"><?= e($row['nama_peminjam'] ?: $row['username']) ?></p><small class="text-muted">@<?= e($row['username']) ?></small></td><?php endif; ?>
        <td><p class="text-sm mb-0"><?= e(date('d-m-Y H:i', strtotime($row['tanggal_reservasi']))) ?></p></td>
        <td><span class="badge bg-gradient-<?= e($badge[1]) ?>"><?= e($badge[0]) ?></span></td>
        <td><p class="text-sm mb-0"><?= e($row['catatan_petugas'] ?: '—') ?></p><?php if ($row['nama_petugas']): ?><small class="text-muted">Oleh <?= e($row['nama_petugas']) ?></small><?php endif; ?></td>
        <td>
          <div class="d-flex flex-wrap gap-1">
          <?php if ($isStaff && $row['status'] === 'menunggu'): ?>
            <form method="post" action="../pages/reservasi/aksi.php"><input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="id_reservasi" value="<?= (int)$row['id_reservasi'] ?>"><input type="hidden" name="aksi" value="setujui"><button class="btn btn-sm btn-success mb-0" type="submit">Setujui</button></form>
            <form method="post" action="../pages/reservasi/aksi.php" onsubmit="return confirm('Tolak permintaan ini?')"><input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="id_reservasi" value="<?= (int)$row['id_reservasi'] ?>"><input type="hidden" name="aksi" value="tolak"><button class="btn btn-sm btn-outline-danger mb-0" type="submit">Tolak</button></form>
          <?php elseif ($isStaff && $row['status'] === 'disetujui'): ?>
            <form method="post" action="../pages/reservasi/aksi.php" onsubmit="return confirm('Catat bahwa buku sudah diserahkan kepada anggota?')"><input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="id_reservasi" value="<?= (int)$row['id_reservasi'] ?>"><input type="hidden" name="aksi" value="proses"><button class="btn btn-sm btn-dark mb-0" type="submit">Proses jadi pinjaman</button></form>
            <form method="post" action="../pages/reservasi/aksi.php" onsubmit="return confirm('Lepas reservasi ini dan kembalikan stok ke katalog?')"><input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="id_reservasi" value="<?= (int)$row['id_reservasi'] ?>"><input type="hidden" name="aksi" value="lepas"><button class="btn btn-sm btn-outline-danger mb-0" type="submit">Lepas reservasi</button></form>
          <?php elseif (!$isStaff && in_array($row['status'], ['menunggu', 'disetujui'], true)): ?>
            <form method="post" action="../pages/reservasi/aksi.php" onsubmit="return confirm('Batalkan permintaan ini?')"><input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="id_reservasi" value="<?= (int)$row['id_reservasi'] ?>"><input type="hidden" name="aksi" value="batalkan"><button class="btn btn-sm btn-outline-danger mb-0" type="submit">Batalkan</button></form>
          <?php else: ?><span class="text-xs text-muted">—</span><?php endif; ?>
          </div>
        </td>
      </tr>
    <?php endwhile; endif; ?>
    </tbody>
  </table></div></div>
  <?php if ($isStaff): ?><p class="text-xs text-muted mt-3">Catatan: permintaan yang disetujui menahan satu stok. Tombol “Proses jadi pinjaman” digunakan saat buku benar-benar diserahkan, dengan batas pengembalian sesuai pengaturan perpustakaan.</p><?php endif; ?>
</div>
