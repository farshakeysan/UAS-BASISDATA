<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['level'] ?? '', ['admin','petugas'], true) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    http_response_code(403); exit('Permintaan tidak diizinkan.');
}
$action = $_POST['aksi'] ?? '';
try {
    mysqli_begin_transaction($koneksi);
    if ($action === 'tambah') {
        $bookId = filter_input(INPUT_POST, 'id_buku', FILTER_VALIDATE_INT);
        $quantity = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT);
        if (!$bookId || !$quantity || $quantity < 1 || $quantity > 100) throw new RuntimeException('Pilih buku dan jumlah 1–100 eksemplar.');
        $lock = mysqli_prepare($koneksi, 'SELECT id_buku FROM buku WHERE id_buku=? FOR UPDATE');
        mysqli_stmt_bind_param($lock, 'i', $bookId);
        mysqli_stmt_execute($lock);
        $book = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
        mysqli_stmt_close($lock);
        if (!$book) throw new RuntimeException('Buku tidak ditemukan.');
        for ($i=0; $i<$quantity; $i++) create_book_exemplar($koneksi, $bookId);
        sync_book_stock($koneksi, $bookId);
        $_SESSION['flash_success'] = $quantity . ' eksemplar berhasil ditambahkan dengan barcode unik.';
        $redirect = '../index.php?page=eksemplar&id_buku=' . $bookId;
    } elseif ($action === 'status') {
        $copyId = filter_input(INPUT_POST, 'id_eksemplar', FILTER_VALIDATE_INT);
        $newStatus = $_POST['status'] ?? '';
        if (!$copyId || !in_array($newStatus, ['tersedia','rusak','hilang'], true)) throw new RuntimeException('Data eksemplar tidak valid.');
        $stmt = mysqli_prepare($koneksi, 'SELECT id_buku, status FROM eksemplar_buku WHERE id_eksemplar=? FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $copyId);
        mysqli_stmt_execute($stmt);
        $copy = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$copy || !in_array($copy['status'], ['tersedia','rusak','hilang'], true)) throw new RuntimeException('Eksemplar yang sedang dipinjam atau direservasi tidak dapat diubah.');
        $update = mysqli_prepare($koneksi, 'UPDATE eksemplar_buku SET status=? WHERE id_eksemplar=?');
        mysqli_stmt_bind_param($update, 'si', $newStatus, $copyId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        sync_book_stock($koneksi, (int)$copy['id_buku']);
        $_SESSION['flash_success'] = 'Status eksemplar berhasil diperbarui.';
        $redirect = '../index.php?page=eksemplar&id_buku=' . (int)$copy['id_buku'];
    } else {
        throw new RuntimeException('Aksi tidak dikenal.');
    }
    mysqli_commit($koneksi);
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    $_SESSION['flash_error'] = $error->getMessage();
    $redirect = '../index.php?page=eksemplar';
}
header('Location: ' . $redirect); exit;
