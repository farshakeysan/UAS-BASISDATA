<?php
/** Helper kecil untuk fitur katalog, favorit, reservasi, dan notifikasi. */

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}


if (!function_exists('short_text')) {
    function short_text($value, int $limit = 170): string
    {
        $text = (string)($value ?? '');
        if (function_exists('mb_strimwidth')) {
            return mb_strimwidth($text, 0, $limit, '…', 'UTF-8');
        }
        $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if (is_array($characters)) {
            return count($characters) > $limit ? implode('', array_slice($characters, 0, $limit)) . '…' : $text;
        }
        return strlen($text) > $limit ? substr($text, 0, $limit) . '…' : $text;
    }
}

if (!function_exists('ensure_csrf_token')) {
    function ensure_csrf_token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token(): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $postedToken = $_POST['csrf_token'] ?? '';
        return $sessionToken !== '' && $postedToken !== '' && hash_equals($sessionToken, $postedToken);
    }
}

if (!function_exists('create_notification')) {
    function create_notification(mysqli $db, int $userId, string $title, string $message, ?string $link = null, string $type = 'info'): void
    {
        $allowedTypes = ['info', 'success', 'warning', 'danger'];
        if (!in_array($type, $allowedTypes, true)) {
            $type = 'info';
        }
        $stmt = mysqli_prepare($db, 'INSERT INTO notifikasi (id_user, judul, pesan, tautan, jenis) VALUES (?, ?, ?, ?, ?)');
        if (!$stmt) {
            throw new RuntimeException('Gagal menyiapkan notifikasi.');
        }
        mysqli_stmt_bind_param($stmt, 'issss', $userId, $title, $message, $link, $type);
        if (!mysqli_stmt_execute($stmt)) {
            throw new RuntimeException('Gagal menyimpan notifikasi.');
        }
        mysqli_stmt_close($stmt);
    }
}

if (!function_exists('available_book_copies')) {
    /** Jumlah salinan fisik yang benar-benar bisa dipinjam saat ini. */
    function available_book_copies(mysqli $db, int $bookId): int
    {
        $stmt = mysqli_prepare($db, "SELECT COUNT(*) AS total FROM eksemplar_buku WHERE id_buku = ? AND status = 'tersedia'");
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        return (int)($row['total'] ?? 0);
    }
}

if (!function_exists('sync_book_stock')) {
    /** Kolom stok tetap dipelihara untuk kompatibilitas laporan lama; sumber inventaris adalah eksemplar_buku. */
    function sync_book_stock(mysqli $db, int $bookId): void
    {
        $stmt = mysqli_prepare($db, 'UPDATE buku SET stok = (SELECT COUNT(*) FROM eksemplar_buku WHERE id_buku = ?) WHERE id_buku = ?');
        mysqli_stmt_bind_param($stmt, 'ii', $bookId, $bookId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

if (!function_exists('create_book_exemplar')) {
    /** Membuat satu eksemplar dengan barcode yang unik per judul buku. Panggil dalam transaksi dan setelah row buku dikunci. */
    function create_book_exemplar(mysqli $db, int $bookId): int
    {
        $nextStmt = mysqli_prepare($db, "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(barcode, '-', -1) AS UNSIGNED)), 0) + 1 AS next_number FROM eksemplar_buku WHERE id_buku = ?");
        mysqli_stmt_bind_param($nextStmt, 'i', $bookId);
        mysqli_stmt_execute($nextStmt);
        $next = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($nextStmt))['next_number'] ?? 1);
        mysqli_stmt_close($nextStmt);

        $barcode = sprintf('BK%05d-%04d', $bookId, $next);
        $insert = mysqli_prepare($db, "INSERT INTO eksemplar_buku (id_buku, barcode, status) VALUES (?, ?, 'tersedia')");
        mysqli_stmt_bind_param($insert, 'is', $bookId, $barcode);
        if (!mysqli_stmt_execute($insert)) {
            $message = mysqli_stmt_error($insert);
            mysqli_stmt_close($insert);
            throw new RuntimeException('Gagal membuat barcode eksemplar: ' . $message);
        }
        $id = (int)mysqli_insert_id($db);
        mysqli_stmt_close($insert);
        return $id;
    }
}

if (!function_exists('lock_available_exemplar')) {
    /** Ambil dan kunci satu eksemplar yang tersedia untuk dipinjam atau direservasi. */
    function lock_available_exemplar(mysqli $db, int $bookId): ?int
    {
        $stmt = mysqli_prepare($db, "SELECT id_eksemplar FROM eksemplar_buku WHERE id_buku = ? AND status = 'tersedia' ORDER BY id_eksemplar ASC LIMIT 1 FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        return $row ? (int)$row['id_eksemplar'] : null;
    }
}

if (!function_exists('daily_fine_rate')) {
    function daily_fine_rate(mysqli $db): float
    {
        $result = mysqli_query($db, 'SELECT tarif_denda_per_hari FROM pengaturan_perpustakaan WHERE id_pengaturan = 1 LIMIT 1');
        $row = $result ? mysqli_fetch_assoc($result) : null;
        return isset($row['tarif_denda_per_hari']) ? (float)$row['tarif_denda_per_hari'] : 1000.0;
    }
}

if (!function_exists('idr')) {
    function idr($amount): string
    {
        return 'Rp' . number_format((float)$amount, 0, ',', '.');
    }
}

if (!function_exists('redirect_to_library')) {
    function redirect_to_library(string $page = 'home'): void
    {
        $allowed = ['home', 'buku', 'favorit', 'reservasi', 'notifikasi', 'peminjaman'];
        if (!in_array($page, $allowed, true)) {
            $page = 'home';
        }
        header('Location: ../index.php?page=' . rawurlencode($page));
        exit;
    }
}
