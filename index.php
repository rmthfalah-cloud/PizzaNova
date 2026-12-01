<?php
/**
 * Halaman utama aplikasi: menu dan ringkasan singkat isi basis data.
 */
require_once __DIR__ . '/config/db.php';

// Ringkasan angka untuk ditampilkan di beranda.
$jumlahPesanan  = (int) $pdo->query("SELECT COUNT(*) FROM PESANAN")->fetchColumn();
$jumlahMenu     = (int) $pdo->query("SELECT COUNT(*) FROM MENU WHERE status_aktif = TRUE")->fetchColumn();
$jumlahCabang   = (int) $pdo->query("SELECT COUNT(*) FROM CABANG")->fetchColumn();
$pesananBerjalan = (int) $pdo->query(
    "SELECT COUNT(*) FROM PESANAN WHERE status IN ('Diterima','Diproses','Siap','Diantar')"
)->fetchColumn();

$judul = 'Beranda';
$basis = '.';
require_once __DIR__ . '/layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Manajemen Pesanan PizzaNova</h1>
    <p class="keterangan">
      Aplikasi buat etmin pengelola pesanan PizzaNova.
    </p>
  </div>
</div>

<div class="kisi">
  <div class="kartu">
    <div class="angka"><?= $jumlahPesanan ?></div>
    <div class="angka-label">pesanan tercatat</div>
  </div>
  <div class="kartu">
    <div class="angka"><?= $pesananBerjalan ?></div>
    <div class="angka-label">pesanan sedang berjalan</div>
  </div>
  <div class="kartu">
    <div class="angka"><?= $jumlahMenu ?></div>
    <div class="angka-label">menu aktif di <?= $jumlahCabang ?> cabang</div>
  </div>
</div>

<div class="kisi-2">
  <div class="kartu">
    <h2>Lihat pesanan aktif dan buat pesanan baru</h2>
    <p>
      Untuk melihat daftar pesanan klik tombol dibawah ok
    </p>
    <p>
      Jangan lupa catat tiap pesanan yang masuk yh
    </p>
    <a class="tombol tombol-utama" href="pesanan/index.php">Buka Daftar Pesanan</a>
  </div>

  <div class="kartu">
    <h2>Edit dan hapus pesanan</h2>
    <p>Jangan lupa update status pesanan yang sudah masuk</p>
    <p>Hapus pesanan yang gak jadi juga</p>
  </div>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
