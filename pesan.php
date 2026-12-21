<?php
/**
 * Pemesanan mandiri oleh pengunjung web, tanpa perlu login.
 *
 * Halaman ini menegakkan beberapa aturan bisnis sekaligus:
 *   BR-05  pesanan Delivery wajib terhubung ke pelanggan terdaftar
 *   BR-07  setiap pesanan memuat sekurang-kurangnya satu item
 *   BR-09  harga satuan dibekukan saat pesanan dibuat
 *   BR-10  ukuran hanya S, M, L, atau STD
 *
 * Nama pelanggan diketik bebas, tidak dipilih dari daftar. Bila nomor HP yang
 * dimasukkan belum pernah ada, baris baru dibuat di tabel PELANGGAN; bila
 * sudah ada, pesanan dilekatkan ke pelanggan lama. Nomor HP dipakai sebagai
 * pembeda karena kolom PELANGGAN.no_hp bersifat UNIQUE NOT NULL.
 */
require_once __DIR__ . '/lib/auth.php';

const ONGKIR_BAKU = 12000;

$cabang   = $pdo->query("SELECT id_cabang, nama_cabang, kota FROM CABANG ORDER BY id_cabang")->fetchAll();
$daftarMenu = daftar_menu_aktif($pdo);

// Meja kosong per cabang, untuk pilihan pesanan dine-in.
$mejaKosong = [];
foreach ($pdo->query("SELECT id_cabang, no_meja, kapasitas, area
                      FROM MEJA WHERE status = 'Kosong'
                      ORDER BY id_cabang, no_meja") as $m) {
    $mejaKosong[$m['id_cabang']][] = $m;
}

$galat = [];
$ok    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idCabang  = trim((string) ($_POST['id_cabang'] ?? ''));
    $tipe      = trim((string) ($_POST['tipe_pesanan'] ?? ''));
    $nama      = trim((string) ($_POST['nama_pelanggan'] ?? ''));
    $noHp      = trim((string) ($_POST['no_hp'] ?? ''));
    $email     = trim((string) ($_POST['email'] ?? ''));
    $catatan   = trim((string) ($_POST['catatan'] ?? ''));
    $alamat    = trim((string) ($_POST['alamat_lengkap'] ?? ''));
    $kotaAntar = trim((string) ($_POST['kota_antar'] ?? ''));
    $jmlTamu   = (int) ($_POST['jumlah_tamu'] ?? 0);
    $noMeja    = $_POST['no_meja'] ?? '';
    $waktuAmbil = trim((string) ($_POST['waktu_ambil'] ?? ''));

    $menuBaris   = $_POST['menu']   ?? [];
    $ukuranBaris = $_POST['ukuran'] ?? [];
    $jumlahBaris = $_POST['jumlah'] ?? [];

    /* ----------------------------- Validasi ----------------------------- */
    if ($idCabang === '') {
        $galat[] = 'Cabang wajib dipilih.';
    }
    if (!in_array($tipe, TIPE_PESANAN, true)) {
        $galat[] = 'Tipe pesanan tidak sah.';
    }

    // Item pesanan: minimal satu baris yang terisi (BR-07).
    $item = [];
    foreach ($menuBaris as $i => $idMenu) {
        $idMenu = trim((string) $idMenu);
        $jml    = (int) ($jumlahBaris[$i] ?? 0);
        $uk     = trim((string) ($ukuranBaris[$i] ?? ''));
        if ($idMenu === '') {
            continue;                       // baris kosong diabaikan
        }
        if (!in_array($uk, UKURAN_MENU, true)) {
            $galat[] = 'Ukuran pada salah satu item tidak sah.';
            continue;
        }
        if ($jml < 1) {
            $galat[] = 'Jumlah setiap item harus lebih dari nol.';
            continue;
        }
        $item[] = ['menu' => $idMenu, 'ukuran' => $uk, 'jumlah' => $jml];
    }
    if (!$item) {
        $galat[] = 'Pesanan harus memuat sekurang-kurangnya satu item (BR-07).';
    }

    // Identitas pelanggan. Wajib untuk Delivery (BR-05), pilihan untuk lainnya.
    if ($tipe === 'Delivery') {
        if ($nama === '' || $noHp === '') {
            $galat[] = 'Pesanan Delivery wajib mencantumkan nama dan nomor HP pelanggan (BR-05).';
        }
        if ($alamat === '' || $kotaAntar === '') {
            $galat[] = 'Alamat pengantaran dan kota wajib diisi untuk pesanan Delivery.';
        }
    } elseif ($nama !== '' && $noHp === '') {
        $galat[] = 'Bila nama pelanggan diisi, nomor HP juga wajib diisi '
                 . 'karena nomor HP menjadi pembeda antar pelanggan.';
    }

    if ($tipe === 'Dine-in') {
        if ($jmlTamu < 1) {
            $galat[] = 'Jumlah tamu untuk pesanan Dine-in harus lebih dari nol.';
        }
        if ($noMeja === '') {
            $galat[] = 'Nomor meja wajib dipilih untuk pesanan Dine-in.';
        }
    }
    if ($tipe === 'Takeaway' && $waktuAmbil === '') {
        $waktuAmbil = date('Y-m-d H:i', time() + 1800);   // bawaan: 30 menit lagi
    }

    /* ------------------------- Penyimpanan data ------------------------- */
    if (!$galat) {
        try {
            $pdo->beginTransaction();

            // Pesanan dari web publik dicatat atas nama kasir yang bertugas di
            // cabang tersebut, karena PESANAN.id_kasir bersifat NOT NULL.
            $idKasir = kasir_cabang($pdo, $idCabang);
            if (!$idKasir) {
                throw new RuntimeException('Cabang tersebut belum memiliki kasir bertugas.');
            }

            $idPelanggan = null;
            if ($nama !== '' && $noHp !== '') {
                $idPelanggan = pelanggan_cari_atau_buat($pdo, $nama, $noHp, $email);
            }

            $idPesanan = id_baru($pdo, 'PESANAN', 'id_pesanan', 'PS', 4);

            $pdo->prepare(
                "INSERT INTO PESANAN (id_pesanan, waktu_pesan, status, catatan,
                                      tipe_pesanan, id_cabang, id_pelanggan, id_kasir)
                 VALUES (:id, CURRENT_TIMESTAMP, 'Diterima', :catatan,
                         :tipe, :cabang, :pelanggan, :kasir)"
            )->execute([
                ':id'        => $idPesanan,
                ':catatan'   => $catatan !== '' ? $catatan : null,
                ':tipe'      => $tipe,
                ':cabang'    => $idCabang,
                ':pelanggan' => $idPelanggan,
                ':kasir'     => $idKasir,
            ]);

            /* Baris subclass sesuai kanal pesanan. Inilah penerapan langsung
               dari specialization PESANAN pada ERD Fase 1. */
            if ($tipe === 'Dine-in') {
                $pdo->prepare(
                    "INSERT INTO DINE_IN (id_pesanan, jumlah_tamu, id_cabang, no_meja)
                     VALUES (:id, :tamu, :cabang, :meja)"
                )->execute([
                    ':id' => $idPesanan, ':tamu' => $jmlTamu,
                    ':cabang' => $idCabang, ':meja' => (int) $noMeja,
                ]);
                // Meja yang dipakai ditandai terisi.
                $pdo->prepare("UPDATE MEJA SET status = 'Terisi'
                               WHERE id_cabang = :c AND no_meja = :m")
                    ->execute([':c' => $idCabang, ':m' => (int) $noMeja]);

            } elseif ($tipe === 'Takeaway') {
                $pdo->prepare("INSERT INTO TAKEAWAY (id_pesanan, waktu_ambil)
                               VALUES (:id, :w)")
                    ->execute([':id' => $idPesanan, ':w' => $waktuAmbil]);

            } else {  // Delivery
                // Alamat disimpan pada tabel ALAMAT, entitas lemah milik PELANGGAN.
                $label = 'Rumah';
                $cekAl = $pdo->prepare("SELECT 1 FROM ALAMAT
                                        WHERE id_pelanggan = :p AND label = :l");
                $cekAl->execute([':p' => $idPelanggan, ':l' => $label]);
                if ($cekAl->fetchColumn()) {
                    $pdo->prepare("UPDATE ALAMAT SET alamat_lengkap = :a, kota = :k
                                   WHERE id_pelanggan = :p AND label = :l")
                        ->execute([':a' => $alamat, ':k' => $kotaAntar,
                                   ':p' => $idPelanggan, ':l' => $label]);
                } else {
                    $pdo->prepare("INSERT INTO ALAMAT (id_pelanggan, label, alamat_lengkap, kota)
                                   VALUES (:p, :l, :a, :k)")
                        ->execute([':p' => $idPelanggan, ':l' => $label,
                                   ':a' => $alamat, ':k' => $kotaAntar]);
                }

                $kurir = $pdo->prepare(
                    "SELECT k.id_pegawai FROM KURIR k
                     JOIN PEGAWAI p ON p.id_pegawai = k.id_pegawai
                     WHERE p.id_cabang = :c ORDER BY k.id_pegawai LIMIT 1"
                );
                $kurir->execute([':c' => $idCabang]);
                $idKurir = $kurir->fetchColumn();
                if ($idKurir === false) {
                    throw new RuntimeException('Cabang tersebut belum memiliki kurir.');
                }

                $pdo->prepare(
                    "INSERT INTO DELIVERY (id_pesanan, ongkir, estimasi_tiba,
                                           id_kurir, id_pelanggan, label)
                     VALUES (:id, :ongkir, CURRENT_TIMESTAMP + INTERVAL '45 minutes',
                             :kurir, :p, :l)"
                )->execute([
                    ':id' => $idPesanan, ':ongkir' => ONGKIR_BAKU,
                    ':kurir' => $idKurir, ':p' => $idPelanggan, ':l' => $label,
                ]);
            }

            /* Item pesanan. Harga diambil sekali dari RIWAYAT_HARGA lalu
               disalin ke kolom harga_satuan, bukan dibaca ulang nanti. */
            $insItem = $pdo->prepare(
                "INSERT INTO DETAIL_PESANAN (id_pesanan, no_item, id_menu,
                                             jumlah, ukuran, harga_satuan)
                 VALUES (:id, :no, :menu, :jml, :uk, :harga)"
            );
            $no = 0;
            foreach ($item as $it) {
                $harga = harga_berlaku($pdo, $it['menu'], $it['ukuran']);
                if ($harga === null) {
                    throw new RuntimeException(
                        "Menu {$it['menu']} ukuran {$it['ukuran']} belum memiliki harga berlaku."
                    );
                }
                $insItem->execute([
                    ':id' => $idPesanan, ':no' => ++$no, ':menu' => $it['menu'],
                    ':jml' => $it['jumlah'], ':uk' => $it['ukuran'], ':harga' => $harga,
                ]);
            }

            $pdo->commit();
            $ok = $idPesanan;

        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $galat[] = 'Pesanan tidak dapat disimpan: ' . $ex->getMessage();
        }
    }
}

$judul = 'Pesan Sekarang';
$basis = '.';
require __DIR__ . '/layout/header.php';
?>

<?php if ($ok): ?>
  <div class="kartu" style="max-width:34rem;margin:30px auto;text-align:center">
    <h1 style="font-size:1.35rem">Pesanan Anda tercatat</h1>
    <p class="keterangan">Nomor pesanan Anda:</p>
    <p style="font-size:2rem;font-weight:700;color:var(--merah);margin:6px 0 14px">
      <?= e($ok) ?></p>
    <p class="petunjuk">
      Simpan nomor ini. Anda dapat memantau statusnya kapan saja lewat halaman
      Lacak Pesanan, tanpa perlu masuk.
    </p>
    <div class="aksi" style="justify-content:center;margin-top:14px">
      <a class="tombol tombol-utama" href="lacak.php?id=<?= urlencode($ok) ?>">Lacak pesanan ini</a>
      <a class="tombol" href="pesan.php">Pesan lagi</a>
    </div>
  </div>

<?php else: ?>

<div class="kepala">
  <div>
    <h1>Pesan Sekarang</h1>
    <p class="keterangan">
    </p>
  </div>
</div>

<?php if ($galat): ?>
  <div class="pesan gagal"><?= e(implode(' ', $galat)) ?></div>
<?php endif; ?>

<form method="post" id="form-pesan">

  <div class="kartu">
    <h3>1. Cabang dan cara pesan</h3>
    <div class="kisi-form">
      <div class="bidang">
        <label for="id_cabang">Cabang <span class="wajib">*</span></label>
        <select id="id_cabang" name="id_cabang" required>
          <option value="">— pilih cabang —</option>
          <?php foreach ($cabang as $c): ?>
            <option value="<?= e($c['id_cabang']) ?>"
              <?= ($_POST['id_cabang'] ?? '') === $c['id_cabang'] ? 'selected' : '' ?>>
              <?= e($c['nama_cabang']) ?> — <?= e($c['kota']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="bidang">
        <label for="tipe_pesanan">Cara pesan <span class="wajib">*</span></label>
        <select id="tipe_pesanan" name="tipe_pesanan" required>
          <?php foreach (TIPE_PESANAN as $t): ?>
            <option value="<?= e($t) ?>"
              <?= ($_POST['tipe_pesanan'] ?? 'Dine-in') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>

  <div class="kartu">
    <h3>2. Data Anda</h3>
    <p class="petunjuk" id="catatan-pelanggan" style="margin-top:-4px">
      Ketik nama Anda langsung, tidak perlu memilih dari daftar.
    </p>
    <div class="kisi-form">
      <div class="bidang">
        <label for="nama_pelanggan">Nama pemesan</label>
        <input type="text" id="nama_pelanggan" name="nama_pelanggan" maxlength="100"
               value="<?= e($_POST['nama_pelanggan'] ?? '') ?>" placeholder="Nama lengkap">
      </div>
      <div class="bidang">
        <label for="no_hp">Nomor HP</label>
        <input type="text" id="no_hp" name="no_hp" maxlength="15"
               value="<?= e($_POST['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
        <small>Dipakai sebagai pembeda bila ada dua pelanggan bernama sama.</small>
      </div>
      <div class="bidang">
        <label for="email">Surel (opsional)</label>
        <input type="text" id="email" name="email" maxlength="100"
               value="<?= e($_POST['email'] ?? '') ?>">
      </div>
    </div>
  </div>

  <div class="kartu" id="bagian-dinein">
    <h3>3. Rincian makan di tempat</h3>
    <div class="kisi-form">
      <div class="bidang">
        <label for="jumlah_tamu">Jumlah tamu</label>
        <input type="number" id="jumlah_tamu" name="jumlah_tamu" min="1" max="30"
               value="<?= e($_POST['jumlah_tamu'] ?? '2') ?>">
      </div>
      <div class="bidang">
        <label for="no_meja">Nomor meja</label>
        <select id="no_meja" name="no_meja"></select>
        <small>Hanya meja berstatus Kosong yang dapat dipilih.</small>
      </div>
    </div>
  </div>

  <div class="kartu" id="bagian-takeaway">
    <h3>3. Rincian pengambilan</h3>
    <div class="kisi-form">
      <div class="bidang">
        <label for="waktu_ambil">Rencana waktu ambil</label>
        <input type="datetime-local" id="waktu_ambil" name="waktu_ambil"
               value="<?= e($_POST['waktu_ambil'] ?? date('Y-m-d\TH:i', time() + 1800)) ?>">
        <small>Dikosongkan berarti tiga puluh menit dari sekarang.</small>
      </div>
    </div>
  </div>

  <div class="kartu" id="bagian-delivery">
    <h3>3. Alamat pengantaran</h3>
    <p class="petunjuk" style="margin-top:-4px">
      Pesanan Delivery wajib terhubung ke pelanggan terdaftar, sesuai aturan BR-05.
      Nama dan nomor HP di atas menjadi wajib diisi.
    </p>
    <div class="kisi-form">
      <div class="bidang" style="grid-column:1/-1">
        <label for="alamat_lengkap">Alamat lengkap</label>
        <textarea id="alamat_lengkap" name="alamat_lengkap" rows="2"
          placeholder="Nama jalan, nomor, patokan"><?= e($_POST['alamat_lengkap'] ?? '') ?></textarea>
      </div>
      <div class="bidang">
        <label for="kota_antar">Kota</label>
        <input type="text" id="kota_antar" name="kota_antar" maxlength="50"
               value="<?= e($_POST['kota_antar'] ?? '') ?>">
      </div>
      <div class="bidang">
        <label>Ongkos kirim</label>
        <input type="text" value="<?= e(rupiah(ONGKIR_BAKU)) ?>" readonly>
      </div>
    </div>
  </div>

  <div class="kartu">
    <h3>4. Item pesanan</h3>
    <p class="petunjuk" style="margin-top:-4px">
      Minimal satu item. Baris yang menunya dikosongkan akan diabaikan.
    </p>
    <div id="daftar-item"></div>
    <div class="aksi" style="margin-top:9px">
      <button type="button" class="tombol" id="tambah-item">+ Tambah item</button>
      <span class="petunjuk" id="taksir"></span>
    </div>
  </div>

  <div class="kartu">
    <h3>5. Catatan</h3>
    <div class="bidang">
      <label for="catatan">Catatan untuk dapur (opsional)</label>
      <textarea id="catatan" name="catatan" rows="2" maxlength="255"
        placeholder="Contoh: tanpa basil, potong 8 bagian"><?= e($_POST['catatan'] ?? '') ?></textarea>
    </div>
  </div>

  <div class="aksi">
    <button class="tombol tombol-utama" type="submit">Kirim Pesanan</button>
    <a class="tombol" href="menu.php">Lihat menu dulu</a>
  </div>
</form>

<script>
/* Daftar menu beserta harga berjalan, dikirim dari PHP agar perkiraan total
   dapat dihitung di layar tanpa memuat ulang halaman. Harga sebenarnya tetap
   dibaca ulang di sisi server saat pesanan disimpan. */
const MENU  = <?= json_encode($daftarMenu, JSON_UNESCAPED_UNICODE) ?>;
const MEJA  = <?= json_encode($mejaKosong, JSON_UNESCAPED_UNICODE) ?>;

const wadah = document.getElementById('daftar-item');
const tipe  = document.getElementById('tipe_pesanan');
const cab   = document.getElementById('id_cabang');

function opsiMenu(terpilih) {
  let h = '<option value="">— pilih menu —</option>';
  let kategoriTerakhir = '';
  MENU.forEach(m => {
    const nilai = m.id_menu + '|' + m.ukuran;
    const label = m.nama_menu + (m.ukuran === 'STD' ? '' : ' (' + m.ukuran + ')')
                + ' — Rp' + Number(m.harga).toLocaleString('id-ID');
    if (m.kategori !== kategoriTerakhir) {
      if (kategoriTerakhir) h += '</optgroup>';
      h += '<optgroup label="' + m.kategori + '">';
      kategoriTerakhir = m.kategori;
    }
    h += '<option value="' + nilai + '"' + (nilai === terpilih ? ' selected' : '') + '>'
       + label + '</option>';
  });
  if (kategoriTerakhir) h += '</optgroup>';
  return h;
}

function barisItem(terpilih = '', jumlah = 1) {
  const d = document.createElement('div');
  d.className = 'kisi-form baris-item';
  d.style.marginBottom = '9px';
  d.innerHTML =
    '<div class="bidang" style="grid-column:span 2">' +
      '<label>Menu dan ukuran</label>' +
      '<select class="pilih-menu">' + opsiMenu(terpilih) + '</select>' +
      '<input type="hidden" name="menu[]"><input type="hidden" name="ukuran[]">' +
    '</div>' +
    '<div class="bidang"><label>Jumlah</label>' +
      '<input type="number" name="jumlah[]" min="1" max="99" value="' + jumlah + '"></div>' +
    '<div class="bidang"><label>&nbsp;</label>' +
      '<button type="button" class="tombol bahaya hapus-item">Hapus</button></div>';
  return d;
}

function sinkron() {
  let total = 0;
  wadah.querySelectorAll('.baris-item').forEach(b => {
    const sel = b.querySelector('.pilih-menu');
    const [idm, uk] = (sel.value || '|').split('|');
    b.querySelector('input[name="menu[]"]').value   = idm;
    b.querySelector('input[name="ukuran[]"]').value = uk;
    const jml = parseInt(b.querySelector('input[name="jumlah[]"]').value || '0', 10);
    const m = MENU.find(x => x.id_menu === idm && x.ukuran === uk);
    if (m && jml > 0) total += Number(m.harga) * jml;
  });
  document.getElementById('taksir').textContent =
    total > 0 ? 'Perkiraan total: Rp' + total.toLocaleString('id-ID') : '';
}

function tambahBaris() {
  wadah.appendChild(barisItem());
  sinkron();
}

document.getElementById('tambah-item').addEventListener('click', tambahBaris);
wadah.addEventListener('click', ev => {
  if (ev.target.classList.contains('hapus-item')) {
    if (wadah.querySelectorAll('.baris-item').length > 1) ev.target.closest('.baris-item').remove();
    sinkron();
  }
});
wadah.addEventListener('change', sinkron);
wadah.addEventListener('input', sinkron);

function perbaruiMeja() {
  const sel = document.getElementById('no_meja');
  const daftar = MEJA[cab.value] || [];
  if (!cab.value) {
    sel.innerHTML = '<option value="">pilih cabang dahulu</option>';
    return;
  }
  sel.innerHTML = daftar.length
    ? daftar.map(m => '<option value="' + m.no_meja + '">Meja ' + m.no_meja
        + ' — ' + m.kapasitas + ' kursi, ' + m.area + '</option>').join('')
    : '<option value="">tidak ada meja kosong di cabang ini</option>';
}

function perbaruiTampilan() {
  const t = tipe.value;
  document.getElementById('bagian-dinein').style.display   = (t === 'Dine-in')  ? '' : 'none';
  document.getElementById('bagian-takeaway').style.display = (t === 'Takeaway') ? '' : 'none';
  document.getElementById('bagian-delivery').style.display = (t === 'Delivery') ? '' : 'none';
  document.getElementById('catatan-pelanggan').textContent = (t === 'Delivery')
    ? 'Untuk Delivery, nama dan nomor HP wajib diisi (BR-05).'
    : 'Ketik nama Anda langsung. Boleh dikosongkan bila ingin anonim.';
}

tipe.addEventListener('change', perbaruiTampilan);
cab.addEventListener('change', perbaruiMeja);

perbaruiTampilan();
perbaruiMeja();
tambahBaris();

document.getElementById('form-pesan').addEventListener('submit', ev => {
  sinkron();
  const adaItem = [...wadah.querySelectorAll('input[name="menu[]"]')].some(i => i.value !== '');
  if (!adaItem) {
    ev.preventDefault();
    alert('Pesanan harus memuat sekurang-kurangnya satu item.');
  }
});
</script>

<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
