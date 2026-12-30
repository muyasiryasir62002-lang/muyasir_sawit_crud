MUYASIR SAWIT — VERSI CRUD SEDERHANA
Sistem Informasi Manajemen Perkebunan Kelapa Sawit
Proyek Final Pemrograman Web 2

TEKNOLOGI
PHP 8+, MySQL/MariaDB, HTML, CSS, XAMPP.
Satu database: muyasir_sawit_crud
Satu tabel: data_sawit
Satu halaman website: index.php (koneksi, form, proses CRUD, dan daftar data).
File database.sql hanya untuk mengimpor struktur database dan contoh data.

CARA MENJALANKAN
1. Ekstrak ZIP, salin folder muyasir_sawit_crud ke C:\xampp\htdocs\
2. Buka XAMPP Control Panel, jalankan Apache dan MySQL.
3. Buka http://localhost/phpmyadmin
4. Klik Import, pilih database.sql dalam folder proyek, lalu klik Import/Go.
5. Buka http://localhost/muyasir_sawit_crud/
6. Jika MySQL Anda memakai password root, sesuaikan koneksi pada awal index.php.

CARA PENGUJIAN CRUD
- Create: isi nama pemilik, kebun, blok, tanggal dan berat panen. Klik Tambah Data.
- Read: lihat catatan baru dalam tabel di bawah form.
- Update: klik Edit pada catatan, ubah data, lalu klik Simpan Perubahan.
- Delete: klik Hapus dan konfirmasi. Catatan hilang dari tabel.
- Penjualan: isi tanggal jual, pembeli, berat dijual dan harga/kg untuk hasil panen
  yang sudah dijual. Semua boleh kosong untuk panen yang belum dijual.
- Pastikan berat jual tidak melebihi panen dan tanggal jual tidak mendahului panen.
- Jumlah penjualan = berat dijual x harga per kg; dihitung tanpa kolom tambahan.
- Uji kondisi daftar kosong, input tidak lengkap, dan pembatalan hapus.

PERUBAHAN DARI PROYEK AWAL
Lima tabel (pemilik, kebun, blok, panen, penjualan) digabung menjadi satu
catatan sederhana. Satu baris mencatat satu panen dan maksimum satu penjualan.
Dua contoh catatan proyek awal disertakan. Kolom pelengkap seperti alamat,
nomor HP, luas, lokasi, tahun tanam, varietas, jumlah pohon, jumlah janjang,
dan kualitas tidak diikutkan agar form lebih sederhana.
Database lama muyasir_sawit tidak diubah; versi ini memakai nama baru.
Aplikasi untuk demonstrasi lokal dan belum memiliki login. Jangan publikasi
ke internet tanpa autentikasi, pengaturan server, dan keamanan tambahan.
