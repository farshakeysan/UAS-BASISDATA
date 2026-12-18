<?php
require_once __DIR__ . '/../../config/koneksi.php';
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    exit('Silakan masuk terlebih dahulu.');
}
$fileId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$fileId) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}
$stmt = mysqli_prepare($koneksi, 'SELECT nama_file, nama_asli, format, mime_type, ukuran_bytes FROM file_buku WHERE id_file_buku=?');
mysqli_stmt_bind_param($stmt, 'i', $fileId);
mysqli_stmt_execute($stmt);
$file = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if (!$file || !preg_match('/^[a-f0-9]{40}\.(pdf|epub)$/', $file['nama_file'])) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}
$base = realpath(__DIR__ . '/../../uploads/ebooks');
$path = $base ? realpath($base . DIRECTORY_SEPARATOR . $file['nama_file']) : false;
if (!$base || !$path || strpos($path, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}
$mime = $file['format'] === 'pdf' ? 'application/pdf' : 'application/epub+zip';
$disposition = $file['format'] === 'pdf' ? 'inline' : 'attachment';
$downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', $file['nama_asli']);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . $disposition . '; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
readfile($path);
exit;
