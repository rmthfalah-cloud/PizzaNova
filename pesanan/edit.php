<?php
/**
 * UPDATE — Form ubah pesanan.
 *
 * Menampilkan data lama lebih dahulu, lalu menyimpan perubahan status,
 * catatan, pelanggan, dan item pesanan. Seluruh perubahan dijalankan dalam
 * satu transaksi.
 */
require_once __DIR__ . '/../config/db.php';

$idPesanan = trim($_GET['id'] ?? $_POST['id_pesanan'] ?? '');

if ($idPesanan === '') {
    set_pesan('gagal', 'Nomor pesanan tidak diberikan.');
    header('Location: index.php');
    exit;
}

// ------------------------------------------------------- Ambil data lama
$stmt = $pdo->prepare("SELECT * FROM PESANAN WHERE id_pesanan = :id");
$stmt->execute([':id' => $idPesanan]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    set_pesan('gagal', "Pesanan {$idPesanan} tidak ditemukan.");
    header('Location: index.php');
    exit;
}

// --------------------------------------------------------- Data referensi
$pelangganList = $pdo->query("SELECT id_pelanggan, nama, no_hp FROM PELANGGAN ORDER BY nama")->fetchAll();
$menuList      = $pdo->query(
    "SELECT id_menu, nama_menu, kategori FROM MENU WHERE status_aktif = TRUE ORDER BY kategori, nama_menu"
)->fetchAll();

$galat = [];

// ------------------------------------------------------------- Proses simpan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $statusBaru    = trim($_POST['status'] ?? '');
    $catatanBaru   = trim($_POST['catatan'] ?? '');
    $pelangganBaru = trim($_POST['id_pelanggan'] ?? '');

    $menuDipilih = $_POST['id_menu'] ?? [];
    $jumlahInput = $_POST['jumlah']  ?? [];
    $ukuranInput = $_POST['ukuran']  ?? [];

    if (!in_array($statusBaru, STATUS_PESANAN, true)) {
        $galat[] = 'Status pesanan tidak sah.';
    }
    if ($pesanan['tipe_pesanan'] === 'Delivery' && $pelangganBaru === '') {
        $galat[] = 'Pesanan delivery wajib memiliki pelanggan terdaftar (aturan BR-05).';
    }

    $itemBersih = [];
    foreach ($menuDipilih as $i => $idMenu) {
        $idMenu = trim((string) $idMenu);
        if ($idMenu === '') {
            continue;
        }

        $jumlah = (int) ($jumlahInput[$i] ?? 0);
        $ukuran = trim((string) ($ukuranInput[$i] ?? 'STD'));

        if ($jumlah < 1) {
            $galat[] = 'Jumlah pada item baris ' . ($i + 1) . ' harus lebih dari nol.';
            continue;
        }
        if (!in_array($ukuran, UKURAN_MENU, true)) {
            $galat[] = 'Ukuran pada item baris ' . ($i + 1) . ' tidak sah.';
            continue;
        }

        $harga = harga_berlaku($pdo, $idMenu, $ukuran);
        if ($harga === null) {
            $galat[] = 'Menu pada baris ' . ($i + 1) . " belum memiliki harga berlaku untuk ukuran {$ukuran}.";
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

    if (!$galat) {
        try {
            $pdo->beginTransaction();

            $sqlUpdate = "UPDATE PESANAN
                          SET status = :status,
                              catatan = :catatan,
                              id_pelanggan = :pelanggan
                          WHERE id_pesanan = :id";

            $pdo->prepare($sqlUpdate)->execute([
                ':status'    => $statusBaru,
                ':catatan'   => $catatanBaru !== '' ? $catatanBaru : null,
                ':pelanggan' => $pelangganBaru !== '' ? $pelangganBaru : null,
                ':id'        => $idPesanan,
            ]);

            // Item lama dihapus, lalu ditulis ulang dengan nomor urut baru.
            $pdo->prepare("DELETE FROM DETAIL_PESANAN WHERE id_pesanan = :id")
                ->execute([':id' => $idPesanan]);

            $stmtDetail = $pdo->prepare(
                "INSERT INTO DETAIL_PESANAN
                   (id_pesanan, no_item, id_menu, jumlah, ukuran, harga_satuan)
                 VALUES
                   (:id_pesanan, :no_item, :id_menu, :jumlah, :ukuran, :harga)"
            );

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

            set_pesan('sukses', "Pesanan {$idPesanan} berhasil diperbarui.");
            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $galat[] = 'Gagal memperbarui: ' . $e->getMessage();
        }
    }
}

// ------------------------------------------------- Ambil item untuk form
$stmtItem = $pdo->prepare(
    "SELECT dp.no_item, dp.id_menu, dp.jumlah, dp.ukuran, dp.harga_satuan, m.nama_menu
     FROM DETAIL_PESANAN dp
     JOIN MENU m ON dp.id_menu = m.id_menu
     WHERE dp.id_pesanan = :id
     ORDER BY dp.no_item"
);
$stmtItem->execute([':id' => $idPesanan]);
$itemList = $stmtItem->fetchAll();

$judul = 'Ubah Pesanan';
$basis = '..';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Ubah Pesanan <?= e($idPesanan) ?></h1>
    <p class="keterangan">
      Dibuat <?= e(date('d/m/Y H:i', strtotime($pesanan['waktu_pesan']))) ?> ·
      tipe <?= e($pesanan['tipe_pesanan']) ?>
    </p>
  </div>
  <a class="tombol" href="index.php">Kembali</a>
</div>

<?php if ($galat): ?>
  <div class="galat">
    <b>Perubahan belum dapat disimpan:</b>
    <ul>
      <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" action="edit.php" id="form-pesanan">
  <input type="hidden" name="id_pesanan" value="<?= e($idPesanan) ?>">

  <div class="kartu">
    <h2>Informasi Pesanan</h2>

    <div class="baris">
      <div class="bidang">
        <label for="status">Status <span class="wajib">*</span></label>
        <select id="status" name="status" required>
          <?php foreach (STATUS_PESANAN as $s): ?>
            <option value="<?= e($s) ?>" <?= $pesanan['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
        <span class="petunjuk">Alur: Diterima → Diproses → Siap → (Diantar) → Selesai.</span>
      </div>

      <div class="bidang">
        <label for="id_pelanggan">Pelanggan</label>
        <select id="id_pelanggan" name="id_pelanggan">
          <option value="">— tanpa pelanggan (anonim) —</option>
          <?php foreach ($pelangganList as $p): ?>
            <option value="<?= e($p['id_pelanggan']) ?>" <?= $pesanan['id_pelanggan'] === $p['id_pelanggan'] ? 'selected' : '' ?>>
              <?= e($p['nama']) ?> — <?= e($p['no_hp']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="bidang">
      <label for="catatan">Catatan</label>
      <textarea id="catatan" name="catatan" rows="2"><?= e($pesanan['catatan'] ?? '') ?></textarea>
    </div>
  </div>

  <div class="kartu">
    <h2>Item Pesanan</h2>
    <p class="petunjuk" style="margin-bottom:14px">
      Harga satuan dihitung ulang dari harga yang berlaku saat perubahan disimpan.
    </p>

    <div id="daftar-item">
      <?php
      $barisAwal = $itemList ?: [['id_menu' => '', 'jumlah' => 1, 'ukuran' => 'STD']];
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
    <button type="submit" class="tombol tombol-utama">Simpan Perubahan</button>
    <a class="tombol" href="index.php">Batal</a>
  </div>
</form>

<script>
function tambahBaris() {
  var daftar = document.getElementById('daftar-item');
  var baru   = daftar.firstElementChild.cloneNode(true);
  baru.querySelectorAll('select, input').forEach(function (el) {
    if (el.tagName === 'INPUT') { el.value = 1; } else { el.selectedIndex = 0; }
  });
  daftar.appendChild(baru);
}

function hapusBaris(tombol) {
  var daftar = document.getElementById('daftar-item');
  if (daftar.children.length > 1) {
    tombol.closest('.item-baris').remove();
  } else {
    alert('Pesanan harus memuat minimal satu item.');
  }
}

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
