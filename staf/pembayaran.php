<?php
/**
 * Pencatatan pembayaran pesanan.
 *
 * PEMBAYARAN adalah entitas lemah milik PESANAN dengan kunci gabungan
 * id_pesanan dan no_bayar. Partial key no_bayar itulah yang memungkinkan satu
 * pesanan dibayar lebih dari sekali, misalnya patungan atau bayar sebagian.
 */
require_once __DIR__ . '/../lib/auth.php';
wajib_akses('pembayaran', '..');

$akun  = akun_aktif();
$semua = ($akun['jabatan'] === 'Manajer');

/* ------------------------------ Simpan ------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'bayar') {
    $id      = trim((string) ($_POST['id_pesanan'] ?? ''));
    $metode  = trim((string) ($_POST['metode'] ?? ''));
    $nominal = (float) ($_POST['nominal'] ?? 0);
    $status  = trim((string) ($_POST['status'] ?? 'Lunas'));
    try {
        if ($id === '')                                { throw new RuntimeException('Pesanan wajib dipilih.'); }
        if (!in_array($metode, METODE_BAYAR, true))    { throw new RuntimeException('Metode pembayaran tidak sah.'); }
        if (!in_array($status, STATUS_BAYAR, true))    { throw new RuntimeException('Status pembayaran tidak sah.'); }
        if ($nominal <= 0)                             { throw new RuntimeException('Nominal harus lebih dari nol.'); }

        $pdo->beginTransaction();
        // Nomor bayar berikutnya dihitung per pesanan, bukan global.
        $q = $pdo->prepare("SELECT COALESCE(MAX(no_bayar),0)+1 FROM PEMBAYARAN WHERE id_pesanan = :p");
        $q->execute([':p' => $id]);
        $no = (int) $q->fetchColumn();

        $pdo->prepare("INSERT INTO PEMBAYARAN (id_pesanan, no_bayar, waktu_bayar,
                                               metode, nominal, status)
                       VALUES (:p, :n, CURRENT_TIMESTAMP, :m, :nom, :s)")
            ->execute([':p'=>$id, ':n'=>$no, ':m'=>$metode, ':nom'=>$nominal, ':s'=>$status]);
        $pdo->commit();
        set_pesan('sukses', "Pembayaran ke-{$no} untuk pesanan {$id} tercatat.");
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        set_pesan('gagal', 'Gagal mencatat pembayaran: ' . $ex->getMessage());
    }
    header('Location: pembayaran.php');
    exit;
}

if (($_GET['aksi'] ?? '') === 'hapus') {
    try {
        $pdo->prepare("DELETE FROM PEMBAYARAN WHERE id_pesanan = :p AND no_bayar = :n")
            ->execute([':p' => $_GET['id_pesanan'] ?? '', ':n' => (int) ($_GET['no_bayar'] ?? 0)]);
        set_pesan('sukses', 'Catatan pembayaran dihapus.');
    } catch (PDOException $ex) {
        set_pesan('gagal', 'Gagal menghapus: ' . $ex->getMessage());
    }
    header('Location: pembayaran.php');
    exit;
}

/* ----------------------------- Pembacaan ----------------------------- */
$fCab = $semua ? '' : ' AND p.id_cabang = :cb';
$par  = $semua ? [] : [':cb' => $akun['id_cabang']];

$qb = $pdo->prepare("
    SELECT b.id_pesanan, b.no_bayar, b.waktu_bayar, b.metode, b.nominal, b.status,
           p.tipe_pesanan, c.nama_cabang, pl.nama AS nama_pelanggan
    FROM PEMBAYARAN b
    JOIN PESANAN p         ON p.id_pesanan    = b.id_pesanan
    JOIN CABANG c          ON c.id_cabang     = p.id_cabang
    LEFT JOIN PELANGGAN pl ON pl.id_pelanggan = p.id_pelanggan
    WHERE TRUE {$fCab}
    ORDER BY b.waktu_bayar DESC LIMIT 60");
$qb->execute($par);
$bayar = $qb->fetchAll();

/* Pesanan yang nilainya belum tertutup pembayaran. */
$qk = $pdo->prepare("
    SELECT p.id_pesanan, p.tipe_pesanan, p.status, c.nama_cabang,
           pl.nama AS nama_pelanggan,
           COALESCE(d.total,0) + COALESCE(dl.ongkir,0) AS tagihan,
           COALESCE(b.dibayar,0)                       AS dibayar
    FROM PESANAN p
    JOIN CABANG c          ON c.id_cabang     = p.id_cabang
    LEFT JOIN PELANGGAN pl ON pl.id_pelanggan = p.id_pelanggan
    LEFT JOIN (SELECT id_pesanan, SUM(jumlah * harga_satuan) AS total
                 FROM DETAIL_PESANAN GROUP BY id_pesanan) d  ON d.id_pesanan  = p.id_pesanan
    LEFT JOIN DELIVERY dl                                    ON dl.id_pesanan = p.id_pesanan
    LEFT JOIN (SELECT id_pesanan, SUM(nominal) AS dibayar
                 FROM PEMBAYARAN WHERE status = 'Lunas' GROUP BY id_pesanan) b
                                                             ON b.id_pesanan  = p.id_pesanan
    WHERE p.status <> 'Dibatalkan'
      AND COALESCE(b.dibayar,0) < COALESCE(d.total,0) + COALESCE(dl.ongkir,0) {$fCab}
    ORDER BY p.waktu_pesan DESC LIMIT 40");
$qk->execute($par);
$kurang = $qk->fetchAll();

$judul = 'Pembayaran';
$basis = '..';
require __DIR__ . '/../layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Pembayaran</h1>
    <p class="keterangan">
      <?= count($kurang) ?> pesanan belum lunas.
    </p>
  </div>
</div>

<div class="kartu">
  <h3>Catat pembayaran</h3>
  <form method="post">
    <input type="hidden" name="aksi" value="bayar">
    <div class="kisi-form">
      <div class="bidang" style="grid-column:span 2">
        <label for="id_pesanan">Pesanan <span class="wajib">*</span></label>
        <select id="id_pesanan" name="id_pesanan" required>
          <option value="">— pilih pesanan yang belum lunas —</option>
          <?php foreach ($kurang as $k): ?>
            <option value="<?= e($k['id_pesanan']) ?>"
                    data-sisa="<?= (float) $k['tagihan'] - (float) $k['dibayar'] ?>">
              <?= e($k['id_pesanan']) ?> — <?= e($k['nama_pelanggan'] ?? 'anonim') ?>
              — sisa <?= e(rupiah((float) $k['tagihan'] - (float) $k['dibayar'])) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="bidang">
        <label for="metode">Metode <span class="wajib">*</span></label>
        <select id="metode" name="metode" required>
          <?php foreach (METODE_BAYAR as $m): ?>
            <option value="<?= e($m) ?>"><?= e($m) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="bidang">
        <label for="nominal">Nominal <span class="wajib">*</span></label>
        <input type="number" id="nominal" name="nominal" step="0.01" min="0.01" required>
        <small>Terisi otomatis sebesar sisa tagihan, boleh diubah untuk bayar sebagian.</small>
      </div>
      <div class="bidang">
        <label for="status">Status</label>
        <select id="status" name="status">
          <?php foreach (STATUS_BAYAR as $s): ?>
            <option value="<?= e($s) ?>"><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="aksi" style="margin-top:13px">
      <button class="tombol tombol-utama" type="submit">Simpan pembayaran</button>
    </div>
  </form>
</div>

<h2>Pesanan yang belum lunas</h2>
<div class="tabel-bungkus">
  <table>
    <thead><tr>
      <th>Pesanan</th><th>Pelanggan</th><th>Cabang</th><th>Status</th>
      <th class="angka-kanan">Tagihan</th><th class="angka-kanan">Sudah dibayar</th>
      <th class="angka-kanan">Sisa</th>
    </tr></thead>
    <tbody>
    <?php if (!$kurang): ?>
      <tr><td colspan="7" class="kosong">Semua pesanan sudah lunas.</td></tr>
    <?php endif; ?>
    <?php foreach ($kurang as $k): ?>
      <tr>
        <td><b><?= e($k['id_pesanan']) ?></b></td>
        <td><?= e($k['nama_pelanggan'] ?? 'anonim') ?></td>
        <td><?= e($k['nama_cabang']) ?></td>
        <td><span class="lencana l-<?= e(strtolower($k['status'])) ?>"><?= e($k['status']) ?></span></td>
        <td class="angka-kanan"><?= rupiah($k['tagihan']) ?></td>
        <td class="angka-kanan"><?= rupiah($k['dibayar']) ?></td>
        <td class="angka-kanan"><b><?= rupiah((float) $k['tagihan'] - (float) $k['dibayar']) ?></b></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<h2>Pembayaran terakhir</h2>
<div class="tabel-bungkus">
  <table>
    <thead><tr>
      <th>Pesanan</th><th>Ke-</th><th>Waktu</th><th>Pelanggan</th>
      <th>Metode</th><th class="angka-kanan">Nominal</th><th>Status</th><th>Aksi</th>
    </tr></thead>
    <tbody>
    <?php if (!$bayar): ?>
      <tr><td colspan="8" class="kosong">Belum ada pembayaran tercatat.</td></tr>
    <?php endif; ?>
    <?php foreach ($bayar as $b): ?>
      <tr>
        <td><b><?= e($b['id_pesanan']) ?></b></td>
        <td><?= (int) $b['no_bayar'] ?></td>
        <td><?= e(waktu($b['waktu_bayar'])) ?></td>
        <td><?= e($b['nama_pelanggan'] ?? 'anonim') ?></td>
        <td><?= e($b['metode']) ?></td>
        <td class="angka-kanan"><?= rupiah($b['nominal']) ?></td>
        <td><span class="lencana l-<?= e(strtolower($b['status'])) ?>"><?= e($b['status']) ?></span></td>
        <td class="aksi-sel">
          <a class="tombol kecil bahaya"
             href="?aksi=hapus&amp;id_pesanan=<?= urlencode($b['id_pesanan']) ?>&amp;no_bayar=<?= (int) $b['no_bayar'] ?>"
             onclick="return confirm('Hapus catatan pembayaran ini?')">Hapus</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
/* Nominal diisikan otomatis sebesar sisa tagihan pesanan yang dipilih. */
document.getElementById('id_pesanan').addEventListener('change', function () {
  const o = this.selectedOptions[0];
  document.getElementById('nominal').value = o && o.dataset.sisa ? o.dataset.sisa : '';
});
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
