<?php
/**
 * Laporan manajerial.
 *
 * Tiap tabel di halaman ini menjawab satu mission objective yang ditetapkan
 * pada Fase 1, dan membuktikan bahwa rancangan basis datanya memang mampu
 * menghasilkan informasi yang dijanjikan.
 */
require_once __DIR__ . '/../lib/auth.php';
wajib_akses('laporan', '..');

$dari   = $_GET['dari']   ?? date('Y-m-01', strtotime('-2 month'));
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$par    = [':dari' => $dari . ' 00:00:00', ':sampai' => $sampai . ' 23:59:59'];

function jalankan(PDO $pdo, string $sql, array $par): array
{
    $s = $pdo->prepare($sql);
    $s->execute($par);
    return $s->fetchAll();
}

/* 1. Penjualan per cabang — menjawab objektif Pelaporan. */
$penjualan = jalankan($pdo, "
    SELECT c.nama_cabang,
           COUNT(DISTINCT p.id_pesanan)                      AS jml_pesanan,
           COALESCE(SUM(dp.jumlah * dp.harga_satuan), 0)      AS omzet,
           ROUND(COALESCE(AVG(t.total), 0))                   AS rata_pesanan
    FROM CABANG c
    LEFT JOIN PESANAN p ON p.id_cabang = c.id_cabang
         AND p.waktu_pesan BETWEEN :dari AND :sampai
         AND p.status <> 'Dibatalkan'
    LEFT JOIN DETAIL_PESANAN dp ON dp.id_pesanan = p.id_pesanan
    LEFT JOIN (SELECT id_pesanan, SUM(jumlah * harga_satuan) AS total
                 FROM DETAIL_PESANAN GROUP BY id_pesanan) t ON t.id_pesanan = p.id_pesanan
    GROUP BY c.id_cabang, c.nama_cabang
    ORDER BY omzet DESC", $par);

/* 2. Menu terlaris. */
$terlaris = jalankan($pdo, "
    SELECT m.nama_menu, m.kategori,
           SUM(dp.jumlah)                        AS porsi,
           SUM(dp.jumlah * dp.harga_satuan)      AS pendapatan
    FROM DETAIL_PESANAN dp
    JOIN MENU m    ON m.id_menu    = dp.id_menu
    JOIN PESANAN p ON p.id_pesanan = dp.id_pesanan
    WHERE p.waktu_pesan BETWEEN :dari AND :sampai AND p.status <> 'Dibatalkan'
    GROUP BY m.id_menu, m.nama_menu, m.kategori
    ORDER BY porsi DESC LIMIT 10", $par);

/* 3. Pemakaian bahan, ditelusuri dari menu yang terjual lewat tabel RESEP.
      Inilah jawaban atas masalah pertama di Fase 1: stok tidak terlacak. */
$bahanTerpakai = jalankan($pdo, "
    SELECT b.nama_bahan, b.satuan,
           ROUND(SUM(dp.jumlah * r.takaran), 2) AS terpakai,
           COALESCE((SELECT SUM(s.jumlah_stok) FROM STOK s WHERE s.id_bahan = b.id_bahan), 0) AS sisa
    FROM DETAIL_PESANAN dp
    JOIN PESANAN p ON p.id_pesanan = dp.id_pesanan
    JOIN RESEP   r ON r.id_menu    = dp.id_menu
    JOIN BAHAN   b ON b.id_bahan   = r.id_bahan
    WHERE p.waktu_pesan BETWEEN :dari AND :sampai AND p.status <> 'Dibatalkan'
    GROUP BY b.id_bahan, b.nama_bahan, b.satuan
    ORDER BY terpakai DESC LIMIT 12", $par);

/* 4. Rekap per kanal pesanan — ketiga subclass PESANAN. */
$kanal = jalankan($pdo, "
    SELECT p.tipe_pesanan,
           COUNT(*)                                            AS jml,
           COALESCE(SUM(t.total), 0)                           AS omzet
    FROM PESANAN p
    LEFT JOIN (SELECT id_pesanan, SUM(jumlah * harga_satuan) AS total
                 FROM DETAIL_PESANAN GROUP BY id_pesanan) t ON t.id_pesanan = p.id_pesanan
    WHERE p.waktu_pesan BETWEEN :dari AND :sampai AND p.status <> 'Dibatalkan'
    GROUP BY p.tipe_pesanan ORDER BY jml DESC", $par);

/* 5. Kinerja kurir. */
$kurir = jalankan($pdo, "
    SELECT pg.nama, c.nama_cabang,
           COUNT(*)                                                AS antaran,
           COUNT(*) FILTER (WHERE d.waktu_tiba IS NOT NULL)         AS tuntas,
           ROUND(AVG(EXTRACT(EPOCH FROM (d.waktu_tiba - d.waktu_berangkat)) / 60)
                 FILTER (WHERE d.waktu_tiba IS NOT NULL))           AS rata_menit
    FROM DELIVERY d
    JOIN PESANAN p ON p.id_pesanan  = d.id_pesanan
    JOIN PEGAWAI pg ON pg.id_pegawai = d.id_kurir
    JOIN CABANG  c  ON c.id_cabang   = pg.id_cabang
    WHERE p.waktu_pesan BETWEEN :dari AND :sampai
    GROUP BY pg.id_pegawai, pg.nama, c.nama_cabang
    ORDER BY antaran DESC", $par);

/* 6. Bukti harga dibekukan: harga pada pesanan dibanding harga berjalan. */
$buktiHarga = jalankan($pdo, "
    SELECT p.id_pesanan, p.waktu_pesan, m.nama_menu, dp.ukuran,
           dp.harga_satuan AS harga_saat_pesan,
           (SELECT rh.harga FROM RIWAYAT_HARGA rh
             WHERE rh.id_menu = dp.id_menu AND rh.ukuran = dp.ukuran
               AND CURRENT_DATE >= rh.tgl_mulai
               AND (rh.tgl_selesai IS NULL OR CURRENT_DATE <= rh.tgl_selesai)
             ORDER BY rh.tgl_mulai DESC LIMIT 1) AS harga_sekarang
    FROM DETAIL_PESANAN dp
    JOIN PESANAN p ON p.id_pesanan = dp.id_pesanan
    JOIN MENU    m ON m.id_menu    = dp.id_menu
    WHERE p.waktu_pesan BETWEEN :dari AND :sampai
    ORDER BY p.waktu_pesan DESC LIMIT 10", $par);

$judul = 'Laporan';
$basis = '..';
require __DIR__ . '/../layout/header.php';

/** Pembantu menggambar satu tabel laporan. */
function tabel(string $judul, string $catatan, array $kolom, array $baris): void
{ ?>
  <h2><?= e($judul) ?></h2>
  <p class="petunjuk" style="margin-top:-6px"><?= e($catatan) ?></p>
  <div class="tabel-bungkus" style="margin-bottom:18px">
    <table>
      <thead><tr><?php foreach ($kolom as $k): ?>
        <th class="<?= !empty($k['kanan']) ? 'angka-kanan' : '' ?>"><?= e($k['label']) ?></th>
      <?php endforeach; ?></tr></thead>
      <tbody>
      <?php if (!$baris): ?>
        <tr><td colspan="<?= count($kolom) ?>" class="kosong">Tidak ada data pada rentang ini.</td></tr>
      <?php endif; ?>
      <?php foreach ($baris as $b): ?>
        <tr><?php foreach ($kolom as $k):
            $v = $b[$k['field']] ?? null;
            $teks = isset($k['format']) ? $k['format']($v, $b) : e($v === null ? '—' : (string) $v); ?>
          <td class="<?= !empty($k['kanan']) ? 'angka-kanan' : '' ?>"><?= $teks ?></td>
        <?php endforeach; ?></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php }
?>

<div class="kepala">
  <div>
    <h1>Laporan</h1>
    <p class="keterangan">
      Setiap tabel di bawah menjawab satu mission objective dari Fase 1.
    </p>
  </div>
</div>

<form class="kartu baris-cari" method="get">
  <div class="bidang"><label for="dari">Dari tanggal</label>
    <input type="date" id="dari" name="dari" value="<?= e($dari) ?>"></div>
  <div class="bidang"><label for="sampai">Sampai tanggal</label>
    <input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>"></div>
  <div class="aksi">
    <button class="tombol tombol-utama" type="submit">Terapkan</button>
    <a class="tombol" href="laporan.php">Atur ulang</a>
  </div>
</form>

<?php
tabel('Penjualan per cabang',
      'Objektif Pelaporan: mengetahui cabang mana yang paling produktif.',
      [
        ['label'=>'Cabang','field'=>'nama_cabang'],
        ['label'=>'Jumlah pesanan','field'=>'jml_pesanan','kanan'=>true],
        ['label'=>'Omzet','field'=>'omzet','kanan'=>true,'format'=>fn($v)=>e(rupiah($v))],
        ['label'=>'Rata-rata per pesanan','field'=>'rata_pesanan','kanan'=>true,
         'format'=>fn($v)=>e(rupiah($v))],
      ], $penjualan);

tabel('Menu terlaris',
      'Objektif Pelaporan: mengetahui menu mana yang paling banyak terjual.',
      [
        ['label'=>'Menu','field'=>'nama_menu'],
        ['label'=>'Kategori','field'=>'kategori'],
        ['label'=>'Porsi terjual','field'=>'porsi','kanan'=>true],
        ['label'=>'Pendapatan','field'=>'pendapatan','kanan'=>true,'format'=>fn($v)=>e(rupiah($v))],
      ], $terlaris);

tabel('Pemakaian bahan baku',
      'Dihitung dari menu yang terjual dikalikan takaran pada tabel RESEP. '
    . 'Inilah jawaban atas masalah pertama di Fase 1, yaitu bahan baku yang tidak terlacak.',
      [
        ['label'=>'Bahan','field'=>'nama_bahan'],
        ['label'=>'Terpakai','field'=>'terpakai','kanan'=>true,
         'format'=>fn($v,$b)=>e(rtrim(rtrim((string)$v,'0'),'.')).' '.e($b['satuan'])],
        ['label'=>'Sisa stok seluruh cabang','field'=>'sisa','kanan'=>true,
         'format'=>fn($v,$b)=>e(rtrim(rtrim((string)$v,'0'),'.')).' '.e($b['satuan'])],
      ], $bahanTerpakai);

tabel('Rekap per kanal pesanan',
      'Ketiga kanal ini adalah subclass PESANAN pada ERD Fase 1: dine-in, takeaway, dan delivery.',
      [
        ['label'=>'Kanal','field'=>'tipe_pesanan'],
        ['label'=>'Jumlah pesanan','field'=>'jml','kanan'=>true],
        ['label'=>'Omzet','field'=>'omzet','kanan'=>true,'format'=>fn($v)=>e(rupiah($v))],
      ], $kanal);

tabel('Kinerja kurir',
      'Objektif Pelaporan: memantau kinerja pengantaran. Rata-rata menit dihitung '
    . 'dari selisih waktu berangkat dan waktu tiba.',
      [
        ['label'=>'Kurir','field'=>'nama'],
        ['label'=>'Cabang','field'=>'nama_cabang'],
        ['label'=>'Antaran','field'=>'antaran','kanan'=>true],
        ['label'=>'Tuntas','field'=>'tuntas','kanan'=>true],
        ['label'=>'Rata-rata','field'=>'rata_menit','kanan'=>true,
         'format'=>fn($v)=>$v===null?'—':e($v).' menit'],
      ], $kurir);

tabel('Bukti harga dibekukan (BR-09)',
      'Membandingkan harga yang tercatat pada pesanan dengan harga yang berlaku hari ini. '
    . 'Bila keduanya berbeda, itu justru bukti bahwa harga lama tidak ikut berubah.',
      [
        ['label'=>'Pesanan','field'=>'id_pesanan'],
        ['label'=>'Waktu','field'=>'waktu_pesan','format'=>fn($v)=>e(waktu($v,'d/m/Y'))],
        ['label'=>'Menu','field'=>'nama_menu'],
        ['label'=>'Ukuran','field'=>'ukuran'],
        ['label'=>'Harga saat dipesan','field'=>'harga_saat_pesan','kanan'=>true,
         'format'=>fn($v)=>e(rupiah($v))],
        ['label'=>'Harga hari ini','field'=>'harga_sekarang','kanan'=>true,
         'format'=>fn($v,$b)=>$v===null ? 'tidak dijual lagi'
            : (((float)$v !== (float)$b['harga_saat_pesan'])
               ? '<b style="color:var(--merah)">'.e(rupiah($v)).'</b>' : e(rupiah($v)))],
      ], $buktiHarga);
?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
