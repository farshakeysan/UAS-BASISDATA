# Panduan Fitur Lanjutan — Perpustakaan Kecil

Pembaruan ini menambahkan tiga kemampuan prioritas tinggi ke versi yang sudah memiliki katalog, permintaan peminjaman, favorit, dan notifikasi.

## 1. Denda keterlambatan

- Tarif awal: **Rp1.000 per hari**. Admin/petugas dapat menggantinya melalui **Denda → Simpan tarif**.
- Selama buku masih dipinjam dan melewati tanggal batas kembali, anggota melihat nilai estimasi pada halaman Denda.
- Tagihan resmi dibuat ketika petugas mencatat pengembalian. Rumusnya: `hari terlambat × tarif per hari`.
- Jika buku dikembalikan tepat waktu atau lebih awal, tidak ada tagihan keterlambatan.
- Pembayaran saat ini dicatat secara manual oleh petugas. Petugas menekan **Tandai lunas** setelah menerima pembayaran, atau **Bebaskan** bila tagihan ditiadakan sesuai kebijakan perpustakaan.
- Tarif disimpan sebagai snapshot pada setiap tagihan; perubahan tarif tidak mengubah tagihan lama.
- Sistem ini hanya menghitung denda keterlambatan. Denda kerusakan atau kehilangan belum ditetapkan karena nominalnya harus mengikuti kebijakan perpustakaan.

## 2. E-book PDF dan EPUB

- Admin/petugas dapat mengunggah file PDF atau EPUB maksimal 25 MB melalui menu **E-book**.
- File fisik disimpan di `uploads/ebooks/` dengan nama acak. Database hanya menyimpan nama asli, format, ukuran, dan metadata file.
- Folder `uploads` memiliki `.htaccess` yang menolak akses langsung. File disajikan melalui `pages/ebook/serve.php` setelah pengguna login.
- PDF dibuka di tab browser. EPUB diunduh karena dukungan pembaca EPUB di browser berbeda-beda.
- Hanya unggah dokumen yang memang dimiliki perpustakaan atau diizinkan untuk didistribusikan.
- Jika server memakai Nginx, aturan `.htaccess` tidak berlaku; pengelola server harus menambahkan aturan deny untuk `/uploads/`.

## 3. Eksemplar fisik dan barcode

- Setiap salinan buku fisik mempunyai satu baris di `eksemplar_buku` dan kode unik seperti `BK00012-0003`.
- Saat menambahkan buku, jumlah eksemplar awal membuat barcode otomatis. Salinan tambahan dikelola dari **Eksemplar & Barcode**.
- Status salinan: `tersedia`, `direservasi`, `dipinjam`, `rusak`, dan `hilang`.
- Persetujuan reservasi menahan satu eksemplar spesifik. Saat proses penyerahan, eksemplar itu berubah menjadi `dipinjam` dan dihubungkan ke transaksi.
- Saat pengembalian, kondisi `baik` membuat eksemplar tersedia lagi; kondisi `rusak` atau `hilang` membuatnya tidak tersedia.
- Halaman inventaris merender barcode Code 128 untuk dicetak. Pemindaian perangkat barcode fisik dapat mengisi kode tersebut pada sistem POS/komputer, tetapi input hasil pemindaian belum dibuat sebagai alur khusus.
- Kolom `buku.stok` tetap ada untuk kompatibilitas; nilainya disinkronkan dari jumlah baris eksemplar.

## 4. Database dan migrasi

### Database baru

Impor satu file: `database/perpustakaan.sql`. File ini berisi skema awal, migrasi fitur sebelumnya, dan migrasi fitur prioritas tinggi.

### Database lama yang sudah menjalankan pembaruan sebelumnya

1. Backup database melalui phpMyAdmin.
2. Pastikan migrasi `database/migrasi_fitur_lanjutan.sql` sudah dijalankan pada versi sebelumnya.
3. Jalankan `database/migrasi_prioritas_tinggi.sql` satu kali.
4. Buka menu Eksemplar & Barcode dan cocokkan jumlah eksemplar dengan inventaris fisik sebenarnya. Migrasi membuat jumlah minimal untuk menyambungkan peminjaman aktif dan reservasi yang sudah disetujui, sedangkan angka stok lama bisa saja hanya nilai default.
5. Sesuaikan tarif denda melalui halaman Denda.

Migrasi prioritas tinggi menggunakan Common Table Expression rekursif dan fungsi `ROW_NUMBER()`, sehingga membutuhkan MySQL 8.0+. Dokumentasi MySQL menjelaskan `WITH` dapat digunakan bersama `INSERT ... SELECT`, dan fungsi CTE rekursif tersedia pada MySQL 8.0. <https://dev.mysql.com/doc/refman/8.0/en/with.html>

### Tabel/kolom yang ditambahkan

| Nama | Fungsi |
|---|---|
| `pengaturan_perpustakaan` | Tarif denda per hari dan durasi pinjam default |
| `eksemplar_buku` | Identitas/barcode dan status setiap salinan fisik |
| `denda` | Tagihan keterlambatan per transaksi peminjaman |
| `file_buku` | Metadata file digital PDF/EPUB |
| `peminjaman.id_eksemplar` | Menghubungkan transaksi ke salinan fisik |
| `reservasi_buku.id_eksemplar` | Mengunci salinan tertentu ketika reservasi disetujui |

## 5. Pemeriksaan sebelum digunakan

- [ ] Backup database sebelum migrasi.
- [ ] Impor migrasi sesuai urutan dan hanya satu kali.
- [ ] Periksa jumlah eksemplar setiap judul dan koreksi inventarisnya.
- [ ] Uji tambah buku dengan 2–3 salinan dan pastikan barcode berbeda.
- [ ] Uji reservasi: setujui, pastikan satu salinan tertahan, proses jadi peminjaman, lalu kembalikan.
- [ ] Uji pengembalian terlambat pada database salinan, pastikan jumlah hari dan denda sesuai tarif yang ditetapkan.
- [ ] Uji pembayaran manual dan pembebasan denda.
- [ ] Unggah satu PDF dan satu EPUB, lalu pastikan file hanya terbuka setelah login.
- [ ] Pastikan file dalam `uploads/ebooks` tidak dapat diakses melalui URL langsung.

## Batas pengujian

Di lingkungan pembuatan paket tidak tersedia server MySQL dan ekstensi PHP `mysqli`, sehingga transaksi dan migrasi belum dapat dijalankan terhadap database langsung. Semua file PHP sudah diperiksa dengan `php -l`; pengujian fungsional SQL perlu dilakukan di Laragon/XAMPP dengan backup atau database uji sebelum dipakai di produksi.
