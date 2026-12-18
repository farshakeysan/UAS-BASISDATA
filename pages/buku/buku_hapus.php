<?php
require_once __DIR__ . '/../../includes/library_helpers.php';
$bookId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$bookId || !in_array($_SESSION['user']['level'] ?? '', ['admin', 'petugas'], true)) { echo '<div class="alert alert-danger">Akses tidak diizinkan.</div>'; return; }
$hasHistory = mysqli_prepare($koneksi, 'SELECT (SELECT COUNT(*) FROM peminjaman WHERE id_buku=?) + (SELECT COUNT(*) FROM reservasi_buku WHERE id_buku=?) + (SELECT COUNT(*) FROM denda d JOIN peminjaman p ON p.id_peminjaman=d.id_peminjaman WHERE p.id_buku=?) AS total');
mysqli_stmt_bind_param($hasHistory, 'iii', $bookId, $bookId, $bookId);
mysqli_stmt_execute($hasHistory);
$total = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($hasHistory))['total'] ?? 0);
mysqli_stmt_close($hasHistory);
if ($total > 0) {
    $_SESSION['flash_error'] = 'Buku memiliki riwayat sirkulasi atau denda, jadi tidak dapat dihapus. Kelola status eksemplarnya melalui menu inventaris.';
} else {
    $filesStmt = mysqli_prepare($koneksi, 'SELECT nama_file FROM file_buku WHERE id_buku=?');
    mysqli_stmt_bind_param($filesStmt, 'i', $bookId);
    mysqli_stmt_execute($filesStmt);
    $files = mysqli_stmt_get_result($filesStmt);
    $storedFiles = [];
    while ($file = mysqli_fetch_assoc($files)) $storedFiles[] = $file['nama_file'];
    mysqli_stmt_close($filesStmt);
    mysqli_begin_transaction($koneksi);
    try {
        $deleteFiles = mysqli_prepare($koneksi, 'DELETE FROM file_buku WHERE id_buku=?');
        mysqli_stmt_bind_param($deleteFiles, 'i', $bookId);
        mysqli_stmt_execute($deleteFiles);
        mysqli_stmt_close($deleteFiles);
        $deleteFavorites = mysqli_prepare($koneksi, 'DELETE FROM favorit_buku WHERE id_buku=?');
        mysqli_stmt_bind_param($deleteFavorites, 'i', $bookId);
        mysqli_stmt_execute($deleteFavorites);
        mysqli_stmt_close($deleteFavorites);
        $deleteCopies = mysqli_prepare($koneksi, 'DELETE FROM eksemplar_buku WHERE id_buku=?');
        mysqli_stmt_bind_param($deleteCopies, 'i', $bookId);
        mysqli_stmt_execute($deleteCopies);
        mysqli_stmt_close($deleteCopies);
        $deleteBook = mysqli_prepare($koneksi, 'DELETE FROM buku WHERE id_buku=?');
        mysqli_stmt_bind_param($deleteBook, 'i', $bookId);
        mysqli_stmt_execute($deleteBook);
        $deleted = mysqli_stmt_affected_rows($deleteBook) > 0;
        mysqli_stmt_close($deleteBook);
        if (!$deleted) throw new RuntimeException('Buku tidak ditemukan.');
        mysqli_commit($koneksi);
        foreach ($storedFiles as $storedFile) if (preg_match('/^[a-f0-9]{40}\.(pdf|epub)$/', $storedFile)) @unlink(__DIR__ . '/../../uploads/ebooks/' . $storedFile);
        $_SESSION['flash_success'] = 'Buku dan data inventaris yang tidak memiliki riwayat berhasil dihapus.';
    } catch (Throwable $error) {
        mysqli_rollback($koneksi);
        $_SESSION['flash_error'] = $error->getMessage();
    }
}
echo '<script>window.location.href = "../pages/index.php?page=buku";</script>';
