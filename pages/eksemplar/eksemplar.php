<?php
require_once __DIR__ . '/../../includes/library_helpers.php';
$isStaff = in_array($_SESSION['user']['level'] ?? '', ['admin', 'petugas'], true);
if (!$isStaff) { echo '<div class="alert alert-danger">Halaman ini hanya untuk petugas.</div>'; return; }
$bookId = filter_input(INPUT_GET, 'id_buku', FILTER_VALIDATE_INT) ?: 0;
$selectedBook = null;
if ($bookId) {
    $bookStmt = mysqli_prepare($koneksi, 'SELECT id_buku, judul, stok FROM buku WHERE id_buku = ?');
    mysqli_stmt_bind_param($bookStmt, 'i', $bookId);
    mysqli_stmt_execute($bookStmt);
    $selectedBook = mysqli_fetch_assoc(mysqli_stmt_get_result($bookStmt));
    mysqli_stmt_close($bookStmt);
    if (!$selectedBook) { echo '<div class="alert alert-warning">Buku tidak ditemukan.</div>'; return; }
}
$books = mysqli_query($koneksi, 'SELECT id_buku, judul FROM buku ORDER BY judul');
$sql = 'SELECT e.*, b.judul FROM eksemplar_buku e JOIN buku b ON b.id_buku=e.id_buku';
if ($bookId) $sql .= ' WHERE e.id_buku=' . (int)$bookId;
$sql .= ' ORDER BY b.judul, e.id_eksemplar DESC';
$copies = mysqli_query($koneksi, $sql);
$statusLabels = [
    'tersedia' => ['Tersedia', 'success'], 'direservasi' => ['Direservasi', 'warning'],
    'dipinjam' => ['Dipinjam', 'info'], 'rusak' => ['Rusak', 'danger'], 'hilang' => ['Hilang', 'dark']
];
?>
<?php include __DIR__ . '/../../includes/flash_messages.php'; ?>
<div class="container-fluid py-2">
  <div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><div><span class="text-uppercase text-xs font-weight-bold text-muted">INVENTARIS FISIK</span><h4 class="mb-0">Eksemplar &amp; Barcode</h4><p class="text-sm text-muted mb-0">Setiap salinan mempunyai barcode dan status inventaris sendiri.</p></div><div class="d-flex gap-2"><button class="btn btn-dark" type="button" onclick="window.print()">Cetak barcode</button><a class="btn btn-outline-dark" href="../pages/index.php?page=buku">Kembali ke katalog</a></div></div>
  <?php if ($selectedBook): ?><div class="card mb-3"><div class="card-body"><h5><?= e($selectedBook['judul']) ?></h5><p class="text-sm text-muted mb-0">Total inventaris: <?= (int)$selectedBook['stok'] ?> eksemplar</p></div></div><?php endif; ?>
  <div class="card mb-3"><div class="card-body"><h6>Tambah eksemplar fisik</h6><form class="row g-2 align-items-end" method="post" action="../pages/eksemplar/aksi.php">
    <input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="aksi" value="tambah">
    <div class="col-md-6"><label class="form-label">Judul buku</label><select class="form-select" name="id_buku" required><option value="">Pilih buku</option><?php while ($book = mysqli_fetch_assoc($books)): ?><option value="<?= (int)$book['id_buku'] ?>" <?= $bookId === (int)$book['id_buku'] ? 'selected' : '' ?>><?= e($book['judul']) ?></option><?php endwhile; ?></select></div>
    <div class="col-md-3"><label class="form-label">Jumlah salinan baru</label><input class="form-control" type="number" name="jumlah" value="1" min="1" max="100" required></div>
    <div class="col-md-3"><button class="btn btn-dark mb-0 w-100" type="submit">Tambah &amp; buat barcode</button></div>
  </form></div></div>
  <div class="card"><div class="table-responsive"><table class="table align-items-center mb-0"><thead><tr><th>Buku</th><th>Kode barcode</th><th>Status</th><th>Keterangan</th><th>Aksi / Label</th></tr></thead><tbody>
  <?php if (!$copies || mysqli_num_rows($copies) === 0): ?><tr><td colspan="5" class="text-center py-5 text-muted">Belum ada eksemplar tercatat.</td></tr><?php else: while ($copy = mysqli_fetch_assoc($copies)): $badge = $statusLabels[$copy['status']] ?? ['Tidak diketahui', 'secondary']; ?>
    <tr><td><p class="text-sm font-weight-bold mb-0"><?= e($copy['judul']) ?></p><small class="text-muted">ID #<?= (int)$copy['id_eksemplar'] ?></small></td>
      <td><code class="barcode-text"><?= e($copy['barcode']) ?></code></td><td><span class="badge bg-gradient-<?= e($badge[1]) ?>"><?= e($badge[0]) ?></span></td>
      <td class="text-sm"><?= e($copy['keterangan'] ?: '—') ?></td><td><div class="d-flex flex-wrap gap-1 align-items-center"><svg class="barcode-svg" data-code="<?= e($copy['barcode']) ?>"></svg>
      <?php if (in_array($copy['status'], ['tersedia','rusak','hilang'], true)): ?><form method="post" action="../pages/eksemplar/aksi.php" class="d-flex gap-1"><input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="aksi" value="status"><input type="hidden" name="id_eksemplar" value="<?= (int)$copy['id_eksemplar'] ?>"><select class="form-select form-select-sm" name="status" aria-label="Ubah status"><option value="tersedia" <?= $copy['status']==='tersedia'?'selected':'' ?>>Tersedia</option><option value="rusak" <?= $copy['status']==='rusak'?'selected':'' ?>>Rusak</option><option value="hilang" <?= $copy['status']==='hilang'?'selected':'' ?>>Hilang</option></select><button class="btn btn-sm btn-outline-dark mb-0" type="submit">Simpan</button></form><?php endif; ?></div></td></tr>
  <?php endwhile; endif; ?>
  </tbody></table></div></div>
  <p class="text-xs text-muted mt-2">Status dipinjam dan direservasi berubah otomatis melalui proses sirkulasi. Petugas hanya dapat mengubah status salinan yang tidak sedang dipinjam atau ditahan.</p>
</div>
<style>@media print { .sidenav, nav, .btn, form, footer, .card:first-of-type, .card:nth-of-type(2), h4, p { display:none!important } .barcode-svg { display:block!important } body { background:#fff!important } table { width:100% } }</style>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>document.querySelectorAll('.barcode-svg').forEach(function(el){if(window.JsBarcode){JsBarcode(el,el.dataset.code,{format:'CODE128',width:1.5,height:38,displayValue:true,fontSize:10,margin:3});}});</script>
