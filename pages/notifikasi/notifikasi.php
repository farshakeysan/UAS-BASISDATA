<?php
require_once __DIR__ . '/../../includes/library_helpers.php';
$userId = (int)$_SESSION['user']['id_user'];
$stmt = mysqli_prepare($koneksi, 'SELECT * FROM notifikasi WHERE id_user = ? ORDER BY dibaca ASC, dibuat_pada DESC LIMIT 100');
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$notifications = mysqli_stmt_get_result($stmt);
$unread = 0;
$countStmt = mysqli_prepare($koneksi, 'SELECT COUNT(*) AS total FROM notifikasi WHERE id_user = ? AND dibaca = 0');
mysqli_stmt_bind_param($countStmt, 'i', $userId);
mysqli_stmt_execute($countStmt);
$unread = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['total'] ?? 0);
?>
<div class="container-fluid py-2">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><span class="text-uppercase text-xs font-weight-bold text-muted">PUSAT INFORMASI</span><h4 class="mb-0">Notifikasi</h4><p class="text-sm text-muted mb-0"><?= $unread ?> pesan belum dibaca</p></div>
  <?php if ($unread > 0): ?><form method="post" action="../pages/notifikasi/baca.php"><input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="aksi" value="semua"><button class="btn btn-outline-dark mb-0" type="submit">Tandai semua dibaca</button></form><?php endif; ?></div>
  <div class="card"><div class="card-body">
  <?php if (!$notifications || mysqli_num_rows($notifications) === 0): ?><div class="text-center py-5"><span class="material-symbols-rounded" style="font-size:2.5rem">notifications_off</span><h5 class="mt-2">Belum ada notifikasi</h5><p class="text-muted mb-0">Pesan baru akan muncul di sini.</p></div>
  <?php else: while ($row = mysqli_fetch_assoc($notifications)): ?>
    <div class="d-flex flex-wrap align-items-start gap-3 py-3 border-bottom <?= (int)$row['dibaca'] === 0 ? 'bg-gray-100' : '' ?>">
      <span class="material-symbols-rounded text-<?= e($row['jenis'] === 'danger' ? 'danger' : ($row['jenis'] === 'success' ? 'success' : ($row['jenis'] === 'warning' ? 'warning' : 'info'))) ?>"><?= $row['jenis'] === 'success' ? 'check_circle' : ($row['jenis'] === 'warning' ? 'info' : 'notifications') ?></span>
      <div class="flex-grow-1"><div class="d-flex align-items-center gap-2"><h6 class="mb-1"><?= e($row['judul']) ?></h6><?php if ((int)$row['dibaca'] === 0): ?><span class="badge bg-gradient-info">Baru</span><?php endif; ?></div><p class="text-sm mb-1"><?= e($row['pesan']) ?></p><small class="text-muted"><?= e(date('d-m-Y H:i', strtotime($row['dibuat_pada']))) ?></small><?php if (!empty($row['tautan'])): ?><div><a class="text-sm" href="<?= e($row['tautan']) ?>">Buka halaman terkait →</a></div><?php endif; ?></div>
      <?php if ((int)$row['dibaca'] === 0): ?><form method="post" action="../pages/notifikasi/baca.php"><input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="id_notifikasi" value="<?= (int)$row['id_notifikasi'] ?>"><button class="btn btn-sm btn-outline-secondary mb-0" type="submit">Tandai dibaca</button></form><?php endif; ?>
    </div>
  <?php endwhile; endif; ?>
  </div></div>
</div>
