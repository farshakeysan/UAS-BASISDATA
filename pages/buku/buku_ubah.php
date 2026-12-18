<?php
require_once __DIR__ . '/../../includes/library_helpers.php';

$bookId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$stmt = mysqli_prepare($koneksi, 'SELECT * FROM buku WHERE id_buku=?');
mysqli_stmt_bind_param($stmt, 'i', $bookId);
mysqli_stmt_execute($stmt);
$book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$book) {
    echo '<div class="alert alert-warning">Buku tidak ditemukan.</div>';
    return;
}

$categories = mysqli_query($koneksi, 'SELECT id_kategori, kategori FROM kategori ORDER BY kategori');

$copyStmt = mysqli_prepare($koneksi, 'SELECT status, COUNT(*) AS jumlah FROM eksemplar_buku WHERE id_buku = ? GROUP BY status');
mysqli_stmt_bind_param($copyStmt, 'i', $bookId);
mysqli_stmt_execute($copyStmt);
$copyResult = mysqli_stmt_get_result($copyStmt);

$copyCounts = [
    'tersedia' => 0,
    'direservasi' => 0,
    'dipinjam' => 0,
    'rusak' => 0,
    'hilang' => 0
];

while ($copyRow = mysqli_fetch_assoc($copyResult)) {
    $copyCounts[$copyRow['status']] = (int)$copyRow['jumlah'];
}

mysqli_stmt_close($copyStmt);
?>

<div class="container-fluid py-2">
    <div class="row">
        <div class="col-12">
            <div class="card my-4">

                <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
                        <h6 class="text-white ps-3">Ubah Buku</h6>
                    </div>
                </div>

                <div class="card-body">
                    <form method="post" action="../pages/buku/update.php">

                        <input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>">
                        <input type="hidden" name="id_buku" value="<?= (int)$book['id_buku'] ?>">

                        <div class="row mb-3">
                            <label class="col-md-2 col-form-label">Kategori</label>
                            <div class="col-md-8">
                                <select class="form-select" name="id_kategori" required>
                                    <?php while ($category = mysqli_fetch_assoc($categories)): ?>
                                        <option value="<?= (int)$category['id_kategori'] ?>" <?= (int)$category['id_kategori'] === (int)$book['id_kategori'] ? 'selected' : '' ?>>
                                            <?= e($category['kategori']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label class="col-md-2 col-form-label">Judul</label>
                            <div class="col-md-8">
                                <input class="form-control" name="judul" value="<?= e($book['judul']) ?>" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label class="col-md-2 col-form-label">Penulis</label>
                            <div class="col-md-8">
                                <input class="form-control" name="penulis" value="<?= e($book['penulis']) ?>" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label class="col-md-2 col-form-label">Penerbit</label>
                            <div class="col-md-8">
                                <input class="form-control" name="penerbit" value="<?= e($book['penerbit']) ?>">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label class="col-md-2 col-form-label">Tahun terbit</label>
                            <div class="col-md-8">
                                <input class="form-control" type="number" name="tahun_terbit" min="1000" max="2100" value="<?= e($book['tahun_terbit']) ?>">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label class="col-md-2 col-form-label">Status Buku</label>
                            <div class="col-md-8">
                                <select class="form-select" name="status" required>
                                    <option value="1" <?= (int)$book['status'] === 1 ? 'selected' : '' ?>>1 - Aktif</option>
                                    <option value="0" <?= (int)$book['status'] === 0 ? 'selected' : '' ?>>0 - Tidak Aktif</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label class="col-md-2 col-form-label">Inventaris fisik</label>
                            <div class="col-md-8">
                                <div class="alert alert-light mb-2">
                                    Total <?= (int)$book['stok'] ?> eksemplar ·
                                    Tersedia <?= $copyCounts['tersedia'] ?> ·
                                    Direservasi <?= $copyCounts['direservasi'] ?> ·
                                    Dipinjam <?= $copyCounts['dipinjam'] ?> ·
                                    Rusak <?= $copyCounts['rusak'] ?> ·
                                    Hilang <?= $copyCounts['hilang'] ?>
                                </div>

                                <a class="btn btn-sm btn-outline-dark mb-0" href="../pages/index.php?page=eksemplar&id_buku=<?= (int)$book['id_buku'] ?>">
                                    Kelola eksemplar &amp; barcode
                                </a>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label class="col-md-2 col-form-label">Deskripsi</label>
                            <div class="col-md-8">
                                <textarea class="form-control" name="deskripsi" rows="4"><?= e($book['deskripsi']) ?></textarea>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-2"></div>
                            <div class="col-md-8">
                                <button class="btn btn-dark" type="submit">Simpan perubahan</button>
                                <a class="btn btn-outline-secondary" href="../pages/index.php?page=buku">Kembali</a>
                            </div>
                        </div>

                    </form>
                </div>

            </div>
        </div>
    </div>
</div>