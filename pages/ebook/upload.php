<?php
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/library_helpers.php';
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['level'] ?? '', ['admin','petugas'], true) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    http_response_code(403); exit('Permintaan tidak diizinkan.');
}
$bookId = filter_input(INPUT_POST, 'id_buku', FILTER_VALIDATE_INT);
$file = $_FILES['file_ebook'] ?? null;
try {
    if (!$bookId || !$file || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Pilih buku dan file yang valid.');
    if ((int)$file['size'] < 1 || (int)$file['size'] > 25 * 1024 * 1024) throw new RuntimeException('Ukuran file harus maksimal 25 MB.');
    $originalName = basename((string)$file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($extension, ['pdf','epub'], true)) throw new RuntimeException('Format yang diizinkan hanya PDF dan EPUB.');
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) finfo_close($finfo);
    $header = file_get_contents($file['tmp_name'], false, null, 0, 8);
    if ($extension === 'pdf' && ($mime !== 'application/pdf' || strpos((string)$header, '%PDF-') !== 0)) throw new RuntimeException('File PDF tidak valid.');
    if ($extension === 'epub' && (strpos((string)$header, 'PK') !== 0 || !in_array($mime, ['application/epub+zip','application/zip','application/octet-stream'], true))) throw new RuntimeException('File EPUB tidak valid.');
    $bookCheck = mysqli_prepare($koneksi, 'SELECT id_buku FROM buku WHERE id_buku=?');
    mysqli_stmt_bind_param($bookCheck, 'i', $bookId);
    mysqli_stmt_execute($bookCheck);
    $bookExists = mysqli_fetch_assoc(mysqli_stmt_get_result($bookCheck));
    mysqli_stmt_close($bookCheck);
    if (!$bookExists) throw new RuntimeException('Buku tidak ditemukan.');
    $directory = __DIR__ . '/../../uploads/ebooks';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) throw new RuntimeException('Folder penyimpanan e-book tidak dapat dibuat.');
    $storedName = bin2hex(random_bytes(20)) . '.' . $extension;
    $target = $directory . '/' . $storedName;
    if (!move_uploaded_file($file['tmp_name'], $target)) throw new RuntimeException('File gagal dipindahkan ke penyimpanan.');
    $format = $extension;
    $safeMime = $extension === 'pdf' ? 'application/pdf' : 'application/epub+zip';
    $uploader = (int)$_SESSION['user']['id_user'];
    $stmt = mysqli_prepare($koneksi, 'INSERT INTO file_buku (id_buku, nama_asli, nama_file, format, mime_type, ukuran_bytes, diunggah_oleh) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $size = (int)$file['size'];
    mysqli_stmt_bind_param($stmt, 'issssii', $bookId, $originalName, $storedName, $format, $safeMime, $size, $uploader);
    if (!mysqli_stmt_execute($stmt)) { @unlink($target); throw new RuntimeException('Data file gagal disimpan ke database.'); }
    mysqli_stmt_close($stmt);
    $_SESSION['flash_success'] = 'E-book berhasil diunggah.';
} catch (Throwable $error) {
    $_SESSION['flash_error'] = $error->getMessage();
}
header('Location: ../index.php?page=ebook'); exit;
