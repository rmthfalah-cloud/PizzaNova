<?php
/**
 * Bagian atas setiap halaman: pembuka HTML, navigasi, dan kotak pesan.
 * Dipanggil dengan require_once dari setiap halaman.
 *
 * Variabel $judul boleh diisi sebelum file ini dipanggil.
 */
$judul = $judul ?? 'PizzaNova';
$basis = $basis ?? '.';   // path relatif menuju folder akar aplikasi
$pesan = ambil_pesan();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - PizzaNova</title>
<link rel="stylesheet" href="<?= e($basis) ?>/assets/style.css">
</head>
<body>

<header class="topbar">
  <div class="wrap topbar-isi">
    <a class="merek" href="<?= e($basis) ?>/index.php">
      <span class="merek-tanda">PN</span>
      <span>PizzaNova</span>
    </a>
    <nav class="nav">
      <a href="<?= e($basis) ?>/index.php">Beranda</a>
      <a href="<?= e($basis) ?>/pesanan/index.php">Daftar Pesanan</a>
      <a class="tombol tombol-utama" href="<?= e($basis) ?>/pesanan/create.php">+ Tambah Pesanan</a>
    </nav>
  </div>
</header>

<main class="wrap isi">

<?php if ($pesan): ?>
  <div class="pesan pesan-<?= e($pesan['tipe']) ?>">
    <?= e($pesan['isi']) ?>
  </div>
<?php endif; ?>
