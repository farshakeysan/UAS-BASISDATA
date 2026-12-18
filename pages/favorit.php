<?php
require_once __DIR__ . '/../includes/library_helpers.php';
$userId = (int)$_SESSION['user']['id_user'];
$sql = "SELECT b.*, k.kategori,
        (SELECT COUNT(*) FROM eksemplar_buku e WHERE e.id_buku=b.id_buku AND e.status='tersedia') AS stok_tersedia,
        EXISTS(SELECT 1 FROM file_buku fb WHERE fb.id_buku=b.id_buku) AS has_ebook
        FROM favorit_buku f JOIN buku b ON b.id_buku=f.id_buku LEFT JOIN kategori k ON k.id_kategori=b.id_kategori
        WHERE f.id_user=? ORDER BY f.tanggal_ditambahkan DESC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$favorites = mysqli_stmt_get_result($stmt);
?>
<?php include __DIR__ . '/../includes/flash_messages.php'; ?>
<div class="container-fluid py-2">
  <div class="mb-3"><span class="text-uppercase text-xs font-weight-bold text-muted">KOLEKSI PRIBADI</span><h4 class="mb-0">Buku Favorit</h4><p class="text-sm text-muted mb-0">Daftar buku yang kamu simpan untuk dibaca nanti.</p></div>
  <div class="row g-3">
  <?php if (!$favorites || mysqli_num_rows($favorites) === 0): ?>
    <div class="col-12"><div class="card"><div class="card-body text-center py-5"><div class="mb-2" style="font-size:2rem">♡</div><h5>Belum ada buku favorit</h5><p class="text-muted">Simpan buku dari katalog supaya mudah ditemukan kembali.</p><a class="btn btn-dark mb-0" href="../pages/index.php?page=buku">Jelajahi katalog</a></div></div></div>
  <?php else: while ($book = mysqli_fetch_assoc($favorites)): ?>
    <div class="col-xl-4 col-md-6"><article class="card h-100"><div class="card-body d-flex flex-column">
      <span class="badge bg-gradient-secondary align-self-start"><?= e($book['kategori'] ?: 'Tanpa kategori') ?></span>
      <h5 class="mt-3 mb-1"><?= e($book['judul']) ?></h5><p class="text-sm text-muted mb-1">Oleh <?= e($book['penulis']) ?></p><p class="text-xs text-muted">Stok tersedia: <?= (int)$book['stok_tersedia'] ?></p>
      <div class="mt-auto d-flex flex-wrap gap-2">
        <?php if ((int)$book['stok_tersedia'] > 0): ?><form method="post" action="../pages/reservasi/ajukan.php"><input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="id_buku" value="<?= (int)$book['id_buku'] ?>"><button class="btn btn-sm btn-dark mb-0" type="submit">Ajukan pinjam</button></form><?php else: ?><span class="badge bg-secondary">Stok habis</span><?php endif; ?>
        <?php if ((int)$book['has_ebook']): ?><a class="btn btn-sm btn-outline-info mb-0" href="../pages/index.php?page=ebook">E-book</a><?php endif; ?>
        <form method="post" action="../pages/buku/favorit_toggle.php"><input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="id_buku" value="<?= (int)$book['id_buku'] ?>"><input type="hidden" name="kembali" value="favorit"><button class="btn btn-sm btn-outline-danger mb-0" type="submit">Hapus favorit</button></form>
      </div>
    </div></article></div>
  <?php endwhile; endif; ?>
  </div>
</div>
