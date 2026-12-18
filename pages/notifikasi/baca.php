<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';
if (!isset($_SESSION['user']) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    http_response_code(403); exit('Permintaan tidak diizinkan.');
}
$userId = (int)$_SESSION['user']['id_user'];
$action = $_POST['aksi'] ?? 'baca';
if ($action === 'semua') {
    $stmt = mysqli_prepare($koneksi, 'UPDATE notifikasi SET dibaca = 1 WHERE id_user = ?');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
} else {
    $notificationId = filter_input(INPUT_POST, 'id_notifikasi', FILTER_VALIDATE_INT);
    if (!$notificationId) {
        header('Location: ../index.php?page=notifikasi'); exit;
    }
    $stmt = mysqli_prepare($koneksi, 'UPDATE notifikasi SET dibaca = 1 WHERE id_notifikasi = ? AND id_user = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $notificationId, $userId);
}
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
header('Location: ../index.php?page=notifikasi');
exit;
