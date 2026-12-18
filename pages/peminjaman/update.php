<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['level'] ?? '', ['admin', 'petugas'], true) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    http_response_code(403); exit('Permintaan tidak diizinkan.');
}
$loanId = filter_input(INPUT_POST, 'id_peminjaman', FILTER_VALIDATE_INT);
$dueDate = $_POST['tanggal_pengembalian'] ?? '';
$statusNew = $_POST['status_peminjaman'] ?? 'dipinjam';
$returnCondition = $_POST['kondisi_kembali'] ?? 'baik';
if (!$loanId || !in_array($statusNew, ['dipinjam', 'dikembalikan'], true)) {
    $_SESSION['flash_error'] = 'Data peminjaman tidak valid.';
    header('Location: ../index.php?page=peminjaman'); exit;
}
try {
    $due = DateTimeImmutable::createFromFormat('Y-m-d', $dueDate);
    if (!$due) throw new RuntimeException('Tanggal pengembalian tidak valid.');
    mysqli_begin_transaction($koneksi);
    $stmt = mysqli_prepare($koneksi, 'SELECT p.*, b.judul FROM peminjaman p JOIN buku b ON b.id_buku=p.id_buku WHERE p.id_peminjaman = ? FOR UPDATE');
    mysqli_stmt_bind_param($stmt, 'i', $loanId);
    mysqli_stmt_execute($stmt);
    $loan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$loan) throw new RuntimeException('Data peminjaman tidak ditemukan.');
    $startDate = !empty($loan['tanggal_peminjaman']) ? DateTimeImmutable::createFromFormat('Y-m-d', $loan['tanggal_peminjaman']) : false;
    if ($startDate && $due < $startDate) throw new RuntimeException('Batas pengembalian tidak boleh sebelum tanggal peminjaman.');

    if ($loan['status_peminjaman'] === 'dikembalikan') {
        throw new RuntimeException('Peminjaman yang sudah selesai tidak dapat dibuka kembali. Buat transaksi baru untuk peminjaman berikutnya.');
    }

    if ($statusNew === 'dipinjam') {
        $updateDue = mysqli_prepare($koneksi, "UPDATE peminjaman SET tanggal_pengembalian=? WHERE id_peminjaman=? AND status_peminjaman='dipinjam'");
        mysqli_stmt_bind_param($updateDue, 'si', $dueDate, $loanId);
        mysqli_stmt_execute($updateDue);
        mysqli_stmt_close($updateDue);
        $_SESSION['flash_success'] = 'Batas pengembalian berhasil diperbarui.';
    } else {
        if (!in_array($returnCondition, ['baik','rusak','hilang'], true)) throw new RuntimeException('Kondisi buku saat kembali tidak valid.');
        $today = date('Y-m-d');
        $copyStatus = ['baik' => 'tersedia', 'rusak' => 'rusak', 'hilang' => 'hilang'][$returnCondition];
        if (!empty($loan['id_eksemplar'])) {
            $copyLock = mysqli_prepare($koneksi, 'SELECT status FROM eksemplar_buku WHERE id_eksemplar=? FOR UPDATE');
            mysqli_stmt_bind_param($copyLock, 'i', $loan['id_eksemplar']);
            mysqli_stmt_execute($copyLock);
            $copy = mysqli_fetch_assoc(mysqli_stmt_get_result($copyLock));
            mysqli_stmt_close($copyLock);
            if (!$copy || $copy['status'] !== 'dipinjam') throw new RuntimeException('Status eksemplar tidak sesuai dengan transaksi peminjaman.');
            $updateCopy = mysqli_prepare($koneksi, 'UPDATE eksemplar_buku SET status=? WHERE id_eksemplar=?');
            mysqli_stmt_bind_param($updateCopy, 'si', $copyStatus, $loan['id_eksemplar']);
            mysqli_stmt_execute($updateCopy);
            mysqli_stmt_close($updateCopy);
        }

        $update = mysqli_prepare($koneksi, "UPDATE peminjaman SET tanggal_pengembalian=?, status_peminjaman='dikembalikan', tanggal_dikembalikan=? WHERE id_peminjaman=?");
        mysqli_stmt_bind_param($update, 'ssi', $dueDate, $today, $loanId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);

        if (!empty($loan['id_reservasi'])) {
            $reservationStatus = 'selesai';
            $updateReservation = mysqli_prepare($koneksi, 'UPDATE reservasi_buku SET status=? WHERE id_reservasi=?');
            mysqli_stmt_bind_param($updateReservation, 'si', $reservationStatus, $loan['id_reservasi']);
            mysqli_stmt_execute($updateReservation);
            mysqli_stmt_close($updateReservation);
        }

        $dueObject = new DateTimeImmutable($dueDate);
        $returnObject = new DateTimeImmutable($today);
        $lateDays = $returnObject > $dueObject ? (int)$dueObject->diff($returnObject)->days : 0;
        $fineAmount = 0.0;
        if ($lateDays > 0) {
            $rate = daily_fine_rate($koneksi);
            $fineAmount = $lateDays * $rate;
            $insertFine = mysqli_prepare($koneksi, "INSERT INTO denda (id_peminjaman, id_user, hari_terlambat, tarif_per_hari, total_denda, status) VALUES (?, ?, ?, ?, ?, 'belum_bayar')");
            $memberId = (int)$loan['id_user'];
            mysqli_stmt_bind_param($insertFine, 'iiidd', $loanId, $memberId, $lateDays, $rate, $fineAmount);
            mysqli_stmt_execute($insertFine);
            mysqli_stmt_close($insertFine);
        }
        $copyMessage = $returnCondition === 'baik' ? 'Kondisi buku baik.' : ($returnCondition === 'rusak' ? 'Buku ditandai rusak dan tidak tersedia untuk dipinjam.' : 'Buku ditandai hilang dan dikeluarkan dari ketersediaan.');
        $fineMessage = $lateDays > 0 ? ' Denda keterlambatan ' . idr($fineAmount) . ' (' . $lateDays . ' hari) tercatat.' : ' Tidak ada denda keterlambatan.';
        create_notification($koneksi, (int)$loan['id_user'], 'Pengembalian buku dicatat', 'Buku "' . $loan['judul'] . '" sudah diproses. ' . $copyMessage . $fineMessage, '../pages/index.php?page=denda', $lateDays > 0 ? 'warning' : 'success');
        $_SESSION['flash_success'] = $lateDays > 0 ? 'Buku dikembalikan. Denda ' . idr($fineAmount) . ' untuk ' . $lateDays . ' hari keterlambatan berhasil dibuat.' : 'Buku berhasil dikembalikan tanpa denda.';
    }
    mysqli_commit($koneksi);
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    $_SESSION['flash_error'] = $error->getMessage();
}
header('Location: ../index.php?page=peminjaman'); exit;
