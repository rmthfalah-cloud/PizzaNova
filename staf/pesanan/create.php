<?php
/**
 * CREATE — form tambah pesanan untuk kasir.
 *
 * Perbedaan utama dari versi Fase 4: nama pelanggan tidak lagi dipilih dari
 * dropdown, melainkan diketik bebas. Daftar pelanggan lama tetap muncul
 * sebagai saran lewat elemen <datalist>, tetapi kasir boleh mengetik nama yang
 * belum ada. Nomor HP yang menentukan apakah pelanggannya lama atau baru,
 * karena kolom PELANGGAN.no_hp bersifat UNIQUE NOT NULL.
 *
 * Seluruh penyimpanan dibungkus satu transaksi, sehingga tidak pernah ada
 * pesanan yang tersimpan tanpa item (BR-07).
 */
require_once __DIR__ . '/../../lib/auth.php';
wajib_akses('pesanan', '../..');

const ONGKIR_BAKU = 12000;

$akun   = akun_aktif();
$semua  = ($akun['jabatan'] === 'Manajer');

$cabang = $pdo->query("SELECT id_cabang, nama_cabang, kota FROM CABANG ORDER BY id_cabang")->fetchAll();
$kasir  = $pdo->query("SELECT k.id_pegawai, p.nama, p.id_cabang
                       FROM KASIR k JOIN PEGAWAI p ON p.id_pegawai = k.id_pegawai
                       ORDER BY p.nama")->fetchAll();
$kurirSemua = $pdo->query("SELECT kr.id_pegawai, p.nama, p.id_cabang
                           FROM KURIR kr JOIN PEGAWAI p ON p.id_pegawai = kr.id_pegawai
                           ORDER BY p.nama")->fetchAll();
$daftarMenu = daftar_menu_aktif($pdo);
$pelangganLama = $pdo->query("SELECT id_pelanggan, nama, no_hp FROM PELANGGAN ORDER BY nama")->fetchAll();

$mejaKosong = [];
foreach ($pdo->query("SELECT id_cabang, no_meja, kapasitas, area FROM MEJA
                      WHERE status = 'Kosong' ORDER BY id_cabang, no_meja") as $m) {
    $mejaKosong[$m['id_cabang']][] = $m;
}

$galat = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idCabang   = trim((string) ($_POST['id_cabang'] ?? ''));
    $idKasir    = trim((string) ($_POST['id_kasir'] ?? ''));
    $tipe       = trim((string) ($_POST['tipe_pesanan'] ?? ''));
    $status     = trim((string) ($_POST['status'] ?? 'Diterima'));
    $nama       = trim((string) ($_POST['nama_pelanggan'] ?? ''));
    $noHp       = trim((string) ($_POST['no_hp'] ?? ''));
    $email      = trim((string) ($_POST['email'] ?? ''));
    $catatan    = trim((string) ($_POST['catatan'] ?? ''));
    $alamat     = trim((string) ($_POST['alamat_lengkap'] ?? ''));
    $kotaAntar  = trim((string) ($_POST['kota_antar'] ?? ''));
    $idKurir    = trim((string) ($_POST['id_kurir'] ?? ''));
    $ongkir     = (float) ($_POST['ongkir'] ?? ONGKIR_BAKU);
    $jmlTamu    = (int) ($_POST['jumlah_tamu'] ?? 0);
    $noMeja     = $_POST['no_meja'] ?? '';
    $waktuAmbil = trim((string) ($_POST['waktu_ambil'] ?? ''));

    if ($idCabang === '')                        { $galat[] = 'Cabang wajib dipilih.'; }
    if ($idKasir === '')                         { $galat[] = 'Kasir wajib dipilih.'; }
    if (!in_array($tipe, TIPE_PESANAN, true))    { $galat[] = 'Tipe pesanan tidak sah.'; }
    if (!in_array($status, STATUS_PESANAN, true)){ $galat[] = 'Status pesanan tidak sah.'; }

    $item = [];
    foreach (($_POST['menu'] ?? []) as $i => $idMenu) {
        $idMenu = trim((string) $idMenu);
        if ($idMenu === '') { continue; }
        $uk  = trim((string) ($_POST['ukuran'][$i] ?? ''));
        $jml = (int) ($_POST['jumlah'][$i] ?? 0);
        $ct  = trim((string) ($_POST['catatan_item'][$i] ?? ''));
        if (!in_array($uk, UKURAN_MENU, true)) { $galat[] = 'Ukuran salah satu item tidak sah.'; continue; }
        if ($jml < 1) { $galat[] = 'Jumlah setiap item harus lebih dari nol.'; continue; }
        $item[] = ['menu'=>$idMenu, 'ukuran'=>$uk, 'jumlah'=>$jml, 'catatan'=>$ct];
    }
    if (!$item) { $galat[] = 'Pesanan harus memuat sekurang-kurangnya satu item (BR-07).'; }

    if ($tipe === 'Delivery') {
        if ($nama === '' || $noHp === '') {
            $galat[] = 'Pesanan Delivery wajib terhubung ke pelanggan terdaftar, '
                     . 'jadi nama dan nomor HP wajib diisi (BR-05).';
        }
        if ($alamat === '' || $kotaAntar === '') { $galat[] = 'Alamat dan kota pengantaran wajib diisi.'; }
        if ($idKurir === '')                     { $galat[] = 'Kurir wajib dipilih untuk pesanan Delivery.'; }
    } elseif ($nama !== '' && $noHp === '') {
        $galat[] = 'Nomor HP wajib diisi bila nama pelanggan diisi, karena nomor HP '
                 . 'yang membedakan dua pelanggan bernama sama.';
    }
    if ($tipe === 'Dine-in') {
        if ($jmlTamu < 1) { $galat[] = 'Jumlah tamu harus lebih dari nol.'; }
        if ($noMeja === '') { $galat[] = 'Nomor meja wajib dipilih untuk pesanan Dine-in.'; }
    }
    if ($tipe === 'Takeaway' && $waktuAmbil === '') {
        $waktuAmbil = date('Y-m-d H:i', time() + 1800);
    }

    if (!$galat) {
        try {
            $pdo->beginTransaction();

            $idPelanggan = null;
            if ($nama !== '' && $noHp !== '') {
                $idPelanggan = pelanggan_cari_atau_buat($pdo, $nama, $noHp, $email);
            }

            $idPesanan = id_baru($pdo, 'PESANAN', 'id_pesanan', 'PS', 4);
            $pdo->prepare(
                "INSERT INTO PESANAN (id_pesanan, waktu_pesan, status, catatan,
                                      tipe_pesanan, id_cabang, id_pelanggan, id_kasir)
                 VALUES (:id, CURRENT_TIMESTAMP, :st, :ct, :tp, :cb, :pl, :ks)"
            )->execute([
                ':id'=>$idPesanan, ':st'=>$status, ':ct'=>$catatan !== '' ? $catatan : null,
                ':tp'=>$tipe, ':cb'=>$idCabang, ':pl'=>$idPelanggan, ':ks'=>$idKasir,
            ]);

            if ($tipe === 'Dine-in') {
                $pdo->prepare("INSERT INTO DINE_IN (id_pesanan, jumlah_tamu, id_cabang, no_meja)
                               VALUES (:id, :tm, :cb, :mj)")
                    ->execute([':id'=>$idPesanan, ':tm'=>$jmlTamu, ':cb'=>$idCabang, ':mj'=>(int)$noMeja]);
                $pdo->prepare("UPDATE MEJA SET status='Terisi' WHERE id_cabang=:c AND no_meja=:m")
                    ->execute([':c'=>$idCabang, ':m'=>(int)$noMeja]);

            } elseif ($tipe === 'Takeaway') {
                $pdo->prepare("INSERT INTO TAKEAWAY (id_pesanan, waktu_ambil) VALUES (:id, :w)")
                    ->execute([':id'=>$idPesanan, ':w'=>str_replace('T', ' ', $waktuAmbil)]);

            } else {
                $label = 'Rumah';
                $ck = $pdo->prepare("SELECT 1 FROM ALAMAT WHERE id_pelanggan=:p AND label=:l");
                $ck->execute([':p'=>$idPelanggan, ':l'=>$label]);
                if ($ck->fetchColumn()) {
                    $pdo->prepare("UPDATE ALAMAT SET alamat_lengkap=:a, kota=:k
                                   WHERE id_pelanggan=:p AND label=:l")
                        ->execute([':a'=>$alamat, ':k'=>$kotaAntar, ':p'=>$idPelanggan, ':l'=>$label]);
                } else {
                    $pdo->prepare("INSERT INTO ALAMAT (id_pelanggan, label, alamat_lengkap, kota)
                                   VALUES (:p,:l,:a,:k)")
                        ->execute([':p'=>$idPelanggan, ':l'=>$label, ':a'=>$alamat, ':k'=>$kotaAntar]);
                }
                $pdo->prepare(
                    "INSERT INTO DELIVERY (id_pesanan, ongkir, estimasi_tiba, id_kurir, id_pelanggan, label)
                     VALUES (:id, :og, CURRENT_TIMESTAMP + INTERVAL '45 minutes', :kr, :p, :l)"
                )->execute([':id'=>$idPesanan, ':og'=>$ongkir, ':kr'=>$idKurir,
                            ':p'=>$idPelanggan, ':l'=>$label]);
            }

            $ins = $pdo->prepare(
                "INSERT INTO DETAIL_PESANAN (id_pesanan, no_item, id_menu, jumlah,
                                             ukuran, harga_satuan, catatan)
                 VALUES (:id, :no, :mn, :jm, :uk, :hg, :ct)");
            $no = 0;
            foreach ($item as $it) {
                $hg = harga_berlaku($pdo, $it['menu'], $it['ukuran']);
                if ($hg === null) {
                    throw new RuntimeException("Menu {$it['menu']} ukuran {$it['ukuran']} "
                                             . "belum memiliki harga yang berlaku hari ini.");
                }
                $ins->execute([':id'=>$idPesanan, ':no'=>++$no, ':mn'=>$it['menu'],
                               ':jm'=>$it['jumlah'], ':uk'=>$it['ukuran'], ':hg'=>$hg,
                               ':ct'=>$it['catatan'] !== '' ? $it['catatan'] : null]);
            }

            $pdo->commit();
            set_pesan('sukses', "Pesanan {$idPesanan} tersimpan dengan {$no} item. "
                              . "Harga satuan dibekukan dari harga yang berlaku hari ini.");
            header('Location: detail.php?id=' . urlencode($idPesanan));
            exit;

        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $galat[] = 'Pesanan tidak dapat disimpan: ' . $ex->getMessage();
        }
    }
}

$judul = 'Tambah Pesanan';
$basis = '../..';
require __DIR__ . '/../../layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Tambah Pesanan</h1>
    <p class="keterangan">
      Nama pelanggan diketik langsung. Daftar di bawahnya hanya saran;
      nama baru tetap boleh dimasukkan.
    </p>
  </div>
  <div class="aksi"><a class="tombol" href="index.php">Kembali</a></div>
</div>

<?php if ($galat): ?>
  <div class="pesan gagal"><?= e(implode(' ', $galat)) ?></div>
<?php endif; ?>

<form method="post" id="form-pesanan">

  <div class="kartu">
    <h3>Informasi pesanan</h3>
    <div class="kisi-form">
      <div class="bidang">
        <label for="id_cabang">Cabang <span class="wajib">*</span></label>
        <select id="id_cabang" name="id_cabang" required>
          <?php foreach ($cabang as $c):
              $pilih = ($_POST['id_cabang'] ?? $akun['id_cabang']) === $c['id_cabang'];
              if (!$semua && $c['id_cabang'] !== $akun['id_cabang']) { continue; } ?>
            <option value="<?= e($c['id_cabang']) ?>" <?= $pilih?'selected':'' ?>>
              <?= e($c['nama_cabang']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="bidang">
        <label for="id_kasir">Kasir <span class="wajib">*</span></label>
        <select id="id_kasir" name="id_kasir" required>
          <?php foreach ($kasir as $k):
              $pilih = ($_POST['id_kasir'] ?? $akun['id_pegawai']) === $k['id_pegawai']; ?>
            <option value="<?= e($k['id_pegawai']) ?>" data-cabang="<?= e($k['id_cabang']) ?>"
              <?= $pilih?'selected':'' ?>><?= e($k['nama']) ?> (<?= e($k['id_pegawai']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="bidang">
        <label for="tipe_pesanan">Kanal <span class="wajib">*</span></label>
        <select id="tipe_pesanan" name="tipe_pesanan" required>
          <?php foreach (TIPE_PESANAN as $t): ?>
            <option value="<?= e($t) ?>" <?= ($_POST['tipe_pesanan'] ?? 'Dine-in')===$t?'selected':'' ?>>
              <?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="bidang">
        <label for="status">Status awal</label>
        <select id="status" name="status">
          <?php foreach (STATUS_PESANAN as $s): ?>
            <option value="<?= e($s) ?>" <?= ($_POST['status'] ?? 'Diterima')===$s?'selected':'' ?>>
              <?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>

  <div class="kartu">
    <h3>Pelanggan</h3>
    <p class="petunjuk" id="catatan-pelanggan" style="margin-top:-4px"></p>
    <div class="kisi-form">
      <div class="bidang">
        <label for="nama_pelanggan">Nama pelanggan</label>
        <input type="text" id="nama_pelanggan" name="nama_pelanggan" list="saran-pelanggan"
               maxlength="100" autocomplete="off"
               value="<?= e($_POST['nama_pelanggan'] ?? '') ?>" placeholder="Ketik nama lengkap">
        <datalist id="saran-pelanggan">
          <?php foreach ($pelangganLama as $p): ?>
            <option value="<?= e($p['nama']) ?>" data-hp="<?= e($p['no_hp']) ?>">
              <?= e($p['no_hp']) ?></option>
          <?php endforeach; ?>
        </datalist>
        <small>Boleh nama yang belum pernah ada. Daftar hanya saran.</small>
      </div>
      <div class="bidang">
        <label for="no_hp">Nomor HP</label>
        <input type="text" id="no_hp" name="no_hp" maxlength="15" autocomplete="off"
               value="<?= e($_POST['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
        <small id="info-hp">Nomor yang sudah terdaftar akan dipakai ulang, bukan diduplikasi.</small>
      </div>
      <div class="bidang">
        <label for="email">Surel (opsional)</label>
        <input type="text" id="email" name="email" maxlength="100"
               value="<?= e($_POST['email'] ?? '') ?>">
      </div>
    </div>
  </div>

  <div class="kartu" id="bagian-dinein">
    <h3>Rincian dine-in</h3>
    <div class="kisi-form">
      <div class="bidang"><label for="jumlah_tamu">Jumlah tamu</label>
        <input type="number" id="jumlah_tamu" name="jumlah_tamu" min="1" max="30"
               value="<?= e($_POST['jumlah_tamu'] ?? '2') ?>"></div>
      <div class="bidang"><label for="no_meja">Nomor meja</label>
        <select id="no_meja" name="no_meja"></select>
        <small>Meja yang dipilih otomatis berubah statusnya menjadi Terisi.</small></div>
    </div>
  </div>

  <div class="kartu" id="bagian-takeaway">
    <h3>Rincian takeaway</h3>
    <div class="kisi-form">
      <div class="bidang"><label for="waktu_ambil">Waktu ambil</label>
        <input type="datetime-local" id="waktu_ambil" name="waktu_ambil"
               value="<?= e($_POST['waktu_ambil'] ?? date('Y-m-d\TH:i', time()+1800)) ?>"></div>
    </div>
  </div>

  <div class="kartu" id="bagian-delivery">
    <h3>Rincian delivery</h3>
    <div class="kisi-form">
      <div class="bidang" style="grid-column:1/-1"><label for="alamat_lengkap">Alamat lengkap</label>
        <textarea id="alamat_lengkap" name="alamat_lengkap" rows="2"><?= e($_POST['alamat_lengkap'] ?? '') ?></textarea></div>
      <div class="bidang"><label for="kota_antar">Kota</label>
        <input type="text" id="kota_antar" name="kota_antar" maxlength="50"
               value="<?= e($_POST['kota_antar'] ?? '') ?>"></div>
      <div class="bidang"><label for="id_kurir">Kurir</label>
        <select id="id_kurir" name="id_kurir"></select></div>
      <div class="bidang"><label for="ongkir">Ongkos kirim</label>
        <input type="number" id="ongkir" name="ongkir" step="500" min="0"
               value="<?= e($_POST['ongkir'] ?? ONGKIR_BAKU) ?>"></div>
    </div>
  </div>

  <div class="kartu">
    <h3>Item pesanan</h3>
    <p class="petunjuk" style="margin-top:-4px">
      Harga satuan diambil otomatis dari harga yang berlaku hari ini, lalu dibekukan.
    </p>
    <div id="daftar-item"></div>
    <div class="aksi" style="margin-top:9px">
      <button type="button" class="tombol" id="tambah-item">+ Tambah item</button>
      <span class="petunjuk" id="taksir"></span>
    </div>
  </div>

  <div class="kartu">
    <h3>Catatan pesanan</h3>
    <div class="bidang">
      <textarea name="catatan" rows="2" maxlength="255"
        placeholder="Contoh: tanpa basil"><?= e($_POST['catatan'] ?? '') ?></textarea>
    </div>
  </div>

  <div class="aksi">
    <button class="tombol tombol-utama" type="submit">Simpan Pesanan</button>
    <a class="tombol" href="index.php">Batal</a>
  </div>
</form>

<script>
const MENU      = <?= json_encode($daftarMenu, JSON_UNESCAPED_UNICODE) ?>;
const MEJA      = <?= json_encode($mejaKosong, JSON_UNESCAPED_UNICODE) ?>;
const KURIR     = <?= json_encode($kurirSemua, JSON_UNESCAPED_UNICODE) ?>;
const PELANGGAN = <?= json_encode($pelangganLama, JSON_UNESCAPED_UNICODE) ?>;

const wadah = document.getElementById('daftar-item');
const tipe  = document.getElementById('tipe_pesanan');
const cab   = document.getElementById('id_cabang');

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

function barisItem() {
  const d = document.createElement('div');
  d.className = 'kisi-form baris-item';
  d.style.marginBottom = '9px';
  d.innerHTML =
    '<div class="bidang" style="grid-column:span 2"><label>Menu dan ukuran</label>' +
      '<select class="pilih-menu">' + opsiMenu('') + '</select>' +
      '<input type="hidden" name="menu[]"><input type="hidden" name="ukuran[]"></div>' +
    '<div class="bidang"><label>Jumlah</label>' +
      '<input type="number" name="jumlah[]" min="1" max="99" value="1"></div>' +
    '<div class="bidang"><label>Catatan item</label>' +
      '<input type="text" name="catatan_item[]" maxlength="255"></div>' +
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
    const jml = parseInt(b.querySelector('input[name="jumlah[]"]').value || '0', 10);
    const m = MENU.find(x => x.id_menu === idm && x.ukuran === uk);
    if (m && jml > 0) total += Number(m.harga) * jml;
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

function perbaruiMeja() {
  const s = document.getElementById('no_meja');
  const d = MEJA[cab.value] || [];
  s.innerHTML = d.length
    ? d.map(m => '<option value="' + m.no_meja + '">Meja ' + m.no_meja + ' — '
        + m.kapasitas + ' kursi, ' + m.area + '</option>').join('')
    : '<option value="">tidak ada meja kosong</option>';
}
function perbaruiKurir() {
  const s = document.getElementById('id_kurir');
  const d = KURIR.filter(k => k.id_cabang === cab.value);
  s.innerHTML = d.length
    ? d.map(k => '<option value="' + k.id_pegawai + '">' + k.nama + '</option>').join('')
    : '<option value="">tidak ada kurir di cabang ini</option>';
}
function perbaruiTampilan() {
  const t = tipe.value;
  document.getElementById('bagian-dinein').style.display   = (t === 'Dine-in')  ? '' : 'none';
  document.getElementById('bagian-takeaway').style.display = (t === 'Takeaway') ? '' : 'none';
  document.getElementById('bagian-delivery').style.display = (t === 'Delivery') ? '' : 'none';
  document.getElementById('catatan-pelanggan').textContent = (t === 'Delivery')
    ? 'Untuk Delivery, nama dan nomor HP wajib diisi karena pesanan harus terhubung ke pelanggan terdaftar (BR-05).'
    : 'Boleh dikosongkan untuk pesanan anonim. Bila diisi, nomor HP ikut wajib.';
}

/* Mengetik nama yang sudah ada akan mengisikan nomor HP-nya, tapi nama baru
   tetap boleh diketik bebas. */
document.getElementById('nama_pelanggan').addEventListener('input', function () {
  const cocok = PELANGGAN.find(p => p.nama.toLowerCase() === this.value.trim().toLowerCase());
  const hp = document.getElementById('no_hp');
  const info = document.getElementById('info-hp');
  if (cocok) {
    if (!hp.value) hp.value = cocok.no_hp;
    info.textContent = 'Nama ini sudah terdaftar (' + cocok.id_pelanggan + '). Pesanan akan dilekatkan ke pelanggan tersebut.';
  } else {
    info.textContent = 'Nama baru. Pelanggan akan didaftarkan otomatis saat pesanan disimpan.';
  }
});

tipe.addEventListener('change', perbaruiTampilan);
cab.addEventListener('change', () => { perbaruiMeja(); perbaruiKurir(); });

perbaruiTampilan(); perbaruiMeja(); perbaruiKurir();
wadah.appendChild(barisItem()); sinkron();

document.getElementById('form-pesanan').addEventListener('submit', ev => {
  sinkron();
  const ada = [...wadah.querySelectorAll('input[name="menu[]"]')].some(i => i.value !== '');
  if (!ada) { ev.preventDefault(); alert('Pesanan harus memuat sekurang-kurangnya satu item.'); }
});
</script>

<?php require __DIR__ . '/../../layout/footer.php'; ?>
