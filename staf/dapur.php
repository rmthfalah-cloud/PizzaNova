<?php
/**
 * Papan dapur untuk koki.
 *
 * Mencatat siapa menyiapkan pesanan mana, lewat tabel PENYIAPAN — tabel
 * penghubung relasi banyak ke banyak antara PESANAN dan KOKI. Satu pesanan
 * boleh dikerjakan beberapa koki, dan satu koki mengerjakan banyak pesanan.
 */
require_once __DIR__ . '/../lib/auth.php';
wajib_akses('dapur', '..');

$akun = akun_aktif();
$saya = $akun['id_pegawai'];
$isKoki = ($akun['jabatan'] === 'Koki');

/* ---------------------------- Aksi tombol ---------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = trim((string) ($_POST['id_pesanan'] ?? ''));
    $aksi = $_POST['aksi'] ?? '';
    try {
        if (!$isKoki) {
            throw new RuntimeException('Hanya koki yang dapat mencatat penyiapan.');
        }
        $pdo->beginTransaction();

        if ($aksi === 'mulai') {
            // Baris PENYIAPAN dibuat bila belum ada, karena kuncinya gabungan
            // id_pesanan dan id_pegawai sehingga satu koki hanya sekali per pesanan.
            $cek = $pdo->prepare("SELECT 1 FROM PENYIAPAN
                                  WHERE id_pesanan = :p AND id_pegawai = :k");
            $cek->execute([':p' => $id, ':k' => $saya]);
            if (!$cek->fetchColumn()) {
                $pdo->prepare("INSERT INTO PENYIAPAN (id_pesanan, id_pegawai, waktu_mulai)
                               VALUES (:p, :k, CURRENT_TIMESTAMP)")
                    ->execute([':p' => $id, ':k' => $saya]);
            } else {
                $pdo->prepare("UPDATE PENYIAPAN SET waktu_mulai = CURRENT_TIMESTAMP,
                                      waktu_selesai = NULL
                               WHERE id_pesanan = :p AND id_pegawai = :k")
                    ->execute([':p' => $id, ':k' => $saya]);
            }
            $pdo->prepare("UPDATE PESANAN SET status = 'Diproses'
                           WHERE id_pesanan = :p AND status = 'Diterima'")
                ->execute([':p' => $id]);
            set_pesan('sukses', "Pesanan {$id} mulai disiapkan.");

        } elseif ($aksi === 'selesai') {
            $pdo->prepare("UPDATE PENYIAPAN SET waktu_selesai = CURRENT_TIMESTAMP
                           WHERE id_pesanan = :p AND id_pegawai = :k")
                ->execute([':p' => $id, ':k' => $saya]);
            $pdo->prepare("UPDATE PESANAN SET status = 'Siap'
                           WHERE id_pesanan = :p AND status IN ('Diterima','Diproses')")
                ->execute([':p' => $id]);
            set_pesan('sukses', "Pesanan {$id} selesai disiapkan dan ditandai Siap.");
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        set_pesan('gagal', 'Gagal memperbarui: ' . $ex->getMessage());
    }
    header('Location: dapur.php');
    exit;
}

/* ------------------------------ Antrean ------------------------------ */
$semua = ($akun['jabatan'] === 'Manajer');
$sql = "SELECT p.id_pesanan, p.waktu_pesan, p.status, p.tipe_pesanan, p.catatan,
               c.nama_cabang, pl.nama AS nama_pelanggan,
               py.waktu_mulai, py.waktu_selesai,
               (SELECT COUNT(*) FROM DETAIL_PESANAN d WHERE d.id_pesanan = p.id_pesanan) AS item
        FROM PESANAN p
        JOIN CABANG c          ON c.id_cabang     = p.id_cabang
        LEFT JOIN PELANGGAN pl ON pl.id_pelanggan = p.id_pelanggan
        LEFT JOIN PENYIAPAN py ON py.id_pesanan   = p.id_pesanan AND py.id_pegawai = :saya
        WHERE p.status IN ('Diterima','Diproses','Siap')"
     . ($semua ? '' : ' AND p.id_cabang = :cb') . "
        ORDER BY CASE p.status WHEN 'Diterima' THEN 1 WHEN 'Diproses' THEN 2 ELSE 3 END,
                 p.waktu_pesan";
$par = [':saya' => $saya];
if (!$semua) { $par[':cb'] = $akun['id_cabang']; }
$stmt = $pdo->prepare($sql);
$stmt->execute($par);
$antrean = $stmt->fetchAll();

/* Rincian item tiap pesanan di antrean, supaya koki tahu yang harus dibuat. */
$rincian = [];
if ($antrean) {
    $ids = array_column($antrean, 'id_pesanan');
    $tanda = implode(',', array_fill(0, count($ids), '?'));
    $qi = $pdo->prepare("SELECT dp.id_pesanan, dp.jumlah, dp.ukuran, dp.catatan, m.nama_menu
                         FROM DETAIL_PESANAN dp JOIN MENU m ON m.id_menu = dp.id_menu
                         WHERE dp.id_pesanan IN ({$tanda}) ORDER BY dp.id_pesanan, dp.no_item");
    $qi->execute($ids);
    foreach ($qi as $r) { $rincian[$r['id_pesanan']][] = $r; }
}

$judul = 'Penyiapan';
$basis = '..';
require __DIR__ . '/../layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Papan Dapur</h1>
    <p class="keterangan">
      <?= count($antrean) ?> pesanan dalam antrean
      <?= $semua ? 'di seluruh cabang' : 'di ' . e($akun['nama_cabang']) ?>.
      Pencatatannya masuk ke tabel <code>PENYIAPAN</code>.
    </p>
  </div>
</div>

<?php if (!$isKoki): ?>
  <div class="pesan info">
    Anda membuka papan ini sebagai <?= e($akun['jabatan']) ?>, jadi hanya dapat memantau.
    Pencatatan mulai dan selesai hanya dapat dilakukan koki.
  </div>
<?php endif; ?>

<?php if (!$antrean): ?>
  <div class="kartu"><p class="kosong">Antrean kosong. Semua pesanan sudah tertangani.</p></div>
<?php endif; ?>

<div class="kisi-2">
<?php foreach ($antrean as $a): ?>
  <div class="kartu">
    <div class="kepala" style="margin-bottom:8px">
      <div>
        <h3 style="margin:0"><?= e($a['id_pesanan']) ?>
          <span class="lencana l-<?= e(strtolower($a['status'])) ?>"><?= e($a['status']) ?></span>
        </h3>
        <p class="petunjuk" style="margin:3px 0 0">
          <?= e($a['tipe_pesanan']) ?> · <?= e($a['nama_cabang']) ?> ·
          masuk <?= e(waktu($a['waktu_pesan'], 'H:i')) ?> ·
          <?= e($a['nama_pelanggan'] ?? 'anonim') ?>
        </p>
      </div>
    </div>

    <ul style="margin:0 0 10px;padding-left:18px;font-size:.88rem">
      <?php foreach ($rincian[$a['id_pesanan']] ?? [] as $it): ?>
        <li><b><?= (int) $it['jumlah'] ?>×</b> <?= e($it['nama_menu']) ?>
          <?= $it['ukuran'] !== 'STD' ? '(' . e($it['ukuran']) . ')' : '' ?>
          <?php if ($it['catatan']): ?>
            <br><small class="petunjuk"><?= e($it['catatan']) ?></small>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php if ($a['catatan']): ?>
      <p class="petunjuk" style="margin:0 0 10px">Catatan pesanan: <?= e($a['catatan']) ?></p>
    <?php endif; ?>

    <?php if ($a['waktu_mulai']): ?>
      <p class="petunjuk" style="margin:0 0 9px">
        Anda mulai <?= e(waktu($a['waktu_mulai'], 'H:i')) ?>
        <?= $a['waktu_selesai'] ? ', selesai ' . e(waktu($a['waktu_selesai'], 'H:i')) : '' ?>
      </p>
    <?php endif; ?>

    <?php if ($isKoki): ?>
      <form method="post" class="aksi">
        <input type="hidden" name="id_pesanan" value="<?= e($a['id_pesanan']) ?>">
        <?php if (!$a['waktu_mulai'] || $a['waktu_selesai']): ?>
          <button class="tombol tombol-utama" name="aksi" value="mulai">Mulai siapkan</button>
        <?php else: ?>
          <button class="tombol tombol-hijau" name="aksi" value="selesai">Tandai selesai</button>
        <?php endif; ?>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
