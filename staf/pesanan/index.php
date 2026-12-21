<?php
/**
 * READ — daftar pesanan untuk staf.
 *
 * Kasir hanya melihat pesanan cabangnya sendiri, manajer melihat seluruhnya.
 * Total harga dihitung di dalam query karena merupakan atribut turunan yang
 * sengaja tidak disimpan sebagai kolom.
 */
require_once __DIR__ . '/../../lib/auth.php';
wajib_akses('pesanan', '../..');

$akun  = akun_aktif();
$semua = ($akun['jabatan'] === 'Manajer');

$cari   = trim((string) ($_GET['q'] ?? ''));
$status = $_GET['status'] ?? '';
$tipe   = $_GET['tipe'] ?? '';

$sql = "SELECT p.id_pesanan, p.waktu_pesan, p.status, p.tipe_pesanan,
               c.nama_cabang, pl.nama AS nama_pelanggan, pg.nama AS nama_kasir,
               (SELECT COUNT(*)  FROM DETAIL_PESANAN d WHERE d.id_pesanan = p.id_pesanan) AS item,
               (SELECT COALESCE(SUM(d.jumlah * d.harga_satuan),0)
                  FROM DETAIL_PESANAN d WHERE d.id_pesanan = p.id_pesanan)                AS total
        FROM PESANAN p
        JOIN CABANG c          ON c.id_cabang     = p.id_cabang
        JOIN PEGAWAI pg        ON pg.id_pegawai   = p.id_kasir
        LEFT JOIN PELANGGAN pl ON pl.id_pelanggan = p.id_pelanggan
        WHERE TRUE";
$par = [];
if (!$semua) { $sql .= " AND p.id_cabang = :cb"; $par[':cb'] = $akun['id_cabang']; }
if ($cari !== '') {
    $sql .= " AND (p.id_pesanan ILIKE :q OR pl.nama ILIKE :q OR c.nama_cabang ILIKE :q)";
    $par[':q'] = '%' . $cari . '%';
}
if ($status !== '' && in_array($status, STATUS_PESANAN, true)) {
    $sql .= " AND p.status = :st"; $par[':st'] = $status;
}
if ($tipe !== '' && in_array($tipe, TIPE_PESANAN, true)) {
    $sql .= " AND p.tipe_pesanan = :tp"; $par[':tp'] = $tipe;
}
$sql .= " ORDER BY p.waktu_pesan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($par);
$baris = $stmt->fetchAll();

$judul = 'Pesanan';
$basis = '../..';
require __DIR__ . '/../../layout/header.php';
?>
<div class="kepala">
  <div>
    <h1>Daftar Pesanan</h1>
    <p class="keterangan">
      <?= count($baris) ?> pesanan ditampilkan
      <?= $semua ? 'dari seluruh cabang' : 'dari ' . e($akun['nama_cabang']) ?>.
    </p>
  </div>
  <div class="aksi"><a class="tombol tombol-utama" href="create.php">+ Tambah Pesanan</a></div>
</div>

<form class="kartu baris-cari" method="get">
  <div class="bidang" style="flex:1">
    <label for="q">Cari</label>
    <input type="text" id="q" name="q" value="<?= e($cari) ?>"
           placeholder="Nomor pesanan, nama pelanggan, atau cabang">
  </div>
  <div class="bidang"><label for="status">Status</label>
    <select id="status" name="status"><option value="">Semua status</option>
    <?php foreach (STATUS_PESANAN as $s): ?>
      <option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>><?= e($s) ?></option>
    <?php endforeach; ?></select></div>
  <div class="bidang"><label for="tipe">Kanal</label>
    <select id="tipe" name="tipe"><option value="">Semua kanal</option>
    <?php foreach (TIPE_PESANAN as $t): ?>
      <option value="<?= e($t) ?>" <?= $tipe===$t?'selected':'' ?>><?= e($t) ?></option>
    <?php endforeach; ?></select></div>
  <div class="aksi">
    <button class="tombol tombol-utama" type="submit">Terapkan</button>
    <a class="tombol" href="index.php">Atur ulang</a>
  </div>
</form>

<div class="tabel-bungkus">
  <table>
    <thead><tr>
      <th>No. pesanan</th><th>Waktu</th><th>Cabang</th><th>Pelanggan</th>
      <th>Kasir</th><th>Kanal</th><th>Status</th>
      <th class="angka-kanan">Item</th><th class="angka-kanan">Total</th><th>Aksi</th>
    </tr></thead>
    <tbody>
    <?php if (!$baris): ?>
      <tr><td colspan="10" class="kosong">Tidak ada pesanan yang cocok.</td></tr>
    <?php endif; ?>
    <?php foreach ($baris as $b): ?>
      <tr>
        <td><b><?= e($b['id_pesanan']) ?></b></td>
        <td><?= e(waktu($b['waktu_pesan'])) ?></td>
        <td><?= e($b['nama_cabang']) ?></td>
        <td><?= e($b['nama_pelanggan'] ?? 'anonim') ?></td>
        <td><?= e($b['nama_kasir']) ?></td>
        <td><?= e($b['tipe_pesanan']) ?></td>
        <td><span class="lencana l-<?= e(strtolower($b['status'])) ?>"><?= e($b['status']) ?></span></td>
        <td class="angka-kanan"><?= (int) $b['item'] ?></td>
        <td class="angka-kanan"><?= rupiah($b['total']) ?></td>
        <td class="aksi-sel">
          <a class="tombol kecil" href="detail.php?id=<?= urlencode($b['id_pesanan']) ?>">Detail</a>
          <a class="tombol kecil" href="edit.php?id=<?= urlencode($b['id_pesanan']) ?>">Edit</a>
          <a class="tombol kecil bahaya" href="delete.php?id=<?= urlencode($b['id_pesanan']) ?>"
             onclick="return confirm('Hapus pesanan <?= e($b['id_pesanan']) ?> beserta seluruh itemnya? Tindakan ini tidak dapat dibatalkan.')">Hapus</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../../layout/footer.php'; ?>
