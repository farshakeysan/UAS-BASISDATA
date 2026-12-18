<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['level'] ?? '', ['admin', 'petugas'], true) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    http_response_code(403);
    exit('Permintaan tidak diizinkan.');
}
$fileId = filter_input(INPUT_POST, 'id_file_buku', FILTER_VALIDATE_INT);
if (!$fileId) {
    $_SESSION['flash_error'] = 'File tidak valid.';
    header('Location: ../index.php?page=ebook');
    exit;
}
$stmt = mysqli_prepare($koneksi, 'SELECT nama_file FROM file_buku WHERE id_file_buku=?');
mysqli_stmt_bind_param($stmt, 'i', $fileId);
mysqli_stmt_execute($stmt);
$file = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if (!$file) {
    $_SESSION['flash_error'] = 'File e-book tidak ditemukan.';
    header('Location: ../index.php?page=ebook');
    exit;
}
$delete = mysqli_prepare($koneksi, 'DELETE FROM file_buku WHERE id_file_buku=?');
mysqli_stmt_bind_param($delete, 'i', $fileId);
$ok = mysqli_stmt_execute($delete);
mysqli_stmt_close($delete);
if ($ok && preg_match('/^[a-f0-9]{40}\.(pdf|epub)$/', $file['nama_file'])) {
    @unlink(__DIR__ . '/../../uploads/ebooks/' . $file['nama_file']);
}
$_SESSION[$ok ? 'flash_success' : 'flash_error'] = $ok ? 'File e-book berhasil dihapus.' : 'File e-book gagal dihapus.';
header('Location: ../index.php?page=ebook');
exit;
