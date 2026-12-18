<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';
if (!isset($_SESSION['user']) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) { http_response_code(403); exit('Permintaan tidak diizinkan.'); }
$user = $_SESSION['user'];
$userId = (int)$user['id_user'];
$isStaff = in_array($user['level'] ?? '', ['admin', 'petugas'], true);
$action = $_POST['aksi'] ?? '';
$reservationId = filter_input(INPUT_POST, 'id_reservasi', FILTER_VALIDATE_INT);
$note = trim($_POST['catatan_petugas'] ?? '');
if (!$reservationId) { $_SESSION['flash_error'] = 'Data permintaan tidak valid.'; header('Location: ../index.php?page=reservasi'); exit; }
try {
    mysqli_begin_transaction($koneksi);
    $reservationStmt = mysqli_prepare($koneksi, 'SELECT r.*, b.judul FROM reservasi_buku r JOIN buku b ON b.id_buku = r.id_buku WHERE r.id_reservasi = ? FOR UPDATE');
    mysqli_stmt_bind_param($reservationStmt, 'i', $reservationId);
    mysqli_stmt_execute($reservationStmt);
    $reservation = mysqli_fetch_assoc(mysqli_stmt_get_result($reservationStmt));
    mysqli_stmt_close($reservationStmt);
    if (!$reservation) throw new RuntimeException('Permintaan tidak ditemukan.');
    $bookId = (int)$reservation['id_buku'];
    $memberId = (int)$reservation['id_user'];
    $status = $reservation['status'];
    $copyId = !empty($reservation['id_eksemplar']) ? (int)$reservation['id_eksemplar'] : null;

    if ($action === 'batalkan') {
        if ($memberId !== $userId || !in_array($status, ['menunggu', 'disetujui'], true)) throw new RuntimeException('Permintaan ini tidak dapat dibatalkan.');
        if ($status === 'disetujui' && $copyId) {
            $release = mysqli_prepare($koneksi, "UPDATE eksemplar_buku SET status='tersedia' WHERE id_eksemplar=? AND status='direservasi'");
            mysqli_stmt_bind_param($release, 'i', $copyId);
            mysqli_stmt_execute($release);
            mysqli_stmt_close($release);
        }
        $update = mysqli_prepare($koneksi, "UPDATE reservasi_buku SET status='dibatalkan', id_eksemplar=NULL, tanggal_diproses=NOW() WHERE id_reservasi=?");
        mysqli_stmt_bind_param($update, 'i', $reservationId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        create_notification($koneksi, $memberId, 'Permintaan dibatalkan', 'Permintaan untuk buku "' . $reservation['judul'] . '" sudah dibatalkan.', '../pages/index.php?page=reservasi', 'info');
        $_SESSION['flash_success'] = 'Permintaan berhasil dibatalkan.';
    } elseif (!$isStaff) {
        throw new RuntimeException('Hanya admin atau petugas yang dapat memproses permintaan.');
    } elseif ($action === 'setujui') {
        if ($status !== 'menunggu') throw new RuntimeException('Hanya permintaan yang menunggu yang dapat disetujui.');
        $lockBook = mysqli_prepare($koneksi, 'SELECT id_buku FROM buku WHERE id_buku=? FOR UPDATE');
        mysqli_stmt_bind_param($lockBook, 'i', $bookId);
        mysqli_stmt_execute($lockBook);
        mysqli_stmt_get_result($lockBook);
        mysqli_stmt_close($lockBook);
        $copyId = lock_available_exemplar($koneksi, $bookId);
        if (!$copyId) throw new RuntimeException('Tidak ada eksemplar tersedia untuk disetujui.');
        $hold = mysqli_prepare($koneksi, "UPDATE eksemplar_buku SET status='direservasi' WHERE id_eksemplar=? AND status='tersedia'");
        mysqli_stmt_bind_param($hold, 'i', $copyId);
        mysqli_stmt_execute($hold);
        if (mysqli_stmt_affected_rows($hold) !== 1) throw new RuntimeException('Eksemplar baru saja digunakan. Coba kembali.');
        mysqli_stmt_close($hold);
        $update = mysqli_prepare($koneksi, "UPDATE reservasi_buku SET status='disetujui', id_eksemplar=?, diproses_oleh=?, catatan_petugas=?, tanggal_diproses=NOW() WHERE id_reservasi=?");
        mysqli_stmt_bind_param($update, 'iisi', $copyId, $userId, $note, $reservationId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        create_notification($koneksi, $memberId, 'Permintaan disetujui', 'Permintaan buku "' . $reservation['judul'] . '" disetujui. Silakan datang ke perpustakaan untuk mengambil buku.', '../pages/index.php?page=reservasi', 'success');
        $_SESSION['flash_success'] = 'Permintaan disetujui. Satu eksemplar dan barcode tertentu sudah ditahan.';
    } elseif ($action === 'tolak') {
        if ($status !== 'menunggu') throw new RuntimeException('Hanya permintaan yang menunggu yang dapat ditolak.');
        $update = mysqli_prepare($koneksi, "UPDATE reservasi_buku SET status='ditolak', diproses_oleh=?, catatan_petugas=?, tanggal_diproses=NOW() WHERE id_reservasi=?");
        mysqli_stmt_bind_param($update, 'isi', $userId, $note, $reservationId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        create_notification($koneksi, $memberId, 'Permintaan belum dapat disetujui', 'Permintaan untuk buku "' . $reservation['judul'] . '" ditolak.' . ($note !== '' ? ' Catatan: ' . $note : ''), '../pages/index.php?page=reservasi', 'warning');
        $_SESSION['flash_success'] = 'Permintaan ditolak.';
    } elseif ($action === 'lepas') {
        if ($status !== 'disetujui' || !$copyId) throw new RuntimeException('Hanya reservasi yang disetujui yang dapat dilepas.');
        $release = mysqli_prepare($koneksi, "UPDATE eksemplar_buku SET status='tersedia' WHERE id_eksemplar=? AND status='direservasi'");
        mysqli_stmt_bind_param($release, 'i', $copyId);
        mysqli_stmt_execute($release);
        mysqli_stmt_close($release);
        $update = mysqli_prepare($koneksi, "UPDATE reservasi_buku SET status='dibatalkan', id_eksemplar=NULL, diproses_oleh=?, catatan_petugas=?, tanggal_diproses=NOW() WHERE id_reservasi=?");
        mysqli_stmt_bind_param($update, 'isi', $userId, $note, $reservationId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        create_notification($koneksi, $memberId, 'Reservasi dilepas', 'Reservasi buku "' . $reservation['judul'] . '" sudah dilepas oleh petugas.', '../pages/index.php?page=reservasi', 'warning');
        $_SESSION['flash_success'] = 'Reservasi dilepas dan eksemplar kembali tersedia.';
    } elseif ($action === 'proses') {
        if ($status !== 'disetujui' || !$copyId) throw new RuntimeException('Permintaan harus disetujui dan memiliki eksemplar sebelum diproses.');
        $copyLock = mysqli_prepare($koneksi, 'SELECT status FROM eksemplar_buku WHERE id_eksemplar=? FOR UPDATE');
        mysqli_stmt_bind_param($copyLock, 'i', $copyId);
        mysqli_stmt_execute($copyLock);
        $copy = mysqli_fetch_assoc(mysqli_stmt_get_result($copyLock));
        mysqli_stmt_close($copyLock);
        if (!$copy || $copy['status'] !== 'direservasi') throw new RuntimeException('Eksemplar yang ditahan tidak tersedia.');
        $durationResult = mysqli_query($koneksi, 'SELECT masa_pinjam_hari FROM pengaturan_perpustakaan WHERE id_pengaturan=1');
        $durationRow = $durationResult ? mysqli_fetch_assoc($durationResult) : null;
        $duration = max(1, (int)($durationRow['masa_pinjam_hari'] ?? 7));
        $today = date('Y-m-d');
        $dueDate = date('Y-m-d', strtotime('+' . $duration . ' days'));
        $insertLoan = mysqli_prepare($koneksi, "INSERT INTO peminjaman (id_user, id_buku, id_eksemplar, tanggal_peminjaman, tanggal_pengembalian, status_peminjaman, id_reservasi) VALUES (?, ?, ?, ?, ?, 'dipinjam', ?)");
        mysqli_stmt_bind_param($insertLoan, 'iiissi', $memberId, $bookId, $copyId, $today, $dueDate, $reservationId);
        mysqli_stmt_execute($insertLoan);
        mysqli_stmt_close($insertLoan);
        $updateCopy = mysqli_prepare($koneksi, "UPDATE eksemplar_buku SET status='dipinjam' WHERE id_eksemplar=? AND status='direservasi'");
        mysqli_stmt_bind_param($updateCopy, 'i', $copyId);
        mysqli_stmt_execute($updateCopy);
        if (mysqli_stmt_affected_rows($updateCopy) !== 1) throw new RuntimeException('Eksemplar gagal dialihkan ke status dipinjam.');
        mysqli_stmt_close($updateCopy);
        $update = mysqli_prepare($koneksi, "UPDATE reservasi_buku SET status='dipinjam', diproses_oleh=?, catatan_petugas=?, tanggal_diproses=NOW() WHERE id_reservasi=?");
        mysqli_stmt_bind_param($update, 'isi', $userId, $note, $reservationId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        create_notification($koneksi, $memberId, 'Buku siap dipinjam', 'Buku "' . $reservation['judul'] . '" sudah dicatat sebagai peminjaman. Batas pengembalian: ' . date('d-m-Y', strtotime($dueDate)) . '.', '../pages/index.php?page=peminjaman', 'success');
        $_SESSION['flash_success'] = 'Permintaan berhasil diproses. Barcode eksemplar terhubung ke transaksi.';
    } else {
        throw new RuntimeException('Aksi tidak dikenal.');
    }
    mysqli_commit($koneksi);
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    $_SESSION['flash_error'] = $error->getMessage();
}
header('Location: ../index.php?page=reservasi'); exit;
