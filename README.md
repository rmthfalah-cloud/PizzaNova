# PizzaNova 

Aplikasi web sederhana untuk mengelola data pemesanan PizzaNova. Aplikasi dibuat menggunakan **PHP**, **PostgreSQL**, dan **CSS**, dengan fitur CRUD (Create, Read, Update, Delete) pada data pesanan.
## Isi Folder dan Fungsi File

```text
pizzanova-web/
│
├── config/
│   └── db.php                 -> konfigurasi koneksi PostgreSQL dan fungsi pembantu aplikasi
│
├── layout/
│   ├── header.php             -> bagian atas halaman, navigasi, dan notifikasi
│   └── footer.php             -> bagian bawah halaman dan penutup struktur HTML
│
├── assets/
│   └── style.css              -> mengatur tampilan, warna, tata letak, tabel, tombol, dan formulir
│
├── pesanan/
│   ├── index.php              -> menampilkan daftar pesanan, pencarian, dan filter status
│   ├── detail.php             -> menampilkan informasi lengkap dan rincian item suatu pesanan
│   ├── create.php             -> formulir untuk menambahkan pesanan beserta item menu
│   ├── edit.php               -> formulir untuk mengubah informasi dan item pesanan
│   └── delete.php             -> memproses penghapusan data pesanan
│
├── pizzanova.sql              -> file dump SQL untuk basis data PizzaNova
├── index.php                  -> halaman beranda berisi ringkasan data dan navigasi aplikasi
└── README.md                  -> dokumentasi proyek dan panduan menjalankan aplikasi
```

## Fungsi Utama Aplikasi

- **Beranda:** menampilkan ringkasan jumlah pesanan, menu aktif, cabang, dan pesanan yang sedang berjalan.
- **Daftar pesanan:** menampilkan data pesanan serta menyediakan pencarian dan filter berdasarkan status.
- **Detail pesanan:** menampilkan informasi pesanan dan daftar menu yang dipesan.
- **Tambah pesanan:** mencatat pesanan baru, termasuk cabang, kasir, pelanggan, tipe pesanan, dan item menu.
- **Ubah pesanan:** memperbarui status, catatan, pelanggan, serta item dalam pesanan.
- **Hapus pesanan:** menghapus data pesanan yang dipilih.

## Cara Menjalankan Aplikasi

### 1. Persiapan

Pastikan perangkat sudah memiliki:
- PHP dengan ekstensi **PDO PostgreSQL (pdo_pgsql)**.
- PostgreSQL.
- Web server, misalnya Apache dari XAMPP, atau server bawaan PHP.

### 2. Menyiapkan folder aplikasi

Salin folder `pizzanova-web` ke direktori web server, misalnya:

```text
C:\xampp\htdocs\
```

### 3. Menyiapkan basis data

1. Buat basis data PostgreSQL dengan nama `pizzanova`.
2. Import atau jalankan file `pizzanova.sql` ke basis data tersebut menggunakan aplikasi pengelola PostgreSQL, misalnya DBeaver atau pgAdmin.

### 4. Mengatur koneksi basis data

Buka file `config/db.php`, kemudian sesuaikan konfigurasi berikut dengan pengaturan PostgreSQL di komputer masing-masing:

```php
$DB_HOST = 'localhost';
$DB_PORT = '5432';
$DB_NAME = 'pizzanova';
$DB_USER = 'postgres';
$DB_PASS = 'password_postgresql_anda';
```

### 5. Membuka aplikasi

Jalankan Apache melalui XAMPP, kemudian buka alamat berikut pada browser:

```text
http://localhost/pizzanova-web/
```

Jika menggunakan server bawaan PHP, buka terminal pada folder `pizzanova-web`, jalankan:

```bash
php -S localhost:8000
```

Kemudian akses `http://localhost:8000` melalui browser.
