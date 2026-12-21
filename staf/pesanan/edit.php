<?php
/**
 * UPDATE — mengubah pesanan.
 *
 * Data lama ditampilkan lebih dahulu, sesuai ketentuan panduan tugas. Yang
 * dapat diubah: status, catatan, pelanggan, dan item pesanan. Nomor pesanan,
 * cabang, dan kanal tidak diubah di sini karena akan mengubah baris subclass.
 *
 * Saat item diubah, baris DETAIL_PESANAN lama dihapus lalu ditulis ulang di
 * dalam satu transaksi. Harga satuan dibaca ulang dari RIWAYAT_HARGA hanya
 * untuk item yang baru ditambahkan; item lama mempertahankan harga bekunya.
 */
require_once __DIR__ . '/../../lib/auth.php';
wajib_akses('pesanan', '../..');

$id = trim((string) ($_GET['id'] ?? ''));
if ($id === '') {
    set_pesan('gagal', 'Nomor pesanan tidak diberikan.');
    header('Location: index.php'); exit;
}

$q = $pdo->prepare("
    SELECT p.*, c.nama_cabang, pl.nama AS nama_pelanggan, pl.no_hp AS hp_pelanggan
    FROM PESANAN p
    JOIN CABANG c          ON c.id_cabang     = p.id_cabang
    LEFT JOIN PELANGGAN pl ON pl.id_pelanggan = p.id_pelanggan
    WHERE p.id_pesanan = :id");
$q->execute([':id' => $id]);
$pesanan = $q->fetch();
if (!$pesanan) {
    set_pesan('gagal', "Pesanan {$id} tidak ditemukan.");
    header('Location: index.php'); exit;
}

$qi = $pdo->prepare("SELECT dp.*, m.nama_menu FROM DETAIL_PESANAN dp
                     JOIN MENU m ON m.id_menu = dp.id_menu
                     WHERE dp.id_pesanan = :id ORDER BY dp.no_item");
$qi->execute([':id' => $id]);
$itemLama = $qi->fetchAll();

$daftarMenu    = daftar_menu_aktif($pdo);
$pelangganLama = $pdo->query("SELECT id_pelanggan, nama, no_hp FROM PELANGGAN ORDER BY nama")->fetchAll();
$galat = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status  = trim((string) ($_POST['status'] ?? ''));
    $catatan = trim((string) ($_POST['catatan'] ?? ''));
    $nama    = trim((string) ($_POST['nama_pelanggan'] ?? ''));
    $noHp    = trim((string) ($_POST['no_hp'] ?? ''));

    if (!in_array($status, STATUS_PESANAN, true)) { $galat[] = 'Status pesanan tidak sah.'; }

    $item = [];
    foreach (($_POST['menu'] ?? []) as $i => $idMenu) {
        $idMenu = trim((string) $idMenu);
        if ($idMenu === '') { continue; }
        $uk  = trim((string) ($_POST['ukuran'][$i] ?? ''));
        $jml = (int) ($_POST['jumlah'][$i] ?? 0);
        $hgl = $_POST['harga_lama'][$i] ?? '';
        $ct  = trim((string) ($_POST['catatan_item'][$i] ?? ''));
        if (!in_array($uk, UKURAN_MENU, true)) { $galat[] = 'Ukuran salah satu item tidak sah.'; continue; }
        if ($jml < 1) { $galat[] = 'Jumlah setiap item harus lebih dari nol.'; continue; }
        $item[] = ['menu'=>$idMenu, 'ukuran'=>$uk, 'jumlah'=>$jml,
                   'harga_lama'=>($hgl !== '' ? (float) $hgl : null), 'catatan'=>$ct];
    }
    if (!$item) { $galat[] = 'Pesanan harus tetap memuat sekurang-kurangnya satu item (BR-07).'; }

    if ($pesanan['tipe_pesanan'] === 'Delivery' && ($nama === '' || $noHp === '')) {
        $galat[] = 'Pesanan Delivery wajib tetap terhubung ke pelanggan terdaftar (BR-05).';
    }
    if ($nama !== '' && $noHp === '') {
        $galat[] = 'Nomor HP wajib diisi bila nama pelanggan diisi.';
    }

    if (!$galat) {
        try {
            $pdo->beginTransaction();

            $idPelanggan = null;
            if ($nama !== '' && $noHp !== '') {
                $idPelanggan = pelanggan_cari_atau_buat($pdo, $nama, $noHp);
            }

            $pdo->prepare("UPDATE PESANAN SET status = :st, catatan = :ct, id_pelanggan = :pl
                           WHERE id_pesanan = :id")
                ->execute([':st'=>$status, ':ct'=>$catatan !== '' ? $catatan : null,
                           ':pl'=>$idPelanggan, ':id'=>$id]);

            // Item ditulis ulang seluruhnya agar penomoran no_item tetap rapat.
            $pdo->prepare("DELETE FROM DETAIL_PESANAN WHERE id_pesanan = :id")->execute([':id'=>$id]);
            $ins = $pdo->prepare(
                "INSERT INTO DETAIL_PESANAN (id_pesanan, no_item, id_menu, jumlah,
                                             ukuran, harga_satuan, catatan)
                 VALUES (:id, :no, :mn, :jm, :uk, :hg, :ct)");
            $no = 0;
            foreach ($item as $it) {
                // Item lama memakai harga bekunya; item baru membaca harga hari ini.
                $hg = $it['harga_lama'] ?? harga_berlaku($pdo, $it['menu'], $it['ukuran']);
                if ($hg === null) {
                    throw new RuntimeException("Menu {$it['menu']} ukuran {$it['ukuran']} "
                                             . "belum memiliki harga yang berlaku.");
                }
                $ins->execute([':id'=>$id, ':no'=>++$no, ':mn'=>$it['menu'], ':jm'=>$it['jumlah'],
                               ':uk'=>$it['ukuran'], ':hg'=>$hg,
                               ':ct'=>$it['catatan'] !== '' ? $it['catatan'] : null]);
            }

            // Meja dilepas kembali bila pesanan dine-in sudah selesai atau dibatalkan.
            if ($pesanan['tipe_pesanan'] === 'Dine-in'
                && in_array($status, ['Selesai', 'Dibatalkan'], true)) {
                $pdo->prepare("UPDATE MEJA SET status = 'Kosong'
                               WHERE (id_cabang, no_meja) IN
                                     (SELECT id_cabang, no_meja FROM DINE_IN WHERE id_pesanan = :id)")
                    ->execute([':id'=>$id]);
            }

            $pdo->commit();
            set_pesan('sukses', "Pesanan {$id} diperbarui dengan {$no} item.");
            header('Location: detail.php?id=' . urlencode($id));
            exit;

        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $galat[] = 'Perubahan tidak dapat disimpan: ' . $ex->getMessage();
        }
    }
}

$judul = 'Ubah Pesanan';
$basis = '../..';
require __DIR__ . '/../../layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Ubah Pesanan <?= e($id) ?></h1>
    <p class="keterangan">
      <?= e($pesanan['tipe_pesanan']) ?> di <?= e($pesanan['nama_cabang']) ?> ·
      dibuat <?= e(waktu($pesanan['waktu_pesan'])) ?>
    </p>
  </div>
  <div class="aksi">
    <a class="tombol" href="detail.php?id=<?= urlencode($id) ?>">Lihat detail</a>
    <a class="tombol" href="index.php">Kembali</a>
  </div>
</div>

<?php if ($galat): ?>
  <div class="pesan gagal"><?= e(implode(' ', $galat)) ?></div>
<?php endif; ?>

<form method="post" id="form-ubah">

  <div class="kartu">
    <h3>Data pesanan</h3>
    <div class="kisi-form">
      <div class="bidang">
        <label for="status">Status <span class="wajib">*</span></label>
        <select id="status" name="status" required>
          <?php foreach (STATUS_PESANAN as $s): ?>
            <option value="<?= e($s) ?>"
              <?= ($_POST['status'] ?? $pesanan['status'])===$s?'selected':'' ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
        <small>Alur: Diterima → Diproses → Siap → (Diantar) → Selesai</small>
      </div>
      <div class="bidang">
        <label for="nama_pelanggan">Nama pelanggan</label>
        <input type="text" id="nama_pelanggan" name="nama_pelanggan" list="saran-pelanggan"
               maxlength="100" autocomplete="off"
               value="<?= e($_POST['nama_pelanggan'] ?? $pesanan['nama_pelanggan'] ?? '') ?>">
        <datalist id="saran-pelanggan">
          <?php foreach ($pelangganLama as $p): ?>
            <option value="<?= e($p['nama']) ?>"><?= e($p['no_hp']) ?></option>
          <?php endforeach; ?>
        </datalist>
        <small>Boleh diketik bebas, termasuk nama yang belum terdaftar.</small>
      </div>
      <div class="bidang">
        <label for="no_hp">Nomor HP</label>
        <input type="text" id="no_hp" name="no_hp" maxlength="15" autocomplete="off"
               value="<?= e($_POST['no_hp'] ?? $pesanan['hp_pelanggan'] ?? '') ?>">
        <small id="info-hp"></small>
      </div>
      <div class="bidang" style="grid-column:1/-1">
        <label for="catatan">Catatan</label>
        <textarea id="catatan" name="catatan" rows="2" maxlength="255"><?=
          e($_POST['catatan'] ?? $pesanan['catatan'] ?? '') ?></textarea>
      </div>
    </div>
  </div>

  <div class="kartu">
    <h3>Item pesanan</h3>
    <p class="petunjuk" style="margin-top:-4px">
      Item yang sudah ada mempertahankan harga bekunya. Item baru memakai harga
      yang berlaku hari ini.
    </p>
    <div id="daftar-item"></div>
    <div class="aksi" style="margin-top:9px">
      <button type="button" class="tombol" id="tambah-item">+ Tambah item</button>
      <span class="petunjuk" id="taksir"></span>
    </div>
  </div>

  <div class="aksi">
    <button class="tombol tombol-utama" type="submit">Simpan Perubahan</button>
    <a class="tombol" href="detail.php?id=<?= urlencode($id) ?>">Batal</a>
  </div>
</form>

<script>
const MENU      = <?= json_encode($daftarMenu, JSON_UNESCAPED_UNICODE) ?>;
const ITEM_LAMA = <?= json_encode($itemLama, JSON_UNESCAPED_UNICODE) ?>;
const PELANGGAN = <?= json_encode($pelangganLama, JSON_UNESCAPED_UNICODE) ?>;

const wadah = document.getElementById('daftar-item');

function opsiMenu(terpilih) {
  let h = '<option value="">— pilih menu —</option>', kat = '';
  MENU.forEach(m => {
    const v = m.id_menu + '|' + m.ukuran;
    if (m.kategori !== kat) { if (kat) h += '</optgroup>';
      h += '<optgroup label="' + m.kategori + '">'; kat = m.kategori; }
    h += '<option value="' + v + '"' + (v === terpilih ? ' selected' : '') + '>'
       + m.nama_menu + (m.ukuran === 'STD' ? '' : ' (' + m.ukuran + ')')
       + ' — Rp' + Number(m.harga).toLocaleString('id-ID') + '</option>';
  });
  if (kat) h += '</optgroup>';
  return h;
}

function barisItem(idMenu, ukuran, jumlah, hargaLama, catatan) {
  const terpilih = (idMenu && ukuran) ? idMenu + '|' + ukuran : '';
  const d = document.createElement('div');
  d.className = 'kisi-form baris-item';
  d.style.marginBottom = '9px';
  d.innerHTML =
    '<div class="bidang" style="grid-column:span 2"><label>Menu dan ukuran</label>' +
      '<select class="pilih-menu">' + opsiMenu(terpilih) + '</select>' +
      '<input type="hidden" name="menu[]"><input type="hidden" name="ukuran[]">' +
      '<input type="hidden" name="harga_lama[]" value="' + (hargaLama || '') + '">' +
      (hargaLama ? '<small>Harga beku Rp' + Number(hargaLama).toLocaleString('id-ID') + '</small>' : '') +
    '</div>' +
    '<div class="bidang"><label>Jumlah</label>' +
      '<input type="number" name="jumlah[]" min="1" max="99" value="' + (jumlah || 1) + '"></div>' +
    '<div class="bidang"><label>Catatan item</label>' +
      '<input type="text" name="catatan_item[]" maxlength="255" value="' +
      (catatan ? String(catatan).replace(/"/g, '&quot;') : '') + '"></div>' +
    '<div class="bidang"><label>&nbsp;</label>' +
      '<button type="button" class="tombol bahaya hapus-item">Hapus</button></div>';
  return d;
}

function sinkron() {
  let total = 0;
  wadah.querySelectorAll('.baris-item').forEach(b => {
    const [idm, uk] = (b.querySelector('.pilih-menu').value || '|').split('|');
    b.querySelector('input[name="menu[]"]').value   = idm;
    b.querySelector('input[name="ukuran[]"]').value = uk;
    const hl  = b.querySelector('input[name="harga_lama[]"]');
    const jml = parseInt(b.querySelector('input[name="jumlah[]"]').value || '0', 10);
    const m   = MENU.find(x => x.id_menu === idm && x.ukuran === uk);
    const hrg = hl.value ? Number(hl.value) : (m ? Number(m.harga) : 0);
    if (jml > 0) total += hrg * jml;
  });
  document.getElementById('taksir').textContent =
    total > 0 ? 'Perkiraan subtotal: Rp' + total.toLocaleString('id-ID') : '';
}

document.getElementById('tambah-item').addEventListener('click', () => {
  wadah.appendChild(barisItem()); sinkron();
});
wadah.addEventListener('click', ev => {
  if (ev.target.classList.contains('hapus-item')) {
    if (wadah.querySelectorAll('.baris-item').length > 1) ev.target.closest('.baris-item').remove();
    sinkron();
  }
});
wadah.addEventListener('change', sinkron);
wadah.addEventListener('input', sinkron);

/* Mengubah menu pada baris lama berarti itemnya diganti, jadi harga bekunya
   dilepas supaya harga hari ini yang dipakai. */
wadah.addEventListener('change', ev => {
  if (ev.target.classList.contains('pilih-menu')) {
    const b = ev.target.closest('.baris-item');
    b.querySelector('input[name="harga_lama[]"]').value = '';
    const s = b.querySelector('small');
    if (s) s.remove();
  }
});

document.getElementById('nama_pelanggan').addEventListener('input', function () {
  const cocok = PELANGGAN.find(p => p.nama.toLowerCase() === this.value.trim().toLowerCase());
  const info = document.getElementById('info-hp');
  const hp   = document.getElementById('no_hp');
  if (cocok) { if (!hp.value) hp.value = cocok.no_hp;
    info.textContent = 'Terdaftar sebagai ' + cocok.id_pelanggan + '.'; }
  else { info.textContent = 'Nama baru akan didaftarkan otomatis.'; }
});

if (ITEM_LAMA.length) {
  ITEM_LAMA.forEach(i => wadah.appendChild(
    barisItem(i.id_menu, i.ukuran, i.jumlah, i.harga_satuan, i.catatan)));
} else {
  wadah.appendChild(barisItem());
}
sinkron();

document.getElementById('form-ubah').addEventListener('submit', ev => {
  sinkron();
  const ada = [...wadah.querySelectorAll('input[name="menu[]"]')].some(i => i.value !== '');
  if (!ada) { ev.preventDefault(); alert('Pesanan harus tetap memuat sekurang-kurangnya satu item.'); }
});
</script>

<?php require __DIR__ . '/../../layout/footer.php'; ?>
