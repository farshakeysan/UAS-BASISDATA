<?php
require_once __DIR__ . '/../../includes/library_helpers.php';
$loanId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = mysqli_prepare($koneksi, 'SELECT p.*, u.nama, u.username, b.judul, e.barcode, e.status AS status_eksemplar FROM peminjaman p JOIN user u ON u.id_user=p.id_user JOIN buku b ON b.id_buku=p.id_buku LEFT JOIN eksemplar_buku e ON e.id_eksemplar=p.id_eksemplar WHERE p.id_peminjaman = ?');
mysqli_stmt_bind_param($stmt, 'i', $loanId);
mysqli_stmt_execute($stmt);
$loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if (!$loan) { echo '<div class="alert alert-warning">Data peminjaman tidak ditemukan.</div>'; return; }
$isReturned = $loan['status_peminjaman'] === 'dikembalikan';
?>
<div class="container-fluid py-2"><div class="row"><div class="col-12"><div class="card my-4">
  <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2"><div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3"><h6 class="text-white ps-3"><?= $isReturned ? 'Detail Peminjaman Selesai' : 'Perbarui Peminjaman / Pengembalian' ?></h6></div></div>
  <div class="card-body"><form method="post" action="../pages/peminjaman/update.php">
    <input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>"><input type="hidden" name="id_peminjaman" value="<?= (int)$loan['id_peminjaman'] ?>">
    <div class="row mb-3"><label class="col-md-3 col-form-label">Anggota</label><div class="col-md-8"><input class="form-control" value="<?= e($loan['nama'] ?: $loan['username']) ?>" readonly></div></div>
    <div class="row mb-3"><label class="col-md-3 col-form-label">Buku</label><div class="col-md-8"><input class="form-control" value="<?= e($loan['judul']) ?>" readonly></div></div>
    <div class="row mb-3"><label class="col-md-3 col-form-label">Barcode eksemplar</label><div class="col-md-8"><input class="form-control" value="<?= e($loan['barcode'] ?: 'Eksemplar lama belum terhubung') ?>" readonly></div></div>
    <div class="row mb-3"><label class="col-md-3 col-form-label">Tanggal pinjam</label><div class="col-md-8"><input class="form-control" value="<?= e($loan['tanggal_peminjaman']) ?>" readonly></div></div>
    <div class="row mb-3"><label class="col-md-3 col-form-label">Batas pengembalian</label><div class="col-md-8"><input class="form-control" type="date" name="tanggal_pengembalian" value="<?= e($loan['tanggal_pengembalian']) ?>" required <?= $isReturned?'readonly':'' ?>></div></div>
    <?php if ($isReturned): ?><div class="alert alert-success">Transaksi ini sudah selesai pada <?= e($loan['tanggal_dikembalikan'] ?: 'tanggal yang tercatat') ?>. Status transaksi tidak dapat dibuka kembali.</div>
    <?php else: ?><input type="hidden" name="status_peminjaman" value="dikembalikan"><div class="row mb-3"><label class="col-md-3 col-form-label">Kondisi buku saat kembali</label><div class="col-md-8"><select class="form-select" name="kondisi_kembali" required><option value="baik">Baik — tersedia kembali</option><option value="rusak">Rusak — tidak tersedia</option><option value="hilang">Hilang — tidak tersedia</option></select><small class="text-muted">Denda keterlambatan akan dihitung otomatis ketika pengembalian dicatat.</small></div></div><?php endif; ?>
    <div class="row"><div class="col-md-3"></div><div class="col-md-8"><?php if (!$isReturned): ?><button class="btn btn-dark" type="submit" onclick="return confirm('Catat pengembalian buku sekarang?')">Simpan pengembalian</button><?php endif; ?><a class="btn btn-outline-secondary" href="../pages/index.php?page=peminjaman">Kembali</a></div></div>
  </form></div>
</div></div></div></div>
