<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['level'] ?? '') !== 'peminjam') {
    header('Location: ../index.php?page=buku'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    $_SESSION['flash_error'] = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
    header('Location: ../index.php?page=buku'); exit;
}

$bookId = filter_input(INPUT_POST, 'id_buku', FILTER_VALIDATE_INT);
$userId = (int)$_SESSION['user']['id_user'];
if (!$bookId) {
    $_SESSION['flash_error'] = 'Buku yang dipilih tidak valid.';
    header('Location: ../index.php?page=buku'); exit;
}

try {
    mysqli_begin_transaction($koneksi);
    $bookStmt = mysqli_prepare($koneksi, 'SELECT judul FROM buku WHERE id_buku = ? FOR UPDATE');
    mysqli_stmt_bind_param($bookStmt, 'i', $bookId);
    mysqli_stmt_execute($bookStmt);
    $book = mysqli_fetch_assoc(mysqli_stmt_get_result($bookStmt));
    mysqli_stmt_close($bookStmt);
    if (!$book) {
        throw new RuntimeException('Buku tidak ditemukan.');
    }

    $duplicateStmt = mysqli_prepare($koneksi, "SELECT id_reservasi FROM reservasi_buku WHERE id_user = ? AND id_buku = ? AND status IN ('menunggu','disetujui','dipinjam') LIMIT 1");
    mysqli_stmt_bind_param($duplicateStmt, 'ii', $userId, $bookId);
    mysqli_stmt_execute($duplicateStmt);
    $duplicate = mysqli_fetch_assoc(mysqli_stmt_get_result($duplicateStmt));
    mysqli_stmt_close($duplicateStmt);
    if ($duplicate) {
        throw new RuntimeException('Kamu sudah memiliki permintaan aktif untuk buku ini.');
    }

    if (available_book_copies($koneksi, $bookId) < 1) {
        throw new RuntimeException('Stok sedang habis. Coba lagi saat buku tersedia.');
    }

    $insert = mysqli_prepare($koneksi, "INSERT INTO reservasi_buku (id_user, id_buku, status) VALUES (?, ?, 'menunggu')");
    mysqli_stmt_bind_param($insert, 'ii', $userId, $bookId);
    mysqli_stmt_execute($insert);
    $reservationId = mysqli_insert_id($koneksi);
    mysqli_stmt_close($insert);

    $staffResult = mysqli_query($koneksi, "SELECT id_user FROM user WHERE level IN ('admin','petugas')");
    while ($staff = mysqli_fetch_assoc($staffResult)) {
        create_notification($koneksi, (int)$staff['id_user'], 'Permintaan peminjaman baru', 'Ada permintaan untuk buku "' . $book['judul'] . '" yang perlu ditinjau.', '../pages/index.php?page=reservasi', 'info');
    }

    mysqli_commit($koneksi);
    $_SESSION['flash_success'] = 'Permintaan peminjaman berhasil dikirim. Tunggu persetujuan petugas.';
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    $_SESSION['flash_error'] = $error->getMessage();
}

header('Location: ../index.php?page=reservasi');
exit;
