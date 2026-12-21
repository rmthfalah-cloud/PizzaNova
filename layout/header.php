<?php
/**
 * Bagian atas setiap halaman: kepala HTML, bilah navigasi, dan kotak pesan.
 *
 * Halaman pemanggil mengisi dua variabel lebih dahulu:
 *   $judul  judul halaman
 *   $basis  letak folder akar relatif terhadap halaman ('.', '..', '../..')
 *
 * Isi menu samping berubah mengikuti jabatan pengguna yang sedang masuk.
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/ilustrasi.php';

$judul = $judul ?? 'PizzaNova';
$basis = $basis ?? '.';
$akun       = akun_aktif();
$hdr_pesan  = ambil_pesan();

/** Kelompok menu staf. Tiap entri: [label, berkas, modul]. */
$menuStaf = [
    'Operasional' => [
        ['Pesanan',        'staf/pesanan/index.php', 'pesanan'],
        ['Pembayaran',     'staf/pembayaran.php',    'pembayaran'],
        ['Pelanggan',      'staf/pelanggan.php',     'pelanggan'],
        ['Alamat Antar',   'staf/alamat.php',        'pelanggan'],
        ['Reservasi',      'staf/reservasi.php',     'reservasi'],
        ['Meja',           'staf/meja.php',          'meja'],
    ],
    'Dapur' => [
        ['Penyiapan',      'staf/dapur.php',         'dapur'],
        ['Resep',          'staf/resep.php',         'resep'],
        ['Stok Bahan',     'staf/stok.php',          'stok'],
    ],
    'Pengantaran' => [
        ['Antaran Saya',   'staf/antaran.php',       'antaran'],
    ],
    'Pengelolaan' => [
        ['Cabang',         'staf/cabang.php',        'cabang'],
        ['Pegawai',        'staf/pegawai.php',       'pegawai'],
        ['Akun Pengguna',  'staf/akun.php',          'akun'],
        ['Jadwal Shift',   'staf/shift.php',         'shift'],
        ['Menu',           'staf/menu.php',          'menu'],
        ['Riwayat Harga',  'staf/harga.php',         'harga'],
        ['Bahan Baku',     'staf/bahan.php',         'bahan'],
        ['Supplier',       'staf/supplier.php',      'supplier'],
        ['Penawaran',      'staf/penawaran.php',     'penawaran'],
        ['Pembelian',      'staf/pembelian.php',     'pembelian'],
    ],
    'Laporan' => [
        ['Laporan',        'staf/laporan.php',       'laporan'],
    ],
];

$halamanIni = $_SERVER['PHP_SELF'];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> — PizzaNova</title>
<link rel="stylesheet" href="<?= e($basis) ?>/assets/style.css">
</head>
<body<?= $akun ? ' class="ada-samping"' : '' ?>>

<header class="bilah">
  <?php if ($akun): ?>
    <button class="tombol-garis" id="tombol-garis" type="button"
            aria-label="Tampilkan atau sembunyikan menu samping" aria-expanded="true">
      <span></span><span></span><span></span>
    </button>
  <?php endif; ?>
  <a class="merek" href="<?= e($basis) ?>/index.php">
    <span class="logo">PN</span> PizzaNova
  </a>

  <nav class="nav-publik">
    <a href="<?= e($basis) ?>/index.php">Beranda</a>
    <a href="<?= e($basis) ?>/menu.php">Menu</a>
    <a href="<?= e($basis) ?>/pesan.php">Pesan Sekarang</a>
    <a href="<?= e($basis) ?>/lacak.php">Lacak Pesanan</a>
  </nav>

  <div class="kanan">
    <?php if ($akun): ?>
      <span class="chip">
        <b><?= e($akun['nama']) ?></b>
        <span class="peran"><?= e($akun['jabatan']) ?></span>
        <span class="cab"><?= e($akun['nama_cabang']) ?></span>
      </span>
      <a class="tombol kecil" href="<?= e($basis) ?>/keluar.php">Keluar</a>
    <?php else: ?>
      <a class="tombol tombol-utama kecil" href="<?= e($basis) ?>/masuk.php">Masuk Staf</a>
    <?php endif; ?>
  </div>
</header>
<div class="pita pita-merah"></div>

<div class="badan">

<?php if ($akun): ?>
  <aside class="samping">
    <a class="item <?= str_ends_with($halamanIni, '/staf/index.php') ? 'aktif' : '' ?>"
       href="<?= e($basis) ?>/staf/index.php">Dasbor</a>
    <?php /* Nama variabel di sini sengaja diberi awalan hdr_, karena berkas ini
             disisipkan ke dalam lingkup variabel halaman pemanggil. Nama yang
             umum seperti $daftar akan menimpa variabel halaman tersebut. */ ?>
    <?php foreach ($menuStaf as $hdr_grup => $hdr_daftar):
        $hdr_terlihat = array_filter($hdr_daftar, fn($hdr_m) => boleh($hdr_m[2]));
        if (!$hdr_terlihat) { continue; } ?>
      <div class="grup"><?= e($hdr_grup) ?></div>
      <?php foreach ($hdr_terlihat as $hdr_m):
          $hdr_aktif = str_ends_with($halamanIni, '/' . $hdr_m[1]) ? ' aktif' : ''; ?>
        <a class="item<?= $hdr_aktif ?>" href="<?= e($basis) ?>/<?= e($hdr_m[1]) ?>"><?= e($hdr_m[0]) ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </aside>
<?php endif; ?>

<main class="isi">

<?php if ($hdr_pesan): ?>
  <div class="pesan <?= e($hdr_pesan['jenis']) ?>"><?= e($hdr_pesan['teks']) ?></div>
<?php endif; ?>
