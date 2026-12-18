<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$koneksi = mysqli_connect('localhost', 'root', '', 'perpustakaan');
if (!$koneksi) {
    error_log('Database connection failed: ' . mysqli_connect_error());
    http_response_code(500);
    exit('Koneksi database belum tersedia. Periksa pengaturan di config/koneksi.php.');
}
mysqli_set_charset($koneksi, 'utf8mb4');
