<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['level'] ?? '', ['admin', 'petugas'], true) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    http_response_code(403); exit('Permintaan tidak diizinkan.');
}
$userId = filter_input(INPUT_POST, 'id_user', FILTER_VALIDATE_INT);
$bookId = filter_input(INPUT_POST, 'id_buku', FILTER_VALIDATE_INT);
$barcode = trim($_POST['barcode'] ?? '');
$startDate = $_POST['tanggal_peminjaman'] ?? date('Y-m-d');
$dueDate = $_POST['tanggal_pengembalian'] ?? '';
try {
    $start = DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
    $due = DateTimeImmutable::createFromFormat('Y-m-d', $dueDate);
    if (!$userId || (!$bookId && $barcode === '') || !$start || !$due || $due < $start) throw new RuntimeException('Lengkapi anggota, buku atau barcode, dan tanggal yang valid. Tanggal kembali tidak boleh sebelum tanggal pinjam.');
    mysqli_begin_transaction($koneksi);
    if ($barcode !== '') {
        $lookup = mysqli_prepare($koneksi, 'SELECT e.id_eksemplar, e.id_buku, b.judul FROM eksemplar_buku e JOIN buku b ON b.id_buku=e.id_buku WHERE e.barcode=?');
        mysqli_stmt_bind_param($lookup, 's', $barcode);
        mysqli_stmt_execute($lookup);
        $copyLookup = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
        mysqli_stmt_close($lookup);
        if (!$copyLookup) throw new RuntimeException('Barcode tidak ditemukan.');
        if ($bookId && (int)$copyLookup['id_buku'] !== $bookId) throw new RuntimeException('Barcode tersebut bukan milik judul buku yang dipilih.');
        $bookId = (int)$copyLookup['id_buku'];
        // Urutan kunci konsisten: buku terlebih dahulu, baru eksemplar.
        $bookLock = mysqli_prepare($koneksi, 'SELECT id_buku FROM buku WHERE id_buku=? FOR UPDATE');
        mysqli_stmt_bind_param($bookLock, 'i', $bookId);
        mysqli_stmt_execute($bookLock);
        $lockedBook = mysqli_fetch_assoc(mysqli_stmt_get_result($bookLock));
        mysqli_stmt_close($bookLock);
        if (!$lockedBook) throw new RuntimeException('Buku tidak ditemukan.');
        $copyLock = mysqli_prepare($koneksi, 'SELECT id_eksemplar, status FROM eksemplar_buku WHERE id_eksemplar=? FOR UPDATE');
        mysqli_stmt_bind_param($copyLock, 'i', $copyLookup['id_eksemplar']);
        mysqli_stmt_execute($copyLock);
        $copy = mysqli_fetch_assoc(mysqli_stmt_get_result($copyLock));
        mysqli_stmt_close($copyLock);
        if (!$copy || $copy['status'] !== 'tersedia') throw new RuntimeException('Eksemplar dengan barcode tersebut sedang tidak tersedia.');
        $copyId = (int)$copy['id_eksemplar'];
        $book = ['id_buku' => $bookId, 'judul' => $copyLookup['judul']];
    } else {
        $lock = mysqli_prepare($koneksi, 'SELECT id_buku, judul FROM buku WHERE id_buku = ? FOR UPDATE');
        mysqli_stmt_bind_param($lock, 'i', $bookId);
        mysqli_stmt_execute($lock);
        $book = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
        mysqli_stmt_close($lock);
        if (!$book) throw new RuntimeException('Buku tidak ditemukan.');
        $copyId = lock_available_exemplar($koneksi, $bookId);
        if (!$copyId) throw new RuntimeException('Tidak ada eksemplar tersedia untuk dipinjam.');
    }
    $memberCheck = mysqli_prepare($koneksi, "SELECT id_user FROM user WHERE id_user = ? AND level = 'peminjam'");
    mysqli_stmt_bind_param($memberCheck, 'i', $userId);
    mysqli_stmt_execute($memberCheck);
    $member = mysqli_fetch_assoc(mysqli_stmt_get_result($memberCheck));
    mysqli_stmt_close($memberCheck);
    if (!$member) throw new RuntimeException('Anggota tidak ditemukan.');
    $updateCopy = mysqli_prepare($koneksi, "UPDATE eksemplar_buku SET status='dipinjam' WHERE id_eksemplar=? AND status='tersedia'");
    mysqli_stmt_bind_param($updateCopy, 'i', $copyId);
    mysqli_stmt_execute($updateCopy);
    if (mysqli_stmt_affected_rows($updateCopy) !== 1) throw new RuntimeException('Eksemplar baru saja digunakan. Silakan coba kembali.');
    mysqli_stmt_close($updateCopy);
    $insert = mysqli_prepare($koneksi, "INSERT INTO peminjaman (id_user, id_buku, id_eksemplar, tanggal_peminjaman, tanggal_pengembalian, status_peminjaman) VALUES (?, ?, ?, ?, ?, 'dipinjam')");
    mysqli_stmt_bind_param($insert, 'iiiss', $userId, $bookId, $copyId, $startDate, $dueDate);
    mysqli_stmt_execute($insert);
    mysqli_stmt_close($insert);
    create_notification($koneksi, $userId, 'Peminjaman tercatat', 'Buku "' . $book['judul'] . '" tercatat sedang kamu pinjam. Batas pengembalian: ' . date('d-m-Y', strtotime($dueDate)) . '.', '../pages/index.php?page=peminjaman', 'success');
    mysqli_commit($koneksi);
    $_SESSION['flash_success'] = 'Peminjaman berhasil dicatat untuk barcode ' . ($barcode !== '' ? $barcode : 'eksemplar otomatis') . '.';
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    $_SESSION['flash_error'] = $error->getMessage();
}
header('Location: ../index.php?page=peminjaman'); exit;
