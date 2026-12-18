# Perpustakaan Kecil

Aplikasi perpustakaan digital berbasis PHP Native dan MySQL. Antarmuka menggunakan Bootstrap 5 / Material Dashboard dengan tema Pixel Comfy.

## Fitur

- Login dan registrasi anggota dengan peran `admin`, `petugas`, dan `peminjam`.
- Pengelolaan buku, kategori, pencarian katalog, favorit, dan ulasan.
- Stok fisik per judul yang dihitung dari data eksemplar.
- ID eksemplar dan barcode unik untuk setiap salinan buku fisik.
- Pengajuan peminjaman, persetujuan petugas, penahanan eksemplar, dan pencatatan pengembalian.
- Denda keterlambatan otomatis saat pengembalian, dengan tarif harian yang dapat diatur.
- Riwayat denda, pencatatan pembayaran manual, dan pembebasan denda oleh petugas.
- Koleksi e-book PDF dan EPUB dengan penyimpanan file terpisah dari database dan akses melalui sesi login.
- Notifikasi anggota dan petugas serta laporan peminjaman.

## Kebutuhan server

- PHP 7.4 atau lebih baru.
- MySQL 8.0 atau lebih baru.
- Ekstensi `mysqli` (dengan `mysqlnd` untuk `mysqli_stmt_get_result`) dan `fileinfo`.
- Apache/Laragon/XAMPP; folder `uploads` memakai aturan `.htaccess` untuk menolak akses file langsung.
- Untuk unggah e-book 25 MB, sesuaikan `upload_max_filesize` dan `post_max_size` di `php.ini` ke nilai yang sesuai.

## Instalasi

1. Salin folder project ke document root, misalnya `C:/laragon/www/UAS-BASISDATA`.
2. Buat database bernama `perpustakaan`.
3. Untuk database baru, impor **satu kali** file `database/perpustakaan.sql` yang sudah berisi seluruh struktur dan fitur.
4. Untuk database lama yang telah memakai versi pembaruan sebelumnya, backup terlebih dahulu, lalu impor berurutan:
   - `database/migrasi_fitur_lanjutan.sql`
   - `database/migrasi_prioritas_tinggi.sql`
5. Atur host, username, password, dan nama database di `config/koneksi.php`.
6. Pastikan folder `uploads/ebooks` dapat ditulis oleh PHP tetapi tidak dapat diakses langsung dari web.
7. Buka `http://localhost/UAS-BASISDATA/` dan masuk dengan akun yang sudah terdaftar.

**Penting:** Jangan menjalankan migrasi yang sama dua kali. Jangan impor file migrasi terpisah jika sudah memakai `database/perpustakaan.sql` untuk instalasi baru.

## Alur penggunaan

### Anggota

1. Jelajahi katalog, simpan buku favorit, atau buka menu E-book.
2. Ajukan peminjaman buku fisik.
3. Tunggu persetujuan petugas. Setelah disetujui, satu barcode eksemplar akan ditahan.
4. Setelah buku diserahkan, transaksi aktif tampil di menu Peminjaman.
5. Pantau estimasi keterlambatan dan tagihan melalui menu Denda.

### Admin / petugas

1. Tambahkan buku dan jumlah eksemplar awal; sistem membuat barcode otomatis.
2. Kelola barcode, status tersedia/rusak/hilang, dan penambahan salinan melalui menu Eksemplar & Barcode.
3. Setujui atau tolak permintaan. Saat buku benar-benar diserahkan, pilih Proses jadi pinjaman.
4. Saat buku kembali, pilih kondisi baik, rusak, atau hilang. Denda keterlambatan dibuat otomatis bila terlambat.
5. Catat pembayaran manual dengan tombol Tandai lunas, atau bebaskan denda sesuai kebijakan perpustakaan.
6. Atur tarif denda per hari melalui halaman Denda.
7. Unggah atau hapus file PDF/EPUB dari halaman E-book.

Detail migrasi, aturan perhitungan denda, penyimpanan file, serta pengujian ada di `PANDUAN_FITUR_LANJUTAN.md`.
