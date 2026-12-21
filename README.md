# Aplikasi Web PizzaNova — Fase 5
**Kelompok 8 · Paralel Praktikum 7**

Penyempurnaan aplikasi Fase 4. Dulu aplikasinya hanya menyentuh proses pemesanan dan delapan tabel. Sekarang seluruh **32 tabel** dipakai, dengan area publik yang terbuka tanpa login dan area staf yang menyesuaikan jabatan pengguna.

## 1. Yang Berubah dari Fase 4

| Hal | Fase 4 | Fase 5 |
|---|---|---|
| Cakupan | Hanya pemesanan, 8 tabel | Seluruh operasional, 32 tabel |
| Akses | Semua halaman terbuka | Publik terbuka, area staf wajib masuk |
| Hak akses | Tidak ada | Empat peran mengikuti `PEGAWAI.jabatan` |
| Nama pelanggan | Dipilih dari dropdown | Diketik bebas, pelanggan baru tersimpan otomatis |
| Pengelolaan cabang | Tidak ada | Cabang, pegawai, shift, meja, menu, harga, bahan, resep, stok, supplier, pembelian |
| Dapur dan kurir | Tidak ada | Papan dapur untuk koki, daftar antaran untuk kurir |
| Laporan | Tidak ada | Enam laporan yang menjawab mission objectives Fase 1 |

## 2. Rancangan Basis Data

**31 tabel hasil Fase 3 tidak diubah sama sekali.** Satu tabel baru ditambahkan khusus untuk kebutuhan autentikasi aplikasi:

```sql
CREATE TABLE AKUN_PENGGUNA (
    username       VARCHAR(30)  NOT NULL,
    id_pegawai     CHAR(5)      NOT NULL,
    kata_sandi     VARCHAR(255) NOT NULL,
    status_aktif   BOOLEAN      NOT NULL DEFAULT TRUE,
    terakhir_masuk TIMESTAMP,
    PRIMARY KEY (username),
    FOREIGN KEY (id_pegawai) REFERENCES PEGAWAI(id_pegawai) ON DELETE CASCADE,
    CONSTRAINT uq_akun_pegawai   UNIQUE (id_pegawai),
    CONSTRAINT chk_akun_username CHECK (username ~ '^[a-z0-9_.]{3,30}$')
);
```

Dua hal yang patut disebut saat presentasi:

- Relasi PEGAWAI–AKUN_PENGGUNA adalah **satu ke satu**, ditegakkan dengan `UNIQUE` pada `id_pegawai`. Polanya sama persis dengan CABANG–MANAJER di Fase 3: foreign key saja hanya menjamin satu ke banyak.
- Jabatan **tidak** disalin ke tabel akun. Hak akses dibaca langsung dari `PEGAWAI.jabatan`, kolom yang sejak Fase 1 berperan sebagai diskriminator subclass PEGAWAI. Jadi pembagian peran di aplikasi ini adalah penerapan langsung dari hierarki superclass–subclass pada rancangan konseptual.

Kata sandi disimpan sebagai hash bcrypt lewat `password_hash()`, bukan teks terbuka.

## 3. Peta Modul dan Tabel

| Modul | Tabel yang dipakai | Akses |
|---|---|---|
| Katalog menu | MENU, PIZZA, MINUMAN, PAKET, PAKET_ITEM, RIWAYAT_HARGA | Publik membaca, Manajer mengelola |
| Pesanan | PESANAN, DETAIL_PESANAN, DINE_IN, TAKEAWAY, DELIVERY | Publik membuat, Kasir mengelola |
| Pembayaran | PEMBAYARAN | Kasir |
| Penyiapan dapur | PENYIAPAN, KOKI | Koki |
| Pengantaran | DELIVERY, KURIR, ALAMAT | Kurir |
| Pelanggan | PELANGGAN, ALAMAT | Kasir |
| Reservasi dan meja | RESERVASI, RESERVASI_MEJA, MEJA | Kasir |
| Pegawai | PEGAWAI, MANAJER, KASIR, KOKI, KURIR, JADWAL_SHIFT | Manajer |
| Akun pengguna | AKUN_PENGGUNA | Manajer |
| Cabang | CABANG | Manajer |
| Persediaan | BAHAN, RESEP, STOK | Koki membaca, Manajer mengelola |
| Pengadaan | SUPPLIER, PENAWARAN, PEMBELIAN | Manajer |

Seluruh 32 tabel terpakai, tidak ada yang menganggur.

## 4. Pembagian Hak Akses

| Jabatan | Modul yang dapat dibuka |
|---|---|
| **Manajer** | Seluruh modul, termasuk akun pengguna dan laporan, dan datanya mencakup seluruh cabang |
| **Kasir** | Pesanan, pembayaran, pelanggan, alamat, reservasi, meja — terbatas cabangnya sendiri |
| **Koki** | Papan dapur, resep, stok |
| **Kurir** | Hanya antaran yang ditugaskan kepadanya |

Penjagaannya ada di `lib/auth.php` pada fungsi `wajib_akses()`, yang dipanggil di baris paling atas setiap halaman staf. Pengguna yang belum masuk dialihkan ke halaman login; yang sudah masuk tetapi tidak berhak dikembalikan ke dasbor dengan pesan penolakan.

## 5. Akses Publik

Tanpa login, pengunjung dapat:

1. Melihat beranda dan daftar cabang
2. Melihat katalog menu beserta harga yang berlaku hari ini
3. Membuat pesanan sendiri lewat halaman **Pesan Sekarang**
4. Melacak pesanannya lewat **Lacak Pesanan** dengan memasukkan nomor pesanan

Daftar seluruh pesanan sengaja **tidak** dibuka untuk umum, karena memuat nama dan nomor HP pelanggan lain. Daftar lengkap hanya dapat dilihat staf setelah masuk.

Pesanan yang masuk dari web publik tetap dicatat atas nama kasir yang bertugas di cabang tersebut, karena kolom `PESANAN.id_kasir` bersifat `NOT NULL`.

## 6. Nama Pelanggan Diketik Bebas

Ini salah satu revisi dari hasil presentasi Fase 4. Dulu kasir hanya bisa memilih pelanggan dari dropdown.

Sekarang nama diketik langsung pada kolom teks. Daftar pelanggan lama tetap muncul sebagai saran lewat elemen `<datalist>`, tetapi nama yang belum pernah ada tetap boleh dimasukkan.

**Nomor HP yang menentukan apakah pelanggannya lama atau baru**, bukan namanya. Alasannya ada di rancangan: kolom `PELANGGAN.no_hp` bersifat `UNIQUE NOT NULL`. Jadi:

- Nomor HP sudah terdaftar → pesanan dilekatkan ke pelanggan yang sudah ada
- Nomor HP belum ada → baris baru dibuat di tabel PELANGGAN

Karena itulah nomor HP wajib diisi bila nama diisi. Dua pelanggan bernama sama tetap terbedakan, dan poin loyaltinya tidak terpecah ke dua baris.

Logikanya ada di fungsi `pelanggan_cari_atau_buat()` pada `config/db.php`.

## 6a. Username Terpisah dari Nama Pegawai

Nama pegawai ada di tabel `PEGAWAI`, username untuk masuk ada di `AKUN_PENGGUNA`. Mengubah nama seseorang **tidak** otomatis mengubah usernamenya, dan itu disengaja: username adalah identitas akun, bukan identitas orangnya. Kalau ikut berubah diam-diam, yang bersangkutan mendadak tidak bisa masuk tanpa tahu sebabnya.

Pada form **Pegawai** ada centang *Samakan username dengan nama depan*. Bila dicentang dan nama pegawai diubah, usernamenya ikut diperbarui mengikuti nama depan yang baru, dan perubahannya disebut terang-terangan di pesan hasil, bukan diam-diam. Bila nama depan itu sudah dipakai akun lain, ditambahkan angka: `dinda`, `dinda2`, dan seterusnya. Lepas centangnya bila username lamanya ingin dipertahankan.

Penggantian username secara manual dilakukan di halaman **Akun Pengguna**, yang hanya dapat dibuka manajer. Di halaman itu manajer dapat mengganti username, mengatur ulang kata sandi, menonaktifkan akun tanpa menghapus pegawainya, membuat akun untuk pegawai baru, dan menghapus akun.

Tiga penjagaan yang dipasang:

- Username yang sudah dipakai akun lain ditolak, karena `username` adalah primary key
- Satu pegawai hanya boleh punya satu akun, dijaga `UNIQUE (id_pegawai)`
- Manajer tidak dapat menonaktifkan atau menghapus akun yang sedang ia pakai sendiri

Bila manajer mengganti usernamenya sendiri, sesinya ikut disesuaikan sehingga tidak perlu keluar lalu masuk lagi.

## 7. Aturan Bisnis yang Ditegakkan

| Kode | Aturan | Cara penegakan |
|---|---|---|
| BR-03 | Status pesanan hanya enam nilai yang sah | Dropdown terbatas, pemeriksaan server, dan CHECK di basis data |
| BR-05 | Pesanan Delivery wajib terhubung ke pelanggan terdaftar | Validasi server menolak simpan bila nama atau nomor HP kosong |
| BR-07 | Setiap pesanan memuat minimal satu item | Validasi server dan JavaScript, serta penggunaan transaksi |
| BR-09 | Harga satuan dibekukan saat pesanan dibuat | Harga disalin dari RIWAYAT_HARGA ke DETAIL_PESANAN, bukan dibaca ulang |
| BR-10 | Ukuran hanya S, M, L, atau STD | Dropdown terbatas dan CHECK |
| — | Pegawai tidak boleh mengawasi dirinya sendiri | Validasi server dan CHECK pada kolom id_atasan |
| — | Specialization PEGAWAI dan MENU disjoint dan total | Baris subclass ditulis otomatis dalam satu transaksi |
| — | Meja yang sedang dipakai berstatus Terisi | Diperbarui saat pesanan dine-in dibuat, dilepas saat selesai atau dihapus |

## 8. Struktur Folder

```
pizzanova-web/
  config/db.php              koneksi PDO, daftar nilai sah, fungsi pembantu
  lib/auth.php               login, logout, peta hak akses, penjaga halaman
  lib/crud.php               kerangka CRUD bersama untuk tabel master
  layout/header.php          navigasi yang berubah mengikuti jabatan
  layout/footer.php
  assets/style.css

  index.php                  beranda publik
  menu.php                   katalog menu publik
  pesan.php                  pemesanan mandiri tanpa login
  lacak.php                  pelacakan pesanan tanpa login
  masuk.php  keluar.php      autentikasi staf

  staf/index.php             dasbor, isinya menyesuaikan jabatan
  staf/pesanan/              index, detail, create, edit, delete
  staf/pembayaran.php        pencatatan pembayaran, mendukung split bill
  staf/dapur.php             papan dapur untuk koki
  staf/antaran.php           daftar pengantaran untuk kurir
  staf/akun.php              pengelolaan username dan kata sandi
  staf/laporan.php           enam laporan manajerial
  staf/*.php                 empat belas modul pengelolaan data master
```

### Tentang `lib/crud.php`

Empat belas modul pengelolaan data berbentuk sama: daftar, form tambah, form ubah, tombol hapus. Daripada menyalin kode yang sama empat belas kali, polanya dikumpulkan di satu berkas, sedangkan tiap modul cukup menuliskan definisi tabelnya sendiri.

Yang tetap eksplisit di setiap modul: nama tabel, daftar kolom, query daftar, dan aturan validasinya. Jadi SQL tiap modul tetap bisa ditunjuk dan dijelaskan satu per satu.

Nama tabel dan nama kolom berasal dari definisi yang ditulis pemrogram, bukan dari masukan pengguna. Seluruh **nilai** tetap dikirim lewat prepared statement.

## 9. Cara Menjalankan

### 9.1 Menyiapkan basis data

1. Buka pgAdmin, buat basis data baru bernama `pizzanova`
2. Klik kanan basis data tersebut, pilih **Query Tool**
3. Buka berkas `pizzanova_fase5.sql`, lalu jalankan (F5)
4. Periksa hasilnya: `SELECT COUNT(*) FROM pesanan;` harus menghasilkan **15**

Berkas tersebut memuat 32 tabel, indeks, data contoh, dan dua puluh akun pengguna.

### 9.2 Menyesuaikan koneksi

Buka `config/db.php`, ubah baris password sesuai PostgreSQL di komputer Anda:

```php
$DB_PASS = getenv('PGPASSWORD') ?: 'postgres';
```

### 9.3 Menjalankan aplikasi

Buka terminal di dalam folder `pizzanova-web`, lalu:

```
php -S localhost:8000
```

Buka `http://localhost:8000` di peramban. Bila memakai XAMPP dan perintah `php` belum dikenali, gunakan alamat lengkapnya:

```
C:\xampp\php\php.exe -S localhost:8000
```

Pastikan ekstensi `pdo_pgsql` sudah aktif di `php.ini`.

## 10. Akun untuk Pengujian

Seluruh akun contoh memakai kata sandi **`pizzanova`**.

| Username | Nama | Jabatan | Cabang |
|---|---|---|---|
| `rina` | Rina Hapsari | Manajer | Bogor Kota |
| `andi` | Andi Saputra | Kasir | Bogor Kota |
| `agus` | Agus Firmansyah | Koki | Bogor Kota |
| `budi` | Budi Santoso | Kurir | Bogor Kota |

Setiap pegawai punya akunnya sendiri, dengan username berupa nama depan huruf kecil. Daftar lengkapnya ada di halaman Pegawai.

## 11. Alur Demonstrasi yang Disarankan

Urutan ini menunjukkan seluruh sistem bekerja sebagai satu rangkaian:

1. **Tanpa login** — buka katalog menu, lalu buat pesanan Delivery dengan mengetik nama pelanggan baru. Catat nomor pesanannya.
2. **Lacak pesanan** — masukkan nomor tadi, perlihatkan statusnya masih Diterima.
3. **Masuk sebagai `agus` (Koki)** — buka papan dapur, tekan Mulai siapkan lalu Tandai selesai. Status berubah menjadi Siap.
4. **Masuk sebagai `budi` (Kurir)** — buka Antaran Saya, tekan Berangkat lalu Tandai tiba. Status berubah menjadi Selesai.
5. **Masuk sebagai `andi` (Kasir)** — catat pembayarannya, lalu perlihatkan bahwa menu Pegawai dan Laporan tidak muncul di sisi kiri.
6. **Masuk sebagai `rina` (Manajer)** — buka Laporan, tunjukkan tabel Pemakaian Bahan Baku dan tabel Bukti Harga Dibekukan.
7. **Kembali ke Lacak Pesanan tanpa login** — nomor yang sama sekarang berstatus Selesai.

Langkah terakhir memperlihatkan bahwa publik dan staf benar-benar membaca basis data yang sama.

## 12. Catatan Teknis

- Baris subclass diperbarui dengan `INSERT ... ON CONFLICT DO UPDATE`, bukan dihapus lalu disisipkan ulang. Alasannya KASIR diacu PESANAN, KOKI diacu PENYIAPAN, dan KURIR diacu DELIVERY dengan `ON DELETE RESTRICT`, sedangkan menghapus PAKET akan ikut menghapus isinya di PAKET_ITEM lewat `ON DELETE CASCADE`.
- Mengubah jabatan pegawai yang sudah punya riwayat ditolak dengan pesan yang menjelaskan sebabnya, bukan galat mentah dari basis data.
- `layout/header.php` memberi awalan `hdr_` pada variabelnya, karena berkas itu disisipkan ke dalam lingkup variabel halaman pemanggil.
- Seluruh query memakai **prepared statement** melalui PDO. Tidak ada query yang disusun dengan menyambung string.
- `PDO::ATTR_EMULATE_PREPARES` disetel `false`, sehingga prepared statement benar-benar dijalankan PostgreSQL, bukan ditiru PHP.
- Seluruh keluaran dilewatkan fungsi `e()` yang memanggil `htmlspecialchars`, sehingga aman dari XSS.
- Operasi yang menyentuh lebih dari satu tabel dibungkus **transaksi**: pembuatan pesanan, perubahan pesanan, penyimpanan pegawai beserta subclass-nya, dan pencatatan dapur.
- Kata sandi disimpan sebagai hash bcrypt dan diverifikasi dengan `password_verify()`.
- `session_regenerate_id(true)` dipanggil setiap kali login berhasil, untuk mencegah session fixation.

## 13. Pengembangan Selanjutnya

- Pengurangan stok bahan otomatis berdasarkan resep setiap kali pesanan selesai
- Penugasan kurir berdasarkan kedekatan alamat, bukan urutan kode pegawai
- Penambahan poin loyalti otomatis saat pembayaran lunas
