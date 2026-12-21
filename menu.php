<?php
/**
 * Katalog menu publik.
 *
 * Harga diambil dari RIWAYAT_HARGA yang periodenya mencakup hari ini, bukan
 * dari kolom harga tetap pada MENU. Itulah sebabnya rancangan Fase 1
 * memisahkan riwayat harga sebagai entitas tersendiri: harga lama tetap
 * tersimpan, sementara harga berjalan selalu dapat ditemukan kembali.
 */
require_once __DIR__ . '/lib/auth.php';

$kategori = $_GET['kategori'] ?? '';
$cari     = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT m.id_menu, m.nama_menu, m.deskripsi, m.kategori,
               pz.jenis_crust, pz.is_vegetarian,
               mn.volume_ml, mn.penyajian,
               pk.tgl_awal_promo, pk.tgl_akhir_promo
        FROM MENU m
        LEFT JOIN PIZZA   pz ON pz.id_menu = m.id_menu
        LEFT JOIN MINUMAN mn ON mn.id_menu = m.id_menu
        LEFT JOIN PAKET   pk ON pk.id_menu = m.id_menu
        WHERE m.status_aktif = TRUE";
$param = [];
if ($kategori !== '' && in_array($kategori, KATEGORI_MENU, true)) {
    $sql .= " AND m.kategori = :kat";
    $param[':kat'] = $kategori;
}
if ($cari !== '') {
    $sql .= " AND (m.nama_menu ILIKE :q OR m.deskripsi ILIKE :q)";
    $param[':q'] = '%' . $cari . '%';
}
$sql .= " ORDER BY m.kategori, m.nama_menu";

$stmt = $pdo->prepare($sql);
$stmt->execute($param);
$menu = $stmt->fetchAll();

// Harga berjalan untuk seluruh menu sekaligus, supaya tidak query berulang.
$harga = [];
foreach ($pdo->query("
    SELECT id_menu, ukuran, harga
    FROM RIWAYAT_HARGA
    WHERE CURRENT_DATE >= tgl_mulai
      AND (tgl_selesai IS NULL OR CURRENT_DATE <= tgl_selesai)
    ORDER BY id_menu,
             CASE ukuran WHEN 'S' THEN 1 WHEN 'M' THEN 2 WHEN 'L' THEN 3 ELSE 4 END
") as $h) {
    $harga[$h['id_menu']][$h['ukuran']] = $h['harga'];
}

// Isi paket, supaya pengunjung tahu apa saja di dalamnya.
$isiPaket = [];
foreach ($pdo->query("
    SELECT pi.id_paket, m.nama_menu, pi.jumlah
    FROM PAKET_ITEM pi JOIN MENU m ON m.id_menu = pi.id_menu
    ORDER BY pi.id_paket, m.nama_menu
") as $r) {
    $isiPaket[$r['id_paket']][] = $r['jumlah'] . '× ' . $r['nama_menu'];
}

$judul = 'Menu';
$basis = '.';
require __DIR__ . '/layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Menu PizzaNova</h1>
    <p class="keterangan">
      <?= count($menu) ?> menu aktif. Harga yang ditampilkan adalah harga yang
      berlaku hari ini.
  </div>
  <div class="aksi"><a class="tombol tombol-utama" href="pesan.php">Pesan sekarang</a></div>
</div>

<form class="kartu baris-cari" method="get">
  <div class="bidang" style="flex:1">
    <label for="q">Cari menu</label>
    <input type="text" id="q" name="q" value="<?= e($cari) ?>" placeholder="Nama atau bahan">
  </div>
  <div class="bidang">
    <label for="kategori">Kategori</label>
    <select id="kategori" name="kategori">
      <option value="">Semua kategori</option>
      <?php foreach (KATEGORI_MENU as $k): ?>
        <option value="<?= e($k) ?>" <?= $kategori === $k ? 'selected' : '' ?>><?= e($k) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="aksi">
    <button class="tombol tombol-utama" type="submit">Terapkan</button>
    <a class="tombol" href="menu.php">Atur ulang</a>
  </div>
</form>

<?php if (!$menu): ?>
  <div class="kartu"><p class="kosong">Tidak ada menu yang cocok dengan pencarian itu.</p></div>
<?php endif; ?>

<div class="kisi-3">
  <?php foreach ($menu as $m): ?>
    <div class="kartu-menu">
      <div class="ikon"><?= svg_kategori($m['kategori'], 42) ?></div>
      <div class="nama"><?= e($m['nama_menu']) ?></div>
      <span class="lencana"><?= e($m['kategori']) ?></span>
      <div class="desk">
        <?= e($m['deskripsi'] ?? '') ?>
        <?php if ($m['kategori'] === 'Pizza' && $m['jenis_crust']): ?>
          <br><small>Crust <?= e($m['jenis_crust']) ?><?=
            $m['is_vegetarian'] ? ' · vegetarian' : '' ?></small>
        <?php elseif ($m['kategori'] === 'Minuman' && $m['volume_ml']): ?>
          <br><small><?= (int) $m['volume_ml'] ?> ml · disajikan <?= e(strtolower($m['penyajian'])) ?></small>
        <?php elseif ($m['kategori'] === 'Paket' && !empty($isiPaket[$m['id_menu']])): ?>
          <br><small>Isi: <?= e(implode(', ', $isiPaket[$m['id_menu']])) ?></small>
          <?php if ($m['tgl_akhir_promo']): ?>
            <br><small>Promo sampai <?= e(waktu($m['tgl_akhir_promo'], 'd/m/Y')) ?></small>
          <?php endif; ?>
        <?php endif; ?>
      </div>
      <div class="harga">
        <?php if (empty($harga[$m['id_menu']])): ?>
          <span>harga belum ditetapkan</span>
        <?php else: foreach ($harga[$m['id_menu']] as $uk => $hg): ?>
          <span><?= $uk === 'STD' ? '' : e($uk) . ' ' ?><?= rupiah($hg) ?></span>
        <?php endforeach; endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
