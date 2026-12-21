<?php
/**
 * Dasbor staf. Isinya menyesuaikan jabatan pengguna yang sedang masuk.
 */
require_once __DIR__ . '/../lib/auth.php';

if (!sudah_masuk()) {
    set_pesan('gagal', 'Silakan masuk terlebih dahulu.');
    header('Location: ../masuk.php');
    exit;
}

$akun    = akun_aktif();
$cabang  = $akun['id_cabang'];
$jabatan = $akun['jabatan'];

/* Angka ringkas. Manajer melihat seluruh cabang, jabatan lain hanya cabangnya. */
$semua = ($jabatan === 'Manajer');
$fCab  = $semua ? '' : ' AND p.id_cabang = :cb';
$par   = $semua ? [] : [':cb' => $cabang];

$q = $pdo->prepare("
    SELECT COUNT(*) FILTER (WHERE p.status IN ('Diterima','Diproses'))  AS antre,
           COUNT(*) FILTER (WHERE p.status = 'Siap')                    AS siap,
           COUNT(*) FILTER (WHERE p.status = 'Diantar')                 AS diantar,
           COUNT(*) FILTER (WHERE DATE(p.waktu_pesan) = CURRENT_DATE)   AS hari_ini
    FROM PESANAN p WHERE TRUE {$fCab}");
$q->execute($par);
$angka = $q->fetch();

/* Pesanan terbaru yang masih berjalan. */
$qp = $pdo->prepare("
    SELECT p.id_pesanan, p.waktu_pesan, p.status, p.tipe_pesanan,
           c.nama_cabang, pl.nama AS nama_pelanggan,
           (SELECT COALESCE(SUM(d.jumlah * d.harga_satuan), 0)
              FROM DETAIL_PESANAN d WHERE d.id_pesanan = p.id_pesanan) AS total
    FROM PESANAN p
    JOIN CABANG c          ON c.id_cabang    = p.id_cabang
    LEFT JOIN PELANGGAN pl ON pl.id_pelanggan = p.id_pelanggan
    WHERE p.status IN ('Diterima','Diproses','Siap','Diantar') {$fCab}
    ORDER BY p.waktu_pesan DESC LIMIT 8");
$qp->execute($par);
$berjalan = $qp->fetchAll();

/* Peringatan stok menipis, hanya untuk yang berhak membuka modul stok. */
$stokTipis = [];
if (boleh('stok')) {
    $qs = $pdo->prepare("
        SELECT s.id_cabang, b.nama_bahan, s.jumlah_stok, s.stok_minimum, b.satuan
        FROM STOK s JOIN BAHAN b ON b.id_bahan = s.id_bahan
        WHERE s.jumlah_stok <= s.stok_minimum"
        . ($semua ? '' : ' AND s.id_cabang = :cb') . "
        ORDER BY s.jumlah_stok ASC LIMIT 6");
    $qs->execute($semua ? [] : [':cb' => $cabang]);
    $stokTipis = $qs->fetchAll();
}

$judul = 'Dasbor';
$basis = '..';
require __DIR__ . '/../layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Selamat datang, <?= e(explode(' ', $akun['nama'])[0]) ?></h1>
    <p class="keterangan">
      Masuk sebagai <b><?= e($jabatan) ?></b> di <?= e($akun['nama_cabang']) ?>.
      <?= $semua
            ? 'Sebagai manajer, angka di bawah mencakup seluruh cabang.'
            : 'Angka di bawah hanya untuk cabang Anda.' ?>
    </p>
  </div>
</div>

<div class="kisi-4">
  <div class="angka-besar"><div class="n"><?= (int) $angka['antre'] ?></div><div class="l">pesanan antre</div></div>
  <div class="angka-besar"><div class="n"><?= (int) $angka['siap'] ?></div><div class="l">siap diambil</div></div>
  <div class="angka-besar"><div class="n"><?= (int) $angka['diantar'] ?></div><div class="l">sedang diantar</div></div>
  <div class="angka-besar"><div class="n"><?= (int) $angka['hari_ini'] ?></div><div class="l">masuk hari ini</div></div>
</div>

<?php if ($stokTipis): ?>
  <div class="kartu">
    <h3>Bahan yang perlu diisi ulang</h3>
    <div class="tabel-bungkus" style="border:none">
      <table>
        <thead><tr><th>Cabang</th><th>Bahan</th>
          <th class="angka-kanan">Sisa</th><th class="angka-kanan">Minimum</th></tr></thead>
        <tbody>
        <?php foreach ($stokTipis as $s): ?>
          <tr>
            <td><?= e($s['id_cabang']) ?></td>
            <td><?= e($s['nama_bahan']) ?></td>
            <td class="angka-kanan"><?= e(rtrim(rtrim($s['jumlah_stok'], '0'), '.')) ?> <?= e($s['satuan']) ?></td>
            <td class="angka-kanan"><?= e(rtrim(rtrim($s['stok_minimum'], '0'), '.')) ?> <?= e($s['satuan']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php if (boleh('pesanan') || boleh('dapur') || boleh('antaran')): ?>
  <h2>Pesanan yang sedang berjalan</h2>
  <div class="tabel-bungkus">
    <table>
      <thead><tr>
        <th>Nomor</th><th>Waktu</th><th>Cabang</th><th>Pelanggan</th>
        <th>Tipe</th><th>Status</th><th class="angka-kanan">Total</th><th>Aksi</th>
      </tr></thead>
      <tbody>
      <?php if (!$berjalan): ?>
        <tr><td colspan="8" class="kosong">Tidak ada pesanan yang sedang berjalan.</td></tr>
      <?php endif; ?>
      <?php foreach ($berjalan as $b): ?>
        <tr>
          <td><b><?= e($b['id_pesanan']) ?></b></td>
          <td><?= e(waktu($b['waktu_pesan'])) ?></td>
          <td><?= e($b['nama_cabang']) ?></td>
          <td><?= e($b['nama_pelanggan'] ?? 'anonim') ?></td>
          <td><?= e($b['tipe_pesanan']) ?></td>
          <td><span class="lencana l-<?= e(strtolower($b['status'])) ?>"><?= e($b['status']) ?></span></td>
          <td class="angka-kanan"><?= rupiah($b['total']) ?></td>
          <td class="aksi-sel">
            <?php if (boleh('pesanan')): ?>
              <a class="tombol kecil" href="pesanan/detail.php?id=<?= urlencode($b['id_pesanan']) ?>">Detail</a>
            <?php elseif (boleh('dapur')): ?>
              <a class="tombol kecil" href="dapur.php">Dapur</a>
            <?php elseif (boleh('antaran')): ?>
              <a class="tombol kecil" href="antaran.php">Antaran</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<div class="kartu" style="margin-top:16px">
  <h3>Hak akses jabatan <?= e($jabatan) ?></h3>
  <p class="keterangan" style="margin-bottom:0">
    Modul yang dapat Anda buka: <?= e(implode(', ', AKSES_PERAN[$jabatan])) ?>.
  </p>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
