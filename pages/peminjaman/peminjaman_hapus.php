<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['level'] ?? '', ['admin','petugas'], true) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    http_response_code(403); exit('Permintaan tidak diizinkan.');
}
$loanId = filter_input(INPUT_POST, 'id_peminjaman', FILTER_VALIDATE_INT);
if (!$loanId) { $_SESSION['flash_error']='Riwayat peminjaman tidak valid.'; header('Location: ../index.php?page=peminjaman'); exit; }
$stmt = mysqli_prepare($koneksi, "SELECT status_peminjaman FROM peminjaman WHERE id_peminjaman=?");
mysqli_stmt_bind_param($stmt, 'i', $loanId);
mysqli_stmt_execute($stmt);
$loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if (!$loan || $loan['status_peminjaman'] !== 'dikembalikan') {
    $_SESSION['flash_error'] = 'Hanya riwayat yang sudah dikembalikan yang dapat dihapus.';
} else {
    $fineCheck = mysqli_prepare($koneksi, 'SELECT id_denda FROM denda WHERE id_peminjaman=? LIMIT 1');
    mysqli_stmt_bind_param($fineCheck, 'i', $loanId);
    mysqli_stmt_execute($fineCheck);
    $hasFine = mysqli_fetch_assoc(mysqli_stmt_get_result($fineCheck));
    mysqli_stmt_close($fineCheck);
    if ($hasFine) {
        $_SESSION['flash_error'] = 'Riwayat yang memiliki catatan denda tidak dapat dihapus agar audit pembayaran tetap terjaga.';
    } else {
        $delete = mysqli_prepare($koneksi, "DELETE FROM peminjaman WHERE id_peminjaman=? AND status_peminjaman=?");
        $returnedStatus = 'dikembalikan';
        mysqli_stmt_bind_param($delete, 'is', $loanId, $returnedStatus);
        $ok = mysqli_stmt_execute($delete) && mysqli_stmt_affected_rows($delete) > 0;
        mysqli_stmt_close($delete);
        $_SESSION[$ok ? 'flash_success' : 'flash_error'] = $ok ? 'Riwayat berhasil dihapus.' : 'Riwayat gagal dihapus.';
    }
}
header('Location: ../index.php?page=peminjaman'); exit;
