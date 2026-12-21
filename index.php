<?php
/**
 * Beranda publik. Dapat dibuka siapa saja tanpa login.
 */
require_once __DIR__ . '/lib/auth.php';

$angka = $pdo->query("
    SELECT (SELECT COUNT(*) FROM CABANG)                               AS cabang,
           (SELECT COUNT(*) FROM MENU WHERE status_aktif = TRUE)       AS menu,
           (SELECT COUNT(*) FROM PESANAN)                             AS pesanan,
           (SELECT COUNT(*) FROM PESANAN
             WHERE status IN ('Diterima','Diproses','Siap','Diantar')) AS berjalan
")->fetch();

$cabang = $pdo->query("
    SELECT c.id_cabang, c.nama_cabang, c.jalan, c.kota, c.no_telp,
           c.jam_buka, c.jam_tutup,
           p.nama AS nama_manajer,
           (SELECT COUNT(*) FROM MEJA m WHERE m.id_cabang = c.id_cabang) AS jml_meja
    FROM CABANG c
    LEFT JOIN PEGAWAI p ON p.id_pegawai = c.id_manajer
    ORDER BY c.id_cabang
")->fetchAll();

$judul = 'Beranda';
$basis = '.';
require __DIR__ . '/layout/header.php';
?>

<div class="sambutan">
  <h1>Welcome to PizzaNova!</h1>
  <p>
    Pesan untuk makan di tempat, dibungkus, atau diantar ke alamat Anda.
    We are happy to serve you, enjoy your order. ^^
  </p>
  <div class="aksi">
    <a class="tombol" href="menu.php">Lihat menu</a>
    <a class="tombol" href="pesan.php">Pesan sekarang</a>
    <a class="tombol" href="lacak.php">Lacak pesanan</a>
  </div>
  <div class="gambar"><?= svg_pizza(210) ?></div>
</div>

<div class="kisi-4">
  <div class="angka-besar"><div class="n"><?= (int) $angka['cabang'] ?></div><div class="l">cabang</div>
    <div class="hias"><?= svg_paket(74) ?></div></div>
  <div class="angka-besar"><div class="n"><?= (int) $angka['menu'] ?></div><div class="l">menu aktif</div>
    <div class="hias"><?= svg_slice(74) ?></div></div>
  <div class="angka-besar"><div class="n"><?= (int) $angka['pesanan'] ?></div><div class="l">pesanan tercatat</div>
    <div class="hias"><?= svg_pizza(74) ?></div></div>
  <div class="angka-besar"><div class="n"><?= (int) $angka['berjalan'] ?></div><div class="l">sedang berjalan</div>
    <div class="hias"><?= svg_minuman(74) ?></div></div>
</div>

<h2>Cabang kami</h2>
<div class="kisi-2">
  <?php foreach ($cabang as $c): ?>
    <div class="kartu">
      <h3><?= e($c['nama_cabang']) ?></h3>
      <p class="keterangan" style="margin-bottom:6px">
        <?= e($c['jalan']) ?>, <?= e($c['kota']) ?>
      </p>
      <p class="petunjuk" style="margin:0">
        Buka <?= e(substr($c['jam_buka'], 0, 5)) ?>–<?= e(substr($c['jam_tutup'], 0, 5)) ?>
        &nbsp;·&nbsp; <?= (int) $c['jml_meja'] ?> meja
        &nbsp;·&nbsp; <?= e($c['no_telp']) ?><br>
        Manajer: <?= e($c['nama_manajer'] ?? 'belum ditetapkan') ?>
      </p>
    </div>
  <?php endforeach; ?>
</div>

<?php if (!sudah_masuk()): ?>
  <div class="kartu">
    <h3>Anda pegawai PizzaNova?</h3>
    <p class="keterangan" style="margin-bottom:11px">
      Masuk untuk mengelola pesanan, dapur, pengantaran, persediaan, pegawai,
      dan laporan. 
    </p>
    <a class="tombol tombol-utama" href="masuk.php">Masuk sebagai staf</a>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
