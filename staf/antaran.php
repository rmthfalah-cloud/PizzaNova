<?php
/**
 * Daftar pengantaran untuk kurir.
 *
 * Membaca tabel DELIVERY, salah satu subclass PESANAN. Seorang kurir hanya
 * melihat antaran yang id_kurir-nya dirinya sendiri; manajer melihat semua.
 */
require_once __DIR__ . '/../lib/auth.php';
wajib_akses('antaran', '..');

$akun     = akun_aktif();
$saya     = $akun['id_pegawai'];
$isKurir  = ($akun['jabatan'] === 'Kurir');
$isManajer = ($akun['jabatan'] === 'Manajer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = trim((string) ($_POST['id_pesanan'] ?? ''));
    $aksi = $_POST['aksi'] ?? '';
    try {
        if (!$isKurir) {
            throw new RuntimeException('Hanya kurir yang dapat memperbarui pengantaran.');
        }
        // Pemeriksaan kepemilikan: kurir tidak boleh menyentuh antaran orang lain.
        $cek = $pdo->prepare("SELECT 1 FROM DELIVERY WHERE id_pesanan = :p AND id_kurir = :k");
        $cek->execute([':p' => $id, ':k' => $saya]);
        if (!$cek->fetchColumn()) {
            throw new RuntimeException('Pengantaran tersebut bukan tanggung jawab Anda.');
        }

        $pdo->beginTransaction();
        if ($aksi === 'berangkat') {
            $pdo->prepare("UPDATE DELIVERY SET waktu_berangkat = CURRENT_TIMESTAMP
                           WHERE id_pesanan = :p")->execute([':p' => $id]);
            $pdo->prepare("UPDATE PESANAN SET status = 'Diantar'
                           WHERE id_pesanan = :p AND status <> 'Dibatalkan'")
                ->execute([':p' => $id]);
            set_pesan('sukses', "Pesanan {$id} ditandai berangkat.");
        } elseif ($aksi === 'tiba') {
            $pdo->prepare("UPDATE DELIVERY SET waktu_tiba = CURRENT_TIMESTAMP
                           WHERE id_pesanan = :p")->execute([':p' => $id]);
            $pdo->prepare("UPDATE PESANAN SET status = 'Selesai'
                           WHERE id_pesanan = :p AND status <> 'Dibatalkan'")
                ->execute([':p' => $id]);
            set_pesan('sukses', "Pesanan {$id} ditandai tiba dan selesai.");
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        set_pesan('gagal', 'Gagal memperbarui: ' . $ex->getMessage());
    }
    header('Location: antaran.php');
    exit;
}

$sql = "SELECT d.id_pesanan, d.ongkir, d.estimasi_tiba, d.waktu_berangkat, d.waktu_tiba,
               d.id_kurir, p.status, p.waktu_pesan, p.catatan,
               c.nama_cabang, pl.nama AS nama_pelanggan, pl.no_hp,
               a.alamat_lengkap, a.kota, a.catatan AS catatan_alamat,
               kr.nama AS nama_kurir,
               (SELECT COALESCE(SUM(dp.jumlah * dp.harga_satuan),0)
                  FROM DETAIL_PESANAN dp WHERE dp.id_pesanan = p.id_pesanan) AS total
        FROM DELIVERY d
        JOIN PESANAN   p  ON p.id_pesanan    = d.id_pesanan
        JOIN CABANG    c  ON c.id_cabang     = p.id_cabang
        JOIN PELANGGAN pl ON pl.id_pelanggan = d.id_pelanggan
        JOIN ALAMAT    a  ON a.id_pelanggan  = d.id_pelanggan AND a.label = d.label
        JOIN PEGAWAI   kr ON kr.id_pegawai   = d.id_kurir
        WHERE TRUE";
$par = [];
if (!$isManajer) {
    $sql .= " AND d.id_kurir = :saya";
    $par[':saya'] = $saya;
}
$sql .= " ORDER BY (d.waktu_tiba IS NOT NULL), p.waktu_pesan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($par);
$antaran = $stmt->fetchAll();

$belum = array_filter($antaran, fn($a) => $a['waktu_tiba'] === null);

$judul = 'Antaran';
$basis = '..';
require __DIR__ . '/../layout/header.php';
?>

<div class="kepala">
  <div>
    <h1><?= $isManajer ? 'Seluruh Pengantaran' : 'Antaran Saya' ?></h1>
    <p class="keterangan">
      <?= count($belum) ?> belum tiba dari <?= count($antaran) ?> pengantaran.
      <?= $isManajer ? 'Sebagai manajer Anda melihat seluruh kurir.'
                     : 'Hanya pengantaran yang ditugaskan kepada Anda yang tampil di sini.' ?>
    </p>
  </div>
</div>

<?php if (!$antaran): ?>
  <div class="kartu"><p class="kosong">Belum ada pengantaran yang ditugaskan.</p></div>
<?php endif; ?>

<div class="kisi-2">
<?php foreach ($antaran as $a):
    $selesai = $a['waktu_tiba'] !== null; ?>
  <div class="kartu" style="<?= $selesai ? 'opacity:.72' : '' ?>">
    <div class="kepala" style="margin-bottom:8px">
      <div>
        <h3 style="margin:0"><?= e($a['id_pesanan']) ?>
          <span class="lencana l-<?= e(strtolower($a['status'])) ?>"><?= e($a['status']) ?></span>
        </h3>
        <p class="petunjuk" style="margin:3px 0 0">
          <?= e($a['nama_cabang']) ?> · dipesan <?= e(waktu($a['waktu_pesan'], 'd/m H:i')) ?>
          <?= $isManajer ? ' · kurir ' . e($a['nama_kurir']) : '' ?>
        </p>
      </div>
    </div>

    <p style="margin:0 0 8px;font-size:.9rem">
      <b><?= e($a['nama_pelanggan']) ?></b> · <?= e($a['no_hp']) ?><br>
      <?= e($a['alamat_lengkap']) ?>, <?= e($a['kota']) ?>
      <?php if ($a['catatan_alamat']): ?>
        <br><small class="petunjuk">Patokan: <?= e($a['catatan_alamat']) ?></small>
      <?php endif; ?>
    </p>

    <p class="petunjuk" style="margin:0 0 10px">
      Nilai pesanan <?= rupiah($a['total']) ?> + ongkir <?= rupiah($a['ongkir']) ?>
      = <b><?= rupiah($a['total'] + $a['ongkir']) ?></b><br>
      Estimasi tiba <?= e(waktu($a['estimasi_tiba'], 'H:i')) ?>
      <?php if ($a['waktu_berangkat']): ?>
        · berangkat <?= e(waktu($a['waktu_berangkat'], 'H:i')) ?>
      <?php endif; ?>
      <?php if ($a['waktu_tiba']): ?>
        · tiba <?= e(waktu($a['waktu_tiba'], 'H:i')) ?>
      <?php endif; ?>
    </p>

    <?php if ($a['catatan']): ?>
      <p class="petunjuk" style="margin:0 0 10px">Catatan: <?= e($a['catatan']) ?></p>
    <?php endif; ?>

    <?php if ($isKurir && !$selesai): ?>
      <form method="post" class="aksi">
        <input type="hidden" name="id_pesanan" value="<?= e($a['id_pesanan']) ?>">
        <?php if (!$a['waktu_berangkat']): ?>
          <button class="tombol tombol-utama" name="aksi" value="berangkat">Berangkat</button>
        <?php else: ?>
          <button class="tombol tombol-hijau" name="aksi" value="tiba">Tandai tiba</button>
        <?php endif; ?>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
