<?php
/**
 * CREATE — Form tambah pesanan beserta item menunya.
 *
 * Pesanan dan detailnya disimpan dalam satu transaksi, supaya tidak pernah ada
 * pesanan yang tersimpan tanpa item (aturan bisnis BR-07).
 * Harga satuan diambil dari RIWAYAT_HARGA yang berlaku hari ini (BR-09).
 */
require_once __DIR__ . '/../config/db.php';

// --------------------------------------------------------- Data referensi
$cabangList    = $pdo->query("SELECT id_cabang, nama_cabang FROM CABANG ORDER BY nama_cabang")->fetchAll();
$pelangganList = $pdo->query("SELECT id_pelanggan, nama, no_hp FROM PELANGGAN ORDER BY nama")->fetchAll();
$menuList      = $pdo->query(
    "SELECT id_menu, nama_menu, kategori FROM MENU WHERE status_aktif = TRUE ORDER BY kategori, nama_menu"
)->fetchAll();

// Kasir dibaca dari subclass KASIR, digabung dengan nama pada superclass PEGAWAI.
$kasirList = $pdo->query(
    "SELECT k.id_pegawai, pg.nama, pg.id_cabang
     FROM KASIR k
     JOIN PEGAWAI pg ON k.id_pegawai = pg.id_pegawai
     ORDER BY pg.nama"
)->fetchAll();

$galat = [];
$isi   = [
    'id_cabang'    => '',
    'id_kasir'     => '',
    'id_pelanggan' => '',
    'tipe_pesanan' => 'Dine-in',
    'catatan'      => '',
];
$itemIsi = [];

// ------------------------------------------------------------- Proses simpan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $isi['id_cabang']    = trim($_POST['id_cabang'] ?? '');
    $isi['id_kasir']     = trim($_POST['id_kasir'] ?? '');
    $isi['id_pelanggan'] = trim($_POST['id_pelanggan'] ?? '');
    $isi['tipe_pesanan'] = trim($_POST['tipe_pesanan'] ?? '');
    $isi['catatan']      = trim($_POST['catatan'] ?? '');

    $menuDipilih = $_POST['id_menu'] ?? [];
    $jumlahInput = $_POST['jumlah']  ?? [];
    $ukuranInput = $_POST['ukuran']  ?? [];

    // ---------------------------------------------------------- Validasi
    if ($isi['id_cabang'] === '') {
        $galat[] = 'Cabang wajib dipilih.';
    }
    if ($isi['id_kasir'] === '') {
        $galat[] = 'Kasir wajib dipilih.';
    }
    if (!in_array($isi['tipe_pesanan'], TIPE_PESANAN, true)) {
        $galat[] = 'Tipe pesanan tidak sah.';
    }
    if ($isi['tipe_pesanan'] === 'Delivery' && $isi['id_pelanggan'] === '') {
        $galat[] = 'Pesanan delivery wajib memiliki pelanggan terdaftar (aturan BR-05).';
    }

    // Item dikumpulkan dan diperiksa satu per satu.
    $itemBersih = [];
    foreach ($menuDipilih as $i => $idMenu) {
        $idMenu = trim((string) $idMenu);
        if ($idMenu === '') {
            continue;   // baris kosong diabaikan
        }

        $jumlah = (int) ($jumlahInput[$i] ?? 0);
        $ukuran = trim((string) ($ukuranInput[$i] ?? 'STD'));

        if ($jumlah < 1) {
            $galat[] = "Jumlah pada item baris " . ($i + 1) . " harus lebih dari nol.";
            continue;
        }
        if (!in_array($ukuran, UKURAN_MENU, true)) {
            $galat[] = "Ukuran pada item baris " . ($i + 1) . " tidak sah.";
            continue;
        }

        $harga = harga_berlaku($pdo, $idMenu, $ukuran);
        if ($harga === null) {
            $galat[] = "Menu pada baris " . ($i + 1) . " belum memiliki harga berlaku untuk ukuran {$ukuran}.";
            continue;
        }

        $itemBersih[] = [
            'id_menu'      => $idMenu,
            'jumlah'       => $jumlah,
            'ukuran'       => $ukuran,
            'harga_satuan' => $harga,
        ];
    }

    if (!$itemBersih) {
        $galat[] = 'Pesanan harus memuat minimal satu item menu.';
    }

    $itemIsi = $itemBersih;

    // ------------------------------------------------------------- Simpan
    if (!$galat) {
        try {
            $pdo->beginTransaction();

            $idPesanan = id_pesanan_baru($pdo);

            $sqlPesanan = "INSERT INTO PESANAN
                             (id_pesanan, waktu_pesan, status, catatan,
                              tipe_pesanan, id_cabang, id_pelanggan, id_kasir)
                           VALUES
                             (:id_pesanan, CURRENT_TIMESTAMP, 'Diterima', :catatan,
                              :tipe, :cabang, :pelanggan, :kasir)";

            $pdo->prepare($sqlPesanan)->execute([
                ':id_pesanan' => $idPesanan,
                ':catatan'    => $isi['catatan'] !== '' ? $isi['catatan'] : null,
                ':tipe'       => $isi['tipe_pesanan'],
                ':cabang'     => $isi['id_cabang'],
                ':pelanggan'  => $isi['id_pelanggan'] !== '' ? $isi['id_pelanggan'] : null,
                ':kasir'      => $isi['id_kasir'],
            ]);

            $sqlDetail = "INSERT INTO DETAIL_PESANAN
                            (id_pesanan, no_item, id_menu, jumlah, ukuran, harga_satuan)
                          VALUES
                            (:id_pesanan, :no_item, :id_menu, :jumlah, :ukuran, :harga)";
            $stmtDetail = $pdo->prepare($sqlDetail);

            foreach ($itemBersih as $urut => $item) {
                $stmtDetail->execute([
                    ':id_pesanan' => $idPesanan,
                    ':no_item'    => $urut + 1,
                    ':id_menu'    => $item['id_menu'],
                    ':jumlah'     => $item['jumlah'],
                    ':ukuran'     => $item['ukuran'],
                    ':harga'      => $item['harga_satuan'],
                ]);
            }

            $pdo->commit();

            set_pesan('sukses', "Pesanan {$idPesanan} berhasil disimpan beserta " . count($itemBersih) . ' item.');
            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $galat[] = 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
}

$judul = 'Tambah Pesanan';
$basis = '..';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Tambah Pesanan</h1>
    <p class="keterangan">
      Harga satuan diambil otomatis dari harga menu yang berlaku hari ini.
    </p>
  </div>
  <a class="tombol" href="index.php">Kembali</a>
</div>

<?php if ($galat): ?>
  <div class="galat">
    <b>Pesanan belum dapat disimpan:</b>
    <ul>
      <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" action="create.php" id="form-pesanan">

  <div class="kartu">
    <h2>Informasi Pesanan</h2>

    <div class="baris">
      <div class="bidang">
        <label for="id_cabang">Cabang <span class="wajib">*</span></label>
        <select id="id_cabang" name="id_cabang" required>
          <option value="">— pilih cabang —</option>
          <?php foreach ($cabangList as $c): ?>
            <option value="<?= e($c['id_cabang']) ?>" <?= $isi['id_cabang'] === $c['id_cabang'] ? 'selected' : '' ?>>
              <?= e($c['nama_cabang']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="bidang">
        <label for="id_kasir">Kasir <span class="wajib">*</span></label>
        <select id="id_kasir" name="id_kasir" required>
          <option value="">— pilih kasir —</option>
          <?php foreach ($kasirList as $k): ?>
            <option value="<?= e($k['id_pegawai']) ?>" <?= $isi['id_kasir'] === $k['id_pegawai'] ? 'selected' : '' ?>>
              <?= e($k['nama']) ?> (<?= e($k['id_cabang']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="baris">
      <div class="bidang">
        <label for="tipe_pesanan">Tipe pesanan <span class="wajib">*</span></label>
        <select id="tipe_pesanan" name="tipe_pesanan" required>
          <?php foreach (TIPE_PESANAN as $t): ?>
            <option value="<?= e($t) ?>" <?= $isi['tipe_pesanan'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="bidang">
        <label for="id_pelanggan">Pelanggan</label>
        <select id="id_pelanggan" name="id_pelanggan">
          <option value="">— tanpa pelanggan (anonim) —</option>
          <?php foreach ($pelangganList as $p): ?>
            <option value="<?= e($p['id_pelanggan']) ?>" <?= $isi['id_pelanggan'] === $p['id_pelanggan'] ? 'selected' : '' ?>>
              <?= e($p['nama']) ?> — <?= e($p['no_hp']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <span class="petunjuk">Wajib diisi bila tipe pesanan Delivery.</span>
      </div>
    </div>

    <div class="bidang">
      <label for="catatan">Catatan</label>
      <textarea id="catatan" name="catatan" rows="2"
                placeholder="Contoh: tanpa basil, potong 8 bagian"><?= e($isi['catatan']) ?></textarea>
    </div>
  </div>

  <div class="kartu">
    <h2>Item Pesanan</h2>
    <p class="petunjuk" style="margin-bottom:14px">
      Minimal satu item. Baris yang menunya dikosongkan akan diabaikan.
    </p>

    <div id="daftar-item">
      <?php
      // Saat form dimuat ulang karena galat, item yang sudah diisi dipertahankan.
      $barisAwal = $itemIsi ?: [['id_menu' => '', 'jumlah' => 1, 'ukuran' => 'STD']];
      foreach ($barisAwal as $item):
      ?>
      <div class="item-baris">
        <div class="bidang">
          <label>Menu</label>
          <select name="id_menu[]">
            <option value="">— pilih menu —</option>
            <?php foreach ($menuList as $m): ?>
              <option value="<?= e($m['id_menu']) ?>" <?= ($item['id_menu'] ?? '') === $m['id_menu'] ? 'selected' : '' ?>>
                <?= e($m['nama_menu']) ?> (<?= e($m['kategori']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="bidang">
          <label>Ukuran</label>
          <select name="ukuran[]">
            <?php foreach (UKURAN_MENU as $u): ?>
              <option value="<?= e($u) ?>" <?= ($item['ukuran'] ?? 'STD') === $u ? 'selected' : '' ?>><?= e($u) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="bidang">
          <label>Jumlah</label>
          <input type="number" name="jumlah[]" min="1" value="<?= (int) ($item['jumlah'] ?? 1) ?>">
        </div>
        <button type="button" class="tombol tombol-bahaya" onclick="hapusBaris(this)">Hapus</button>
      </div>
      <?php endforeach; ?>
    </div>

    <button type="button" class="tombol" onclick="tambahBaris()">+ Tambah item</button>
  </div>

  <div class="aksi-form">
    <button type="submit" class="tombol tombol-utama">Simpan Pesanan</button>
    <a class="tombol" href="index.php">Batal</a>
  </div>
</form>

<script>
/* Menambah satu baris item dengan menyalin baris pertama lalu mengosongkannya. */
function tambahBaris() {
  var daftar = document.getElementById('daftar-item');
  var baru   = daftar.firstElementChild.cloneNode(true);
  baru.querySelectorAll('select, input').forEach(function (el) {
    if (el.tagName === 'INPUT') { el.value = 1; } else { el.selectedIndex = 0; }
  });
  daftar.appendChild(baru);
}

/* Menghapus satu baris item, tetapi selalu menyisakan minimal satu baris. */
function hapusBaris(tombol) {
  var daftar = document.getElementById('daftar-item');
  if (daftar.children.length > 1) {
    tombol.closest('.item-baris').remove();
  } else {
    alert('Pesanan harus memuat minimal satu item.');
  }
}

/* Validasi sederhana sebelum form dikirim ke server. */
document.getElementById('form-pesanan').addEventListener('submit', function (ev) {
  var adaItem = false;
  document.querySelectorAll('select[name="id_menu[]"]').forEach(function (el) {
    if (el.value !== '') { adaItem = true; }
  });
  if (!adaItem) {
    ev.preventDefault();
    alert('Pilih minimal satu menu sebelum menyimpan pesanan.');
  }
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
