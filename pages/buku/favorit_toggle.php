<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['level'] ?? '') !== 'peminjam' || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    http_response_code(403); exit('Permintaan tidak diizinkan.');
}
$userId = (int)$_SESSION['user']['id_user'];
$bookId = filter_input(INPUT_POST, 'id_buku', FILTER_VALIDATE_INT);
$returnPage = ($_POST['kembali'] ?? '') === 'favorit' ? 'favorit' : 'buku';
if (!$bookId) {
    $_SESSION['flash_error'] = 'Buku tidak valid.';
    header('Location: ../index.php?page=' . $returnPage); exit;
}

$check = mysqli_prepare($koneksi, 'SELECT id_favorit FROM favorit_buku WHERE id_user = ? AND id_buku = ? LIMIT 1');
mysqli_stmt_bind_param($check, 'ii', $userId, $bookId);
mysqli_stmt_execute($check);
$exists = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
mysqli_stmt_close($check);

if ($exists) {
    $stmt = mysqli_prepare($koneksi, 'DELETE FROM favorit_buku WHERE id_user = ? AND id_buku = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $userId, $bookId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['flash_success'] = 'Buku dihapus dari daftar favorit.';
} else {
    $stmt = mysqli_prepare($koneksi, 'INSERT IGNORE INTO favorit_buku (id_user, id_buku) VALUES (?, ?)');
    mysqli_stmt_bind_param($stmt, 'ii', $userId, $bookId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['flash_success'] = 'Buku ditambahkan ke daftar favorit.';
}
header('Location: ../index.php?page=' . $returnPage);
exit;
