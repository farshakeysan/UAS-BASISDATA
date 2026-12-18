<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['level'] ?? '', ['admin', 'petugas'], true) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    http_response_code(403); exit('Permintaan tidak diizinkan.');
}
$categoryId = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);
$title = trim($_POST['judul'] ?? '');
$author = trim($_POST['penulis'] ?? '');
$publisher = trim($_POST['penerbit'] ?? '');
$year = trim($_POST['tahun_terbit'] ?? '');
$description = trim($_POST['deskripsi'] ?? '');
$initialCopies = filter_input(INPUT_POST, 'stok', FILTER_VALIDATE_INT);
if (!$categoryId || $title === '' || $author === '' || $initialCopies === false || $initialCopies === null || $initialCopies < 0 || $initialCopies > 500) {
    $_SESSION['flash_error'] = 'Lengkapi kategori, judul, penulis, dan jumlah eksemplar (0–500) dengan benar.';
    header('Location: ../index.php?page=buku_tambah'); exit;
}
try {
    mysqli_begin_transaction($koneksi);
    $stmt = mysqli_prepare($koneksi, 'INSERT INTO buku (id_kategori, judul, penulis, penerbit, tahun_terbit, deskripsi, stok) VALUES (?, ?, ?, ?, ?, ?, 0)');
    mysqli_stmt_bind_param($stmt, 'isssss', $categoryId, $title, $author, $publisher, $year, $description);
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('Buku gagal disimpan. Periksa kategori dan data buku.');
    $bookId = (int)mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);
    for ($i = 0; $i < $initialCopies; $i++) create_book_exemplar($koneksi, $bookId);
    sync_book_stock($koneksi, $bookId);
    mysqli_commit($koneksi);
    $_SESSION['flash_success'] = 'Buku berhasil ditambahkan beserta ' . $initialCopies . ' barcode eksemplar.';
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    $_SESSION['flash_error'] = $error->getMessage();
}
header('Location: ../index.php?page=buku'); exit;
