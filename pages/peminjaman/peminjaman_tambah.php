<?php
require_once __DIR__ . '/../../includes/library_helpers.php';
$members = mysqli_query($koneksi, "SELECT id_user, nama, username FROM user WHERE level='peminjam' ORDER BY nama");
$settingsResult = mysqli_query($koneksi, 'SELECT masa_pinjam_hari FROM pengaturan_perpustakaan WHERE id_pengaturan=1');
$settingsRow = $settingsResult ? mysqli_fetch_assoc($settingsResult) : null;
$defaultLoanDays = max(1, (int)($settingsRow['masa_pinjam_hari'] ?? 7));
$books = mysqli_query($koneksi, "SELECT b.id_buku, b.judul, b.stok, (SELECT COUNT(*) FROM eksemplar_buku e WHERE e.id_buku=b.id_buku AND e.status='tersedia') AS tersedia FROM buku b ORDER BY b.judul");
?>
<div class="container-fluid py-2"><div class="row"><div class="col-12"><div class="card my-4">
  <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2"><div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3"><h6 class="text-white ps-3">Tambah Peminjaman Manual</h6></div></div>
  <div class="card-body"><p class="text-sm text-muted">Gunakan form ini saat petugas mencatat buku yang diserahkan langsung. Stok akan diperiksa sebelum data disimpan.</p>
    <form method="post" action="../pages/peminjaman/simpan.php">
      <input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>">
      <div class="row mb-3"><label class="col-md-3 col-form-label">Anggota</label><div class="col-md-8"><select class="form-select" name="id_user" required><option value="">Pilih anggota</option><?php while ($member = mysqli_fetch_assoc($members)): ?><option value="<?= (int)$member['id_user'] ?>"><?= e($member['nama'] ?: $member['username']) ?> (@<?= e($member['username']) ?>)</option><?php endwhile; ?></select></div></div>
      <div class="row mb-3"><label class="col-md-3 col-form-label">Buku</label><div class="col-md-8"><select class="form-select" name="id_buku"><option value="">Pilih buku (opsional bila scan barcode)</option><?php while ($book = mysqli_fetch_assoc($books)): ?><option value="<?= (int)$book['id_buku'] ?>"><?= e($book['judul']) ?> · tersedia <?= (int)$book['tersedia'] ?> / <?= (int)$book['stok'] ?></option><?php endwhile; ?></select></div></div>
      <div class="row mb-3"><label class="col-md-3 col-form-label">Scan / masukkan barcode</label><div class="col-md-8"><input class="form-control" name="barcode" maxlength="40" placeholder="Contoh: BK00012-0003"><small class="text-muted">Bila barcode diisi, sistem akan meminjam eksemplar itu secara spesifik.</small></div></div>
      <div class="row mb-3"><label class="col-md-3 col-form-label">Tanggal pinjam</label><div class="col-md-8"><input class="form-control" type="date" name="tanggal_peminjaman" value="<?= date('Y-m-d') ?>" required></div></div>
      <div class="row mb-3"><label class="col-md-3 col-form-label">Batas pengembalian</label><div class="col-md-8"><input class="form-control" type="date" name="tanggal_pengembalian" value="<?= date('Y-m-d', strtotime('+' . $defaultLoanDays . ' days')) ?>" required></div></div>
      <div class="row"><div class="col-md-3"></div><div class="col-md-8"><button class="btn btn-dark" type="submit">Simpan peminjaman</button><a class="btn btn-outline-secondary" href="../pages/index.php?page=peminjaman">Kembali</a></div></div>
    </form>
  </div>
</div></div></div></div>
