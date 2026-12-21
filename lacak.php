<?php
/**
 * Pelacakan pesanan oleh pengunjung, tanpa login.
 *
 * Pengunjung harus menyebutkan nomor pesanannya. Daftar seluruh pesanan
 * sengaja tidak dibuka untuk umum, karena memuat nama dan nomor HP pelanggan
 * lain. Daftar lengkap hanya dapat dilihat staf setelah masuk.
 */
require_once __DIR__ . '/lib/auth.php';

$id      = strtoupper(trim((string) ($_GET['id'] ?? '')));
$pesanan = null;
$item    = [];
$ekstra  = null;
$galat   = null;

if ($id !== '') {
    $stmt = $pdo->prepare("
        SELECT p.*, c.nama_cabang, c.no_telp AS telp_cabang,
               pl.nama AS nama_pelanggan
        FROM PESANAN p
        JOIN CABANG c          ON c.id_cabang    = p.id_cabang
        LEFT JOIN PELANGGAN pl ON pl.id_pelanggan = p.id_pelanggan
        WHERE p.id_pesanan = :id");
    $stmt->execute([':id' => $id]);
    $pesanan = $stmt->fetch() ?: null;

    if (!$pesanan) {
        $galat = "Pesanan dengan nomor {$id} tidak ditemukan. Periksa kembali nomornya.";
    } else {
        $si = $pdo->prepare("
            SELECT dp.no_item, dp.jumlah, dp.ukuran, dp.harga_satuan, dp.catatan,
                   m.nama_menu, m.kategori
            FROM DETAIL_PESANAN dp
            JOIN MENU m ON m.id_menu = dp.id_menu
            WHERE dp.id_pesanan = :id ORDER BY dp.no_item");
        $si->execute([':id' => $id]);
        $item = $si->fetchAll();

        // Rincian khusus kanal, dibaca dari tabel subclass yang sesuai.
        if ($pesanan['tipe_pesanan'] === 'Dine-in') {
            $q = $pdo->prepare("SELECT d.jumlah_tamu, d.no_meja, mj.area, mj.kapasitas
                                FROM DINE_IN d
                                JOIN MEJA mj ON mj.id_cabang = d.id_cabang AND mj.no_meja = d.no_meja
                                WHERE d.id_pesanan = :id");
        } elseif ($pesanan['tipe_pesanan'] === 'Takeaway') {
            $q = $pdo->prepare("SELECT waktu_ambil FROM TAKEAWAY WHERE id_pesanan = :id");
        } else {
            $q = $pdo->prepare("
                SELECT d.ongkir, d.estimasi_tiba, d.waktu_berangkat, d.waktu_tiba,
                       pg.nama AS nama_kurir, a.alamat_lengkap, a.kota
                FROM DELIVERY d
                JOIN PEGAWAI pg ON pg.id_pegawai = d.id_kurir
                JOIN ALAMAT  a  ON a.id_pelanggan = d.id_pelanggan AND a.label = d.label
                WHERE d.id_pesanan = :id");
        }
        $q->execute([':id' => $id]);
        $ekstra = $q->fetch() ?: null;
    }
}

$urutanStatus = ['Diterima', 'Diproses', 'Siap', 'Diantar', 'Selesai'];

$judul = 'Lacak Pesanan';
$basis = '.';
require __DIR__ . '/layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Lacak Pesanan</h1>
    <p class="keterangan">Masukkan nomor pesanan yang Anda terima saat memesan.</p>
  </div>
</div>

<form class="kartu baris-cari" method="get">
  <div class="bidang" style="flex:1">
    <label for="id">Nomor pesanan</label>
    <input type="text" id="id" name="id" value="<?= e($id) ?>" placeholder="contoh: PS0016"
           maxlength="6" required autofocus>
  </div>
  <div class="aksi"><button class="tombol tombol-utama" type="submit">Lacak</button></div>
</form>

<?php if ($galat): ?>
  <div class="pesan gagal"><?= e($galat) ?></div>
<?php endif; ?>

<?php if ($pesanan):
    $total = 0;
    foreach ($item as $it) { $total += $it['jumlah'] * $it['harga_satuan']; }
    $ongkir = ($pesanan['tipe_pesanan'] === 'Delivery' && $ekstra) ? (float) $ekstra['ongkir'] : 0;
    $posisi = array_search($pesanan['status'], $urutanStatus, true); ?>

  <div class="kartu">
    <div class="kepala" style="margin-bottom:8px">
      <div>
        <h2 style="margin:0"><?= e($pesanan['id_pesanan']) ?></h2>
        <p class="keterangan">
          <span class="lencana l-<?= e(strtolower($pesanan['status'])) ?>">
            <?= e($pesanan['status']) ?></span>
          &nbsp;·&nbsp; <?= e($pesanan['tipe_pesanan']) ?>
          &nbsp;·&nbsp; <?= e(waktu($pesanan['waktu_pesan'])) ?>
        </p>
      </div>
    </div>

    <?php if ($pesanan['status'] !== 'Dibatalkan'): ?>
      <div class="aksi" style="gap:5px;margin-bottom:12px">
        <?php foreach ($urutanStatus as $i => $s):
            $lewat = ($posisi !== false && $i <= $posisi); ?>
          <span class="lencana <?= $lewat ? 'l-selesai' : '' ?>"
                style="<?= $lewat ? '' : 'opacity:.45' ?>"><?= e($s) ?></span>
          <?php if ($i < count($urutanStatus) - 1): ?>
            <span class="petunjuk">›</span>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="pesan gagal" style="margin-bottom:12px">Pesanan ini dibatalkan.</div>
    <?php endif; ?>

    <div class="kisi-2" style="margin-bottom:0">
      <div>
        <h3>Cabang</h3>
        <p class="keterangan"><?= e($pesanan['nama_cabang']) ?> · <?= e($pesanan['telp_cabang']) ?></p>
        <h3 style="margin-top:12px">Pemesan</h3>
        <p class="keterangan"><?= e($pesanan['nama_pelanggan'] ?? 'Tanpa nama (anonim)') ?></p>
      </div>
      <div>
        <?php if ($pesanan['tipe_pesanan'] === 'Dine-in' && $ekstra): ?>
          <h3>Makan di tempat</h3>
          <p class="keterangan">
            Meja <?= (int) $ekstra['no_meja'] ?> (<?= e($ekstra['area']) ?>,
            <?= (int) $ekstra['kapasitas'] ?> kursi) ·
            <?= (int) $ekstra['jumlah_tamu'] ?> tamu
          </p>
        <?php elseif ($pesanan['tipe_pesanan'] === 'Takeaway' && $ekstra): ?>
          <h3>Pengambilan</h3>
          <p class="keterangan">Dijadwalkan <?= e(waktu($ekstra['waktu_ambil'])) ?></p>
        <?php elseif ($pesanan['tipe_pesanan'] === 'Delivery' && $ekstra): ?>
          <h3>Pengantaran</h3>
          <p class="keterangan">
            <?= e($ekstra['alamat_lengkap']) ?>, <?= e($ekstra['kota']) ?><br>
            Kurir <?= e($ekstra['nama_kurir']) ?> ·
            estimasi tiba <?= e(waktu($ekstra['estimasi_tiba'])) ?><br>
            <?= $ekstra['waktu_tiba']
                  ? 'Tiba ' . e(waktu($ekstra['waktu_tiba']))
                  : ($ekstra['waktu_berangkat']
                      ? 'Berangkat ' . e(waktu($ekstra['waktu_berangkat']))
                      : 'Belum berangkat') ?>
          </p>
        <?php endif; ?>
        <?php if ($pesanan['catatan']): ?>
          <h3 style="margin-top:12px">Catatan</h3>
          <p class="keterangan"><?= e($pesanan['catatan']) ?></p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="tabel-bungkus">
    <table>
      <thead><tr>
        <th>No.</th><th>Menu</th><th>Ukuran</th>
        <th class="angka-kanan">Jumlah</th>
        <th class="angka-kanan">Harga satuan</th>
        <th class="angka-kanan">Subtotal</th>
      </tr></thead>
      <tbody>
        <?php foreach ($item as $it): ?>
          <tr>
            <td><?= (int) $it['no_item'] ?></td>
            <td><b><?= e($it['nama_menu']) ?></b>
              <?php if ($it['catatan']): ?><br><small class="petunjuk"><?= e($it['catatan']) ?></small><?php endif; ?>
            </td>
            <td><?= e($it['ukuran']) ?></td>
            <td class="angka-kanan"><?= (int) $it['jumlah'] ?></td>
            <td class="angka-kanan"><?= rupiah($it['harga_satuan']) ?></td>
            <td class="angka-kanan"><?= rupiah($it['jumlah'] * $it['harga_satuan']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($ongkir > 0): ?>
          <tr><td colspan="5" class="angka-kanan">Ongkos kirim</td>
              <td class="angka-kanan"><?= rupiah($ongkir) ?></td></tr>
        <?php endif; ?>
        <tr>
          <td colspan="5" class="angka-kanan"><b>Total</b></td>
          <td class="angka-kanan"><b><?= rupiah($total + $ongkir) ?></b></td>
        </tr>
      </tbody>
    </table>
  </div>

  <p class="petunjuk" style="margin-top:12px">
    Harga satuan di atas adalah harga pada saat pesanan dibuat. Perubahan harga
    menu sesudahnya tidak mengubah angka ini, sesuai aturan BR-09.
  </p>

<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
