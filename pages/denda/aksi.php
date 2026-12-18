<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['level'] ?? '', ['admin','petugas'], true) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) { http_response_code(403); exit('Permintaan tidak diizinkan.'); }
$action = $_POST['aksi'] ?? '';
try {
    mysqli_begin_transaction($koneksi);
    if ($action === 'atur_tarif') {
        $rate = filter_input(INPUT_POST, 'tarif_per_hari', FILTER_VALIDATE_FLOAT);
        $duration = filter_input(INPUT_POST, 'masa_pinjam_hari', FILTER_VALIDATE_INT);
        if ($rate === false || $rate === null || $rate < 0 || $rate > 1000000) throw new RuntimeException('Tarif denda harus antara Rp0 dan Rp1.000.000 per hari.');
        if ($duration === false || $duration === null || $duration < 1 || $duration > 90) throw new RuntimeException('Lama pinjam default harus antara 1–90 hari.');
        $stmt = mysqli_prepare($koneksi, 'UPDATE pengaturan_perpustakaan SET tarif_denda_per_hari=?, masa_pinjam_hari=? WHERE id_pengaturan=1');
        mysqli_stmt_bind_param($stmt, 'di', $rate, $duration);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['flash_success'] = 'Tarif denda berhasil diperbarui.';
    } elseif (in_array($action, ['lunas','bebaskan'], true)) {
        $fineId = filter_input(INPUT_POST, 'id_denda', FILTER_VALIDATE_INT);
        if (!$fineId) throw new RuntimeException('Data denda tidak valid.');
        $stmt = mysqli_prepare($koneksi, 'SELECT id_user, status, total_denda FROM denda WHERE id_denda=? FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $fineId);
        mysqli_stmt_execute($stmt);
        $fine = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$fine || $fine['status'] !== 'belum_bayar') throw new RuntimeException('Denda tidak ditemukan atau sudah diselesaikan.');
        $newStatus = $action === 'lunas' ? 'lunas' : 'dibebaskan';
        $staffId = (int)$_SESSION['user']['id_user'];
        $paidAt = $action === 'lunas' ? date('Y-m-d H:i:s') : null;
        $note = trim($_POST['catatan'] ?? '');
        $update = mysqli_prepare($koneksi, 'UPDATE denda SET status=?, tanggal_dibayar=?, diproses_oleh=?, catatan=? WHERE id_denda=?');
        mysqli_stmt_bind_param($update, 'ssisi', $newStatus, $paidAt, $staffId, $note, $fineId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        $message = $action === 'lunas' ? 'Denda sebesar ' . idr($fine['total_denda']) . ' sudah dicatat lunas.' : 'Denda sebesar ' . idr($fine['total_denda']) . ' telah dibebaskan oleh petugas.';
        create_notification($koneksi, (int)$fine['id_user'], $action === 'lunas' ? 'Pembayaran denda diterima' : 'Denda dibebaskan', $message, '../pages/index.php?page=denda', $action === 'lunas' ? 'success' : 'info');
        $_SESSION['flash_success'] = $action === 'lunas' ? 'Denda berhasil ditandai lunas.' : 'Denda berhasil dibebaskan.';
    } else {
        throw new RuntimeException('Aksi tidak dikenal.');
    }
    mysqli_commit($koneksi);
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    $_SESSION['flash_error'] = $error->getMessage();
}
header('Location: ../index.php?page=denda'); exit;
