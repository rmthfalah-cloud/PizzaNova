<?php
/**
 * READ — rincian satu pesanan.
 *
 * Halaman ini menampilkan seluruh tabel yang tersangkut pada satu pesanan:
 * PESANAN, salah satu dari DINE_IN/TAKEAWAY/DELIVERY, DETAIL_PESANAN,
 * PEMBAYARAN, dan PENYIAPAN. Satu pesanan menyentuh tujuh tabel sekaligus.
 */
require_once __DIR__ . '/../../lib/auth.php';
wajib_akses('pesanan', '../..');

$id = trim((string) ($_GET['id'] ?? ''));
if ($id === '') {
    set_pesan('gagal', 'Nomor pesanan tidak diberikan.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.*, c.nama_cabang, c.no_telp AS telp_cabang,
           pl.nama AS nama_pelanggan, pl.no_hp AS hp_pelanggan, pl.poin_loyalti,
           pg.nama AS nama_kasir
    FROM PESANAN p
    JOIN CABANG c          ON c.id_cabang     = p.id_cabang
    JOIN PEGAWAI pg        ON pg.id_pegawai   = p.id_kasir
    LEFT JOIN PELANGGAN pl ON pl.id_pelanggan = p.id_pelanggan
    WHERE p.id_pesanan = :id");
$stmt->execute([':id' => $id]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    set_pesan('gagal', "Pesanan {$id} tidak ditemukan.");
    header('Location: index.php');
    exit;
}

$si = $pdo->prepare("
    SELECT dp.no_item, dp.jumlah, dp.ukuran, dp.harga_satuan, dp.catatan,
           m.nama_menu, m.kategori
    FROM DETAIL_PESANAN dp JOIN MENU m ON m.id_menu = dp.id_menu
    WHERE dp.id_pesanan = :id ORDER BY dp.no_item");
$si->execute([':id' => $id]);
$item = $si->fetchAll();

$sb = $pdo->prepare("SELECT * FROM PEMBAYARAN WHERE id_pesanan = :id ORDER BY no_bayar");
$sb->execute([':id' => $id]);
$bayar = $sb->fetchAll();

$sp = $pdo->prepare("
    SELECT py.waktu_mulai, py.waktu_selesai, pg.nama, k.spesialisasi, k.level
    FROM PENYIAPAN py
    JOIN PEGAWAI pg ON pg.id_pegawai = py.id_pegawai
    JOIN KOKI    k  ON k.id_pegawai  = py.id_pegawai
    WHERE py.id_pesanan = :id ORDER BY py.waktu_mulai");
$sp->execute([':id' => $id]);
$penyiapan = $sp->fetchAll();

/* Rincian khusus kanal, dibaca dari tabel subclass yang sesuai. */
$ekstra = null;
if ($pesanan['tipe_pesanan'] === 'Dine-in') {
    $q = $pdo->prepare("SELECT d.jumlah_tamu, d.no_meja, d.id_reservasi,
                               mj.area, mj.kapasitas, mj.status AS status_meja
                        FROM DINE_IN d
                        JOIN MEJA mj ON mj.id_cabang = d.id_cabang AND mj.no_meja = d.no_meja
                        WHERE d.id_pesanan = :id");
} elseif ($pesanan['tipe_pesanan'] === 'Takeaway') {
    $q = $pdo->prepare("SELECT waktu_ambil FROM TAKEAWAY WHERE id_pesanan = :id");
} else {
    $q = $pdo->prepare("
        SELECT d.ongkir, d.estimasi_tiba, d.waktu_berangkat, d.waktu_tiba,
               pg.nama AS nama_kurir, kr.plat_kendaraan,
               a.alamat_lengkap, a.kota, a.catatan AS catatan_alamat
        FROM DELIVERY d
        JOIN PEGAWAI pg ON pg.id_pegawai = d.id_kurir
        JOIN KURIR   kr ON kr.id_pegawai = d.id_kurir
        JOIN ALAMAT  a  ON a.id_pelanggan = d.id_pelanggan AND a.label = d.label
        WHERE d.id_pesanan = :id");
}
$q->execute([':id' => $id]);
$ekstra = $q->fetch() ?: null;

$total  = 0;
foreach ($item as $it) { $total += $it['jumlah'] * $it['harga_satuan']; }
$ongkir  = ($pesanan['tipe_pesanan'] === 'Delivery' && $ekstra) ? (float) $ekstra['ongkir'] : 0;
$dibayar = 0;
foreach ($bayar as $b) { if ($b['status'] === 'Lunas') { $dibayar += (float) $b['nominal']; } }

$judul = 'Detail Pesanan';
$basis = '../..';
require __DIR__ . '/../../layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Pesanan <?= e($id) ?></h1>
    <p class="keterangan">
      <span class="lencana l-<?= e(strtolower($pesanan['status'])) ?>"><?= e($pesanan['status']) ?></span>
      &nbsp;·&nbsp; <?= e($pesanan['tipe_pesanan']) ?>
      &nbsp;·&nbsp; <?= e(waktu($pesanan['waktu_pesan'])) ?>
    </p>
  </div>
  <div class="aksi">
    <a class="tombol" href="index.php">Kembali</a>
    <a class="tombol tombol-utama" href="edit.php?id=<?= urlencode($id) ?>">Edit</a>
  </div>
</div>

<div class="kisi-3">
  <div class="kartu">
    <h3>Cabang dan kasir</h3>
    <p class="keterangan" style="margin:0">
      <?= e($pesanan['nama_cabang']) ?><br>
      <?= e($pesanan['telp_cabang']) ?><br>
      Kasir: <?= e($pesanan['nama_kasir']) ?>
    </p>
  </div>
  <div class="kartu">
    <h3>Pelanggan</h3>
    <p class="keterangan" style="margin:0">
      <?php if ($pesanan['nama_pelanggan']): ?>
        <b><?= e($pesanan['nama_pelanggan']) ?></b><br>
        <?= e($pesanan['hp_pelanggan']) ?><br>
        <?= (int) $pesanan['poin_loyalti'] ?> poin loyalti
      <?php else: ?>
        Tanpa pelanggan terdaftar (anonim)
      <?php endif; ?>
    </p>
  </div>
  <div class="kartu">
    <h3>Rincian <?= e($pesanan['tipe_pesanan']) ?></h3>
    <p class="keterangan" style="margin:0">
      <?php if ($pesanan['tipe_pesanan'] === 'Dine-in' && $ekstra): ?>
        Meja <?= (int) $ekstra['no_meja'] ?> · <?= e($ekstra['area']) ?><br>
        <?= (int) $ekstra['jumlah_tamu'] ?> tamu dari <?= (int) $ekstra['kapasitas'] ?> kursi<br>
        Status meja: <?= e($ekstra['status_meja']) ?>
        <?= $ekstra['id_reservasi'] ? '<br>Reservasi ' . e($ekstra['id_reservasi']) : '' ?>
      <?php elseif ($pesanan['tipe_pesanan'] === 'Takeaway' && $ekstra): ?>
        Diambil <?= e(waktu($ekstra['waktu_ambil'])) ?>
      <?php elseif ($pesanan['tipe_pesanan'] === 'Delivery' && $ekstra): ?>
        <?= e($ekstra['alamat_lengkap']) ?>, <?= e($ekstra['kota']) ?><br>
        Kurir <?= e($ekstra['nama_kurir']) ?> (<?= e($ekstra['plat_kendaraan']) ?>)<br>
        Estimasi <?= e(waktu($ekstra['estimasi_tiba'], 'H:i')) ?>
        <?= $ekstra['waktu_tiba'] ? '· tiba ' . e(waktu($ekstra['waktu_tiba'], 'H:i')) : '' ?>
      <?php else: ?>
        Rincian kanal belum tercatat.
      <?php endif; ?>
    </p>
  </div>
</div>

<?php if ($pesanan['catatan']): ?>
  <div class="kartu"><h3>Catatan</h3>
    <p class="keterangan" style="margin:0"><?= e($pesanan['catatan']) ?></p></div>
<?php endif; ?>

<h2>Item pesanan</h2>
<div class="tabel-bungkus">
  <table>
    <thead><tr>
      <th>No.</th><th>Menu</th><th>Kategori</th><th>Ukuran</th>
      <th class="angka-kanan">Jumlah</th><th class="angka-kanan">Harga satuan</th>
      <th class="angka-kanan">Subtotal</th>
    </tr></thead>
    <tbody>
      <?php foreach ($item as $it): ?>
        <tr>
          <td><?= (int) $it['no_item'] ?></td>
          <td><b><?= e($it['nama_menu']) ?></b>
            <?php if ($it['catatan']): ?><br><small class="petunjuk"><?= e($it['catatan']) ?></small><?php endif; ?></td>
          <td><?= e($it['kategori']) ?></td>
          <td><?= e($it['ukuran']) ?></td>
          <td class="angka-kanan"><?= (int) $it['jumlah'] ?></td>
          <td class="angka-kanan"><?= rupiah($it['harga_satuan']) ?></td>
          <td class="angka-kanan"><?= rupiah($it['jumlah'] * $it['harga_satuan']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($ongkir > 0): ?>
        <tr><td colspan="6" class="angka-kanan">Ongkos kirim</td>
            <td class="angka-kanan"><?= rupiah($ongkir) ?></td></tr>
      <?php endif; ?>
      <tr><td colspan="6" class="angka-kanan"><b>Total tagihan</b></td>
          <td class="angka-kanan"><b><?= rupiah($total + $ongkir) ?></b></td></tr>
      <tr><td colspan="6" class="angka-kanan">Sudah dibayar</td>
          <td class="angka-kanan"><?= rupiah($dibayar) ?></td></tr>
      <tr><td colspan="6" class="angka-kanan">Sisa</td>
          <td class="angka-kanan"><?= rupiah(max(0, $total + $ongkir - $dibayar)) ?></td></tr>
    </tbody>
  </table>
</div>

<div class="kisi-2" style="margin-top:16px">
  <div class="kartu">
    <h3>Pembayaran</h3>
    <?php if (!$bayar): ?>
      <p class="petunjuk" style="margin:0">Belum ada pembayaran tercatat.</p>
    <?php else: ?>
      <table style="font-size:.85rem">
        <thead><tr><th>Ke-</th><th>Waktu</th><th>Metode</th>
          <th class="angka-kanan">Nominal</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($bayar as $b): ?>
          <tr><td><?= (int) $b['no_bayar'] ?></td>
              <td><?= e(waktu($b['waktu_bayar'])) ?></td>
              <td><?= e($b['metode']) ?></td>
              <td class="angka-kanan"><?= rupiah($b['nominal']) ?></td>
              <td><span class="lencana l-<?= e(strtolower($b['status'])) ?>"><?= e($b['status']) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <div class="kartu">
    <h3>Penyiapan di dapur</h3>
    <?php if (!$penyiapan): ?>
      <p class="petunjuk" style="margin:0">Belum ada koki yang mencatat penyiapan.</p>
    <?php else: ?>
      <table style="font-size:.85rem">
        <thead><tr><th>Koki</th><th>Spesialisasi</th><th>Mulai</th><th>Selesai</th></tr></thead>
        <tbody>
        <?php foreach ($penyiapan as $p): ?>
          <tr><td><?= e($p['nama']) ?></td>
              <td><?= e($p['spesialisasi']) ?> · <?= e($p['level']) ?></td>
              <td><?= e(waktu($p['waktu_mulai'], 'H:i')) ?></td>
              <td><?= e(waktu($p['waktu_selesai'], 'H:i')) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<p class="petunjuk" style="margin-top:14px">
  Subtotal dan total dihitung saat halaman dibuka, karena keduanya atribut turunan
  yang tidak disimpan sebagai kolom. Harga satuan di atas adalah harga pada saat
  pesanan dibuat, bukan harga hari ini (BR-09).
</p>

<?php require __DIR__ . '/../../layout/footer.php'; ?>
