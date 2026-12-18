# Panduan Pembaruan Perpustakaan Kecil

Project ini sudah mencakup fitur dasar dan fitur lanjutan. Untuk daftar fitur terbaru, urutan migrasi database, cara mengelola denda, e-book PDF/EPUB, serta barcode eksemplar, baca **[PANDUAN_FITUR_LANJUTAN.md](PANDUAN_FITUR_LANJUTAN.md)**.

Untuk database baru, impor `database/perpustakaan.sql` satu kali. Untuk database lama yang sudah memakai pembaruan sebelumnya, jalankan `database/migrasi_prioritas_tinggi.sql` setelah `database/migrasi_fitur_lanjutan.sql`. Selalu backup database terlebih dahulu.
