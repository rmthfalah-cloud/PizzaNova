<?php
/**
 * Halaman masuk untuk staf PizzaNova.
 *
 * Area publik (menu, pemesanan mandiri, pelacakan) tidak memerlukan login.
 * Login hanya dibutuhkan untuk membuka pengelolaan cabang, pegawai, dapur,
 * pengantaran, persediaan, dan pelaporan.
 */
require_once __DIR__ . '/lib/auth.php';

if (sudah_masuk()) {
    header('Location: staf/index.php');
    exit;
}

$galat = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $galat = coba_masuk($pdo, $_POST['username'] ?? '', $_POST['sandi'] ?? '');
    if ($galat === null) {
        $a = akun_aktif();
        set_pesan('sukses', "Selamat datang, {$a['nama']}. Anda masuk sebagai {$a['jabatan']}.");
        header('Location: staf/index.php');
        exit;
    }
}

$judul = 'Masuk Staf';
$basis = '.';
require __DIR__ . '/layout/header.php';
?>

<div class="kotak-masuk">
  <div class="kartu">
    <div class="kepala-masuk">
      <?= svg_pizza(52) ?>
      <h1 style="font-size:1.3rem">Masuk Staf</h1>
    </div>
    <p class="keterangan" style="margin-bottom:14px">
      Masukkan username pegawai dan kata sandi Anda.
    </p>

    <?php if ($galat): ?>
      <div class="pesan gagal"><?= e($galat) ?></div>
    <?php endif; ?>

    <form method="post">
      <div class="bidang" style="margin-bottom:11px">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required autofocus
               value="<?= e($_POST['username'] ?? '') ?>" placeholder="contoh: andi">
      </div>
      <div class="bidang" style="margin-bottom:15px">
        <label for="sandi">Kata sandi</label>
        <input type="password" id="sandi" name="sandi" required>
      </div>
      <button class="tombol tombol-utama" type="submit" style="width:100%">Masuk</button>
    </form>
  </div>

  <div class="kartu">
    <h3>Akun contoh untuk pengujian</h3>
    <p class="petunjuk" style="margin-top:0">
      Seluruh akun contoh memakai kata sandi <code>pizzanova</code>.
      Tiap jabatan melihat menu yang berbeda.
    </p>
    <div class="tabel-bungkus" style="border:none">
      <table>
        <thead><tr><th>Username</th><th>Jabatan</th><th>Yang bisa dibuka</th></tr></thead>
        <tbody>
          <tr><td><code>rina</code></td><td>Manajer</td><td>Seluruh modul</td></tr>
          <tr><td><code>andi</code></td><td>Kasir</td><td>Pesanan, pembayaran, pelanggan, reservasi, meja</td></tr>
          <tr><td><code>agus</code></td><td>Koki</td><td>Penyiapan, resep, stok</td></tr>
          <tr><td><code>budi</code></td><td>Kurir</td><td>Antaran miliknya</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
