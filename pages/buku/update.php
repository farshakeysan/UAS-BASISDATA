<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';

if (
    !isset($_SESSION['user']) ||
    !in_array($_SESSION['user']['level'] ?? '', ['admin', 'petugas'], true) ||
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !verify_csrf_token()
) {
    http_response_code(403);
    exit('Permintaan tidak diizinkan.');
}

$bookId = filter_input(INPUT_POST, 'id_buku', FILTER_VALIDATE_INT);
$categoryId = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);

$title = trim($_POST['judul'] ?? '');
$author = trim($_POST['penulis'] ?? '');
$publisher = trim($_POST['penerbit'] ?? '');
$year = trim($_POST['tahun_terbit'] ?? '');
$description = trim($_POST['deskripsi'] ?? '');
$status = isset($_POST['status']) ? (string)$_POST['status'] : '';

if (
    !$bookId ||
    !$categoryId ||
    $title === '' ||
    $author === '' ||
    !in_array($status, ['0', '1'], true)
) {
    $_SESSION['flash_error'] = 'Data buku tidak valid.';
    header('Location: ../index.php?page=buku');
    exit;
}

$stmt = mysqli_prepare(
    $koneksi,
    'UPDATE buku SET
        id_kategori=?,
        judul=?,
        penulis=?,
        penerbit=?,
        tahun_terbit=?,
        deskripsi=?,
        status=?
     WHERE id_buku=?'
);

mysqli_stmt_bind_param(
    $stmt,
    'isssssii',
    $categoryId,
    $title,
    $author,
    $publisher,
    $year,
    $description,
    $status,
    $bookId
);

$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

$_SESSION[$ok ? 'flash_success' : 'flash_error'] =
    $ok ? 'Data buku berhasil diperbarui.' : 'Data buku gagal diperbarui.';

header('Location: ../index.php?page=buku');
exit;