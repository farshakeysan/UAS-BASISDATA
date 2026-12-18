<?php
require_once __DIR__ . '/../../includes/library_helpers.php';
$categories = mysqli_query($koneksi, 'SELECT id_kategori, kategori FROM kategori ORDER BY kategori');
?>
<div class="container-fluid py-2"><div class="row"><div class="col-12"><div class="card my-4">
  <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2"><div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3"><h6 class="text-white ps-3">Tambah Buku</h6></div></div>
  <div class="card-body"><form method="post" action="../pages/buku/simpan.php">
    <input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>">
    <div class="row mb-3"><label class="col-md-2 col-form-label">Kategori</label><div class="col-md-8"><select class="form-select" name="id_kategori" required><option value="">Pilih kategori</option><?php while ($category = mysqli_fetch_assoc($categories)): ?><option value="<?= (int)$category['id_kategori'] ?>"><?= e($category['kategori']) ?></option><?php endwhile; ?></select></div></div>
    <div class="row mb-3"><label class="col-md-2 col-form-label">Judul</label><div class="col-md-8"><input class="form-control" name="judul" maxlength="255" required></div></div>
    <div class="row mb-3"><label class="col-md-2 col-form-label">Penulis</label><div class="col-md-8"><input class="form-control" name="penulis" maxlength="255" required></div></div>
    <div class="row mb-3"><label class="col-md-2 col-form-label">Penerbit</label><div class="col-md-8"><input class="form-control" name="penerbit" maxlength="255"></div></div>
    <div class="row mb-3"><label class="col-md-2 col-form-label">Tahun terbit</label><div class="col-md-8"><input class="form-control" type="number" name="tahun_terbit" min="1000" max="2100" placeholder="Contoh: 2024"></div></div>
    <div class="row mb-3"><label class="col-md-2 col-form-label">Jumlah eksemplar awal</label><div class="col-md-8"><input class="form-control" type="number" name="stok" min="0" value="1" required><small class="text-muted">Setiap salinan akan dibuatkan kode barcode unik secara otomatis.</small></div></div>
    <div class="row mb-3"><label class="col-md-2 col-form-label">Deskripsi</label><div class="col-md-8"><textarea class="form-control" name="deskripsi" rows="4"></textarea></div></div>
    <div class="row"><div class="col-md-2"></div><div class="col-md-8"><button class="btn btn-dark" type="submit">Simpan buku</button><a class="btn btn-outline-secondary" href="../pages/index.php?page=buku">Kembali</a></div></div>
  </form></div>
</div></div></div></div>
