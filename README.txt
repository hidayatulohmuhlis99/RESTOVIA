RESTOVIA - SISTEM MANAJEMEN RESTORAN

INSTALASI (XAMPP):
1. Ekstrak folder RESTOVIA ke C:\xampp\htdocs\ sehingga menjadi C:\xampp\htdocs\RESTOVIA.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka http://localhost/phpmyadmin
4. Pilih menu Import, pilih file Database/restovia_db.sql, lalu klik Import.
5. Buka http://localhost/RESTOVIA/ atau http://localhost/restovia/.

LOGIN AWAL:
Username: admin
Password: admin123

FITUR:
- Login dan logout admin.
- Dashboard ringkasan jumlah menu, pelanggan, pesanan dan pendapatan pesanan selesai.
- CRUD data menu (makanan, minuman, dessert).
- CRUD data pelanggan.
- Membuat pesanan satu item, mengurangi stok otomatis, dan mengubah status pesanan.

KONFIGURASI DATABASE:
Edit config.php jika username/password MySQL berbeda dari bawaan XAMPP (root tanpa password).

Catatan: template AdminLTE dan aset CSS/JS diambil dari paket SIAKAD yang diberikan; data dan fungsi aplikasi disesuaikan untuk restoran RESTOVIA.

AKUN & ROLE:
- admin: semua fitur + halaman Data User (tambah/hapus admin dan kasir).
- kasir: kelola menu, pelanggan, pesanan.
- pelanggan: daftar sendiri lewat tombol 'Daftar' di halaman login, lihat menu, buat dan lihat pesanan miliknya.
