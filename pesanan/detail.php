<?php
/**
 * READ — Rincian satu pesanan beserta seluruh itemnya.
 */
require_once __DIR__ . '/../config/db.php';

$idPesanan = trim($_GET['id'] ?? '');

if ($idPesanan === '') {
    set_pesan('gagal', 'Nomor pesanan tidak diberikan.');
    header('Location: index.php');
    exit;
}

$sql = "SELECT  p.*,
                c.nama_cabang,
                pl.nama   AS nama_pelanggan,
                pl.no_hp  AS hp_pelanggan,
                pg.nama   AS nama_kasir
        FROM PESANAN p
        JOIN CABANG c          ON p.id_cabang    = c.id_cabang
        JOIN PEGAWAI pg        ON p.id_kasir     = pg.id_pegawai
        LEFT JOIN PELANGGAN pl ON p.id_pelanggan = pl.id_pelanggan
        WHERE p.id_pesanan = :id";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $idPesanan]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    set_pesan('gagal', "Pesanan {$idPesanan} tidak ditemukan.");
    header('Location: index.php');
    exit;
}

$stmtItem = $pdo->prepare(
    "SELECT dp.no_item, dp.jumlah, dp.ukuran, dp.harga_satuan,
            m.nama_menu, m.kategori
     FROM DETAIL_PESANAN dp
     JOIN MENU m ON dp.id_menu = m.id_menu
     WHERE dp.id_pesanan = :id
     ORDER BY dp.no_item"
);
$stmtItem->execute([':id' => $idPesanan]);
$itemList = $stmtItem->fetchAll();

$total = 0;
foreach ($itemList as $item) {
    $total += $item['jumlah'] * $item['harga_satuan'];
}

$judul = 'Detail Pesanan';
$basis = '..';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Pesanan <?= e($idPesanan) ?></h1>
    <p class="keterangan">
      <span class="lencana l-<?= e(strtolower($pesanan['status'])) ?>"><?= e($pesanan['status']) ?></span>
      &nbsp;·&nbsp; <?= e($pesanan['tipe_pesanan']) ?>
      &nbsp;·&nbsp; <?= e(date('d/m/Y H:i', strtotime($pesanan['waktu_pesan']))) ?>
    </p>
  </div>
  <div class="aksi">
    <a class="tombol" href="index.php">Kembali</a>
    <a class="tombol tombol-utama" href="edit.php?id=<?= urlencode($idPesanan) ?>">Edit</a>
  </div>
</div>

<div class="kisi-2">
  <div class="kartu">
    <h3>Cabang</h3>
    <p><?= e($pesanan['nama_cabang']) ?></p>
    <h3>Kasir</h3>
    <p><?= e($pesanan['nama_kasir']) ?></p>
  </div>
  <div class="kartu">
    <h3>Pelanggan</h3>
    <p>
      <?= $pesanan['nama_pelanggan']
            ? e($pesanan['nama_pelanggan']) . ' — ' . e($pesanan['hp_pelanggan'])
            : 'Tanpa pelanggan (anonim)' ?>
    </p>
    <h3>Catatan</h3>
    <p><?= $pesanan['catatan'] ? e($pesanan['catatan']) : '—' ?></p>
  </div>
</div>

<div class="tabel-bungkus">
  <table>
    <thead>
      <tr>
        <th>No.</th>
        <th>Menu</th>
        <th>Kategori</th>
        <th>Ukuran</th>
        <th class="angka-kanan">Jumlah</th>
        <th class="angka-kanan">Harga Satuan</th>
        <th class="angka-kanan">Subtotal</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($itemList as $item): ?>
        <tr>
          <td><?= (int) $item['no_item'] ?></td>
          <td><b><?= e($item['nama_menu']) ?></b></td>
          <td><?= e($item['kategori']) ?></td>
          <td><?= e($item['ukuran']) ?></td>
          <td class="angka-kanan"><?= (int) $item['jumlah'] ?></td>
          <td class="angka-kanan"><?= rupiah($item['harga_satuan']) ?></td>
          <td class="angka-kanan"><?= rupiah($item['jumlah'] * $item['harga_satuan']) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr>
        <td colspan="6" class="angka-kanan"><b>Total harga</b></td>
        <td class="angka-kanan"><b><?= rupiah($total) ?></b></td>
      </tr>
    </tbody>
  </table>
</div>

<p class="petunjuk" style="margin-top:14px">
  Subtotal dan total dihitung saat halaman dibuka, karena keduanya adalah atribut
  turunan yang tidak disimpan sebagai kolom pada basis data.
</p>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
