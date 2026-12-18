<?php
require_once __DIR__ . '/../../includes/library_helpers.php';

$userId = (int)($_SESSION['user']['id_user'] ?? 0);
$isMember = ($_SESSION['user']['level'] ?? '') === 'peminjam';
$isStaff = in_array($_SESSION['user']['level'] ?? '', ['admin', 'petugas'], true);
$keyword = trim($_GET['q'] ?? '');
$categoryId = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT) ?: 0;

$sql = "SELECT b.*, k.kategori,
        (SELECT COUNT(*) FROM eksemplar_buku e WHERE e.id_buku=b.id_buku AND e.status='tersedia') AS stok_tersedia,
        EXISTS(SELECT 1 FROM favorit_buku f WHERE f.id_buku=b.id_buku AND f.id_user=?) AS is_favorite,
        EXISTS(SELECT 1 FROM file_buku fb WHERE fb.id_buku=b.id_buku) AS has_ebook
        FROM buku b LEFT JOIN kategori k ON k.id_kategori=b.id_kategori
        WHERE (? = 1 OR b.status = 1)
        AND (? = '' OR b.judul LIKE CONCAT('%', ?, '%') OR b.penulis LIKE CONCAT('%', ?, '%') OR b.penerbit LIKE CONCAT('%', ?, '%'))
        AND (? = 0 OR b.id_kategori = ?)
        ORDER BY b.judul ASC";

$stmt = mysqli_prepare($koneksi, $sql);

mysqli_stmt_bind_param(
    $stmt,
    'iissssii',
    $userId,
    $isStaff,
    $keyword,
    $keyword,
    $keyword,
    $keyword,
    $categoryId,
    $categoryId
);

mysqli_stmt_execute($stmt);
$books = mysqli_stmt_get_result($stmt);

$categories = mysqli_query($koneksi, 'SELECT id_kategori, kategori FROM kategori ORDER BY kategori');
?>

<?php include __DIR__ . '/../../includes/flash_messages.php'; ?>

<div class="container-fluid py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <span class="text-uppercase text-xs font-weight-bold text-muted">KOLEKSI PERPUSTAKAAN</span>
            <h4 class="mb-0">Jelajahi Buku</h4>
            <p class="text-sm text-muted mb-0">Cari judul, temukan bacaan, lalu simpan atau ajukan peminjaman.</p>
        </div>

        <?php if ($isStaff): ?>
            <a href="../pages/index.php?page=buku_tambah" class="btn btn-dark">+ Tambah Buku</a>
        <?php endif; ?>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="get" class="row g-2 align-items-end">
                <input type="hidden" name="page" value="buku">

                <div class="col-md-6">
                    <label class="form-label">Cari buku</label>
                    <input class="form-control" type="search" name="q" value="<?= e($keyword) ?>" placeholder="Judul, penulis, atau penerbit...">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Kategori</label>
                    <select class="form-select" name="kategori">
                        <option value="0">Semua kategori</option>

                        <?php while ($category = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?= (int)$category['id_kategori'] ?>" <?= $categoryId === (int)$category['id_kategori'] ? 'selected' : '' ?>>
                                <?= e($category['kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-dark mb-0 flex-grow-1" type="submit">Cari</button>
                    <a class="btn btn-outline-secondary mb-0" href="../pages/index.php?page=buku">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">

        <?php if (!$books || mysqli_num_rows($books) === 0): ?>

            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <h5>Belum ada buku yang cocok</h5>
                        <p class="text-muted mb-0">Coba kata kunci atau kategori lain.</p>
                    </div>
                </div>
            </div>

        <?php else: ?>

            <?php while ($book = mysqli_fetch_assoc($books)): ?>

                <div class="col-xl-4 col-md-6">
                    <article class="card h-100">
                        <div class="card-body d-flex flex-column">

                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <span class="badge bg-gradient-secondary">
                                    <?= e($book['kategori'] ?: 'Tanpa kategori') ?>
                                </span>

                                <span class="text-xs text-muted">
                                    Stok <?= (int)$book['stok_tersedia'] ?> / <?= (int)$book['stok'] ?>
                                </span>
                            </div>

                            <h5 class="mt-3 mb-1"><?= e($book['judul']) ?></h5>

                            <p class="text-sm text-muted mb-1">
                                Oleh <?= e($book['penulis']) ?>
                            </p>

                            <p class="text-xs text-muted mb-2">
                                <?= e($book['penerbit']) ?>
                                <?= $book['tahun_terbit'] ? ' · ' . e($book['tahun_terbit']) : '' ?>
                            </p>

                            <p class="text-sm mb-3">
                                <?= e(short_text($book['deskripsi'], 170)) ?>
                            </p>

                            <div class="mt-auto d-flex flex-wrap gap-2">

                                <?php if ($isMember): ?>

                                    <form method="post" action="../pages/buku/favorit_toggle.php">
                                        <input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>">
                                        <input type="hidden" name="id_buku" value="<?= (int)$book['id_buku'] ?>">
                                        <input type="hidden" name="kembali" value="buku">

                                        <button class="btn btn-sm btn-outline-danger mb-0" type="submit">
                                            <?= (int)$book['is_favorite'] ? '♥️ Favorit' : '♡ Simpan' ?>
                                        </button>
                                    </form>

                                    <?php if ((int)$book['status'] > 0 && (int)$book['stok_tersedia'] > 0): ?>

                                        <form method="post" action="../pages/reservasi/ajukan.php" onsubmit="return confirm('Kirim permintaan peminjaman buku ini?')">
                                            <input type="hidden" name="csrf_token" value="<?= e(ensure_csrf_token()) ?>">
                                            <input type="hidden" name="id_buku" value="<?= (int)$book['id_buku'] ?>">

                                            <button class="btn btn-sm btn-dark mb-0" type="submit">
                                                Ajukan pinjam
                                            </button>
                                        </form>

                                    <?php else: ?>

                                        <button class="btn btn-sm btn-secondary mb-0" type="button" disabled>
                                            Stok habis
                                        </button>

                                    <?php endif; ?>

                                <?php endif; ?>

                                <?php if ((int)$book['has_ebook']): ?>
                                    <a class="btn btn-sm btn-outline-info mb-0" href="../pages/index.php?page=ebook">
                                        E-book tersedia
                                    </a>
                                <?php endif; ?>

                                <?php if ($isStaff): ?>

                                    <a class="btn btn-sm btn-outline-dark mb-0" href="../pages/index.php?page=buku_ubah&id=<?= (int)$book['id_buku'] ?>">
                                        Ubah
                                    </a>

                                    <a class="btn btn-sm btn-outline-secondary mb-0" href="../pages/index.php?page=eksemplar&id_buku=<?= (int)$book['id_buku'] ?>">
                                        Barcode
                                    </a>

                                    <a class="btn btn-sm btn-outline-danger mb-0" href="../pages/index.php?page=buku_hapus&id=<?= (int)$book['id_buku'] ?>" onclick="return confirm('Hapus buku ini?')">
                                        Hapus
                                    </a>

                                <?php endif; ?>

                            </div>
                        </div>
                    </article>
                </div>

            <?php endwhile; ?>

        <?php endif; ?>

    </div>
</div>