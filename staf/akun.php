<?php
/**
 * Pengelolaan akun pengguna aplikasi. Hanya manajer.
 *
 * Tabel AKUN_PENGGUNA sengaja terpisah dari PEGAWAI, sehingga nama pegawai dan
 * username untuk masuk adalah dua hal berbeda. Mengganti nama seseorang tidak
 * otomatis mengganti usernamenya, karena username adalah identitas akun: bila
 * ikut berubah diam-diam, yang bersangkutan mendadak tidak bisa masuk.
 * Halaman ini tempat mengubahnya secara sengaja.
 *
 * Tidak memakai lib/crud.php karena mengganti username berarti mengganti kunci
 * primer, dan kata sandi perlu di-hash sebelum disimpan.
 */
require_once __DIR__ . '/../lib/auth.php';
wajib_akses('akun', '..');

$akun  = akun_aktif();
$aksi  = $_GET['aksi'] ?? 'daftar';
$lama  = trim((string) ($_GET['username'] ?? ''));
$galat = [];

/** Memeriksa bentuk username, sama dengan constraint CHECK di basis data. */
function username_sah(string $u): bool
{
    return (bool) preg_match('/^[a-z0-9_.]{3,30}$/', $u);
}

/* ------------------------------ SIMPAN ------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($aksi, ['tambah', 'ubah'], true)) {
    $baru      = strtolower(trim((string) ($_POST['username'] ?? '')));
    $idPegawai = trim((string) ($_POST['id_pegawai'] ?? ''));
    $sandi     = (string) ($_POST['kata_sandi'] ?? '');
    $aktif     = isset($_POST['status_aktif']) ? 1 : 0;

    if (!username_sah($baru)) {
        $galat[] = 'Username hanya boleh huruf kecil, angka, titik, dan garis bawah, '
                 . 'sepanjang 3 sampai 30 karakter.';
    }
    if ($idPegawai === '') {
        $galat[] = 'Pegawai pemilik akun wajib dipilih.';
    }
    if ($aksi === 'tambah' && strlen($sandi) < 6) {
        $galat[] = 'Kata sandi awal minimal enam karakter.';
    }
    if ($sandi !== '' && strlen($sandi) < 6) {
        $galat[] = 'Kata sandi baru minimal enam karakter.';
    }
    // Manajer tidak boleh menonaktifkan akunnya sendiri sampai terkunci di luar.
    if ($aksi === 'ubah' && $lama === $akun['username'] && !$aktif) {
        $galat[] = 'Anda tidak dapat menonaktifkan akun yang sedang Anda pakai.';
    }

    if (!$galat) {
        try {
            $pdo->beginTransaction();

            if ($aksi === 'tambah') {
                $pdo->prepare(
                    "INSERT INTO AKUN_PENGGUNA (username, id_pegawai, kata_sandi, status_aktif)
                     VALUES (:u, :p, :s, :a)"
                )->execute([
                    ':u' => $baru, ':p' => $idPegawai,
                    ':s' => password_hash($sandi, PASSWORD_DEFAULT), ':a' => (bool) $aktif,
                ]);
                set_pesan('sukses', "Akun {$baru} dibuat.");

            } else {
                // Mengganti username berarti mengganti kunci primer tabel ini.
                $sql = "UPDATE AKUN_PENGGUNA
                        SET username = :u, id_pegawai = :p, status_aktif = :a";
                $par = [':u' => $baru, ':p' => $idPegawai, ':a' => (bool) $aktif, ':l' => $lama];
                if ($sandi !== '') {
                    $sql .= ", kata_sandi = :s";
                    $par[':s'] = password_hash($sandi, PASSWORD_DEFAULT);
                }
                $sql .= " WHERE username = :l";
                $pdo->prepare($sql)->execute($par);

                // Bila yang diubah akun sendiri, sesi ikut disesuaikan supaya
                // tidak perlu keluar lalu masuk lagi.
                if ($lama === $akun['username']) {
                    $_SESSION['akun']['username'] = $baru;
                }
                set_pesan('sukses', $baru === $lama
                    ? "Akun {$baru} diperbarui."
                    : "Username diubah dari {$lama} menjadi {$baru}."
                      . ($sandi !== '' ? ' Kata sandinya juga diganti.' : ''));
            }
            $pdo->commit();
            header('Location: akun.php');
            exit;

        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $pesanGalat = $ex->getMessage();
            if (str_contains($pesanGalat, 'akun_pengguna_pkey')) {
                $galat[] = "Username {$baru} sudah dipakai akun lain.";
            } elseif (str_contains($pesanGalat, 'uq_akun_pegawai')) {
                $galat[] = 'Pegawai tersebut sudah punya akun. Satu pegawai hanya boleh '
                         . 'punya satu akun, dijaga constraint UNIQUE pada id_pegawai.';
            } else {
                $galat[] = 'Gagal menyimpan: ' . $pesanGalat;
            }
        }
    }
}

/* ------------------------------- HAPUS -------------------------------- */
if ($aksi === 'hapus' && $lama !== '') {
    if ($lama === $akun['username']) {
        set_pesan('gagal', 'Anda tidak dapat menghapus akun yang sedang Anda pakai.');
    } else {
        try {
            $pdo->prepare("DELETE FROM AKUN_PENGGUNA WHERE username = :u")->execute([':u' => $lama]);
            set_pesan('sukses', "Akun {$lama} dihapus. Data pegawainya tetap utuh.");
        } catch (PDOException $ex) {
            set_pesan('gagal', 'Gagal menghapus: ' . $ex->getMessage());
        }
    }
    header('Location: akun.php');
    exit;
}

/* --------------------------- DATA UNTUK FORM -------------------------- */
$isi = [];
if ($aksi === 'ubah' && $lama !== '' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $q = $pdo->prepare("SELECT * FROM AKUN_PENGGUNA WHERE username = :u");
    $q->execute([':u' => $lama]);
    $isi = $q->fetch() ?: [];
    if (!$isi) {
        set_pesan('gagal', 'Akun tidak ditemukan.');
        header('Location: akun.php');
        exit;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isi = $_POST;
}

/* Pegawai yang boleh dipilih: yang belum punya akun, ditambah pemilik akun
   yang sedang diubah. */
$qp = $pdo->prepare("
    SELECT p.id_pegawai, p.nama, p.jabatan, c.nama_cabang
    FROM PEGAWAI p
    JOIN CABANG c ON c.id_cabang = p.id_cabang
    WHERE p.id_pegawai NOT IN (SELECT id_pegawai FROM AKUN_PENGGUNA)
       OR p.id_pegawai = (SELECT id_pegawai FROM AKUN_PENGGUNA WHERE username = :u)
    ORDER BY p.nama");
$qp->execute([':u' => $lama]);
$pegawaiTersedia = $qp->fetchAll();

$daftarAkun = $pdo->query("
    SELECT a.username, a.status_aktif, a.terakhir_masuk,
           p.id_pegawai, p.nama, p.jabatan, c.nama_cabang
    FROM AKUN_PENGGUNA a
    JOIN PEGAWAI p ON p.id_pegawai = a.id_pegawai
    JOIN CABANG  c ON c.id_cabang  = p.id_cabang
    ORDER BY CASE p.jabatan WHEN 'Manajer' THEN 1 WHEN 'Kasir' THEN 2
                            WHEN 'Koki' THEN 3 ELSE 4 END, p.nama")->fetchAll();

$tanpaAkun = $pdo->query("
    SELECT COUNT(*) FROM PEGAWAI
    WHERE id_pegawai NOT IN (SELECT id_pegawai FROM AKUN_PENGGUNA)")->fetchColumn();

$judul = 'Akun Pengguna';
$basis = '..';
require __DIR__ . '/../layout/header.php';
?>

<div class="kepala">
  <div>
    <h1>Akun Pengguna</h1>
    <p class="keterangan">
      <?= count($daftarAkun) ?> akun aktif dari <?= count($daftarAkun) + (int) $tanpaAkun ?> pegawai.
      Username dipakai untuk masuk, dan berbeda dari nama pegawai.
    </p>
  </div>
  <div class="aksi">
    <?php if ($aksi === 'daftar'): ?>
      <a class="tombol tombol-utama" href="?aksi=tambah">+ Buat akun</a>
    <?php else: ?>
      <a class="tombol" href="akun.php">Kembali ke daftar</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($galat): ?>
  <div class="pesan gagal"><?= e(implode(' ', $galat)) ?></div>
<?php endif; ?>

<?php if ($aksi === 'tambah' || $aksi === 'ubah'): ?>

  <form method="post" action="?aksi=<?= e($aksi) ?><?= $lama !== '' ? '&amp;username=' . urlencode($lama) : '' ?>">
    <div class="kartu">
      <h3><?= $aksi === 'tambah' ? 'Buat akun baru' : 'Ubah akun ' . e($lama) ?></h3>
      <div class="kisi-form">
        <div class="bidang">
          <label for="username">Username <span class="wajib">*</span></label>
          <input type="text" id="username" name="username" required maxlength="30"
                 value="<?= e($isi['username'] ?? '') ?>" placeholder="contoh: rina">
          <small>Huruf kecil, angka, titik, garis bawah. Tiga sampai tiga puluh karakter.</small>
        </div>
        <div class="bidang">
          <label for="id_pegawai">Pemilik akun <span class="wajib">*</span></label>
          <select id="id_pegawai" name="id_pegawai" required>
            <option value="">— pilih pegawai —</option>
            <?php foreach ($pegawaiTersedia as $p): ?>
              <option value="<?= e($p['id_pegawai']) ?>"
                <?= ($isi['id_pegawai'] ?? '') === $p['id_pegawai'] ? 'selected' : '' ?>>
                <?= e($p['nama']) ?> — <?= e($p['jabatan']) ?>, <?= e($p['nama_cabang']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small>Hanya pegawai yang belum punya akun yang muncul di sini.</small>
        </div>
        <div class="bidang">
          <label for="kata_sandi">
            Kata sandi <?= $aksi === 'tambah' ? '<span class="wajib">*</span>' : 'baru' ?>
          </label>
          <input type="password" id="kata_sandi" name="kata_sandi"
                 <?= $aksi === 'tambah' ? 'required' : '' ?> minlength="6" autocomplete="new-password">
          <small>
            <?= $aksi === 'tambah'
                  ? 'Minimal enam karakter.'
                  : 'Dikosongkan berarti kata sandinya tidak diubah.' ?>
            Disimpan sebagai hash, tidak terbaca dari basis data.
          </small>
        </div>
        <div class="bidang">
          <label>Status akun</label>
          <label class="sejajar">
            <input type="checkbox" name="status_aktif" value="1"
              <?= (!isset($isi['status_aktif']) || $isi['status_aktif'] === 't'
                   || $isi['status_aktif'] === '1' || $isi['status_aktif'] === true)
                   ? 'checked' : '' ?>>
            <span>Aktif, boleh masuk</span>
          </label>
          <small>Akun nonaktif tetap tersimpan tetapi ditolak saat masuk.</small>
        </div>
      </div>
      <div class="aksi" style="margin-top:14px">
        <button class="tombol tombol-utama" type="submit">Simpan</button>
        <a class="tombol" href="akun.php">Batal</a>
      </div>
    </div>
  </form>

<?php else: ?>

  <?php if ($tanpaAkun > 0): ?>
    <div class="pesan info">
      Ada <?= (int) $tanpaAkun ?> pegawai yang belum punya akun, jadi belum bisa masuk ke aplikasi.
      Klik Buat akun untuk menambahkannya.
    </div>
  <?php endif; ?>

  <div class="tabel-bungkus">
    <table>
      <thead><tr>
        <th>Username</th><th>Nama pegawai</th><th>Jabatan</th><th>Cabang</th>
        <th>Status</th><th>Terakhir masuk</th><th>Aksi</th>
      </tr></thead>
      <tbody>
      <?php foreach ($daftarAkun as $d): ?>
        <tr>
          <td><code><?= e($d['username']) ?></code>
            <?= $d['username'] === $akun['username']
                  ? ' <span class="lencana">akun Anda</span>' : '' ?></td>
          <td><b><?= e($d['nama']) ?></b></td>
          <td><span class="lencana"><?= e($d['jabatan']) ?></span></td>
          <td><?= e($d['nama_cabang']) ?></td>
          <td><?= $d['status_aktif']
                ? '<span class="lencana l-selesai">Aktif</span>'
                : '<span class="lencana l-dibatalkan">Nonaktif</span>' ?></td>
          <td><?= e(waktu($d['terakhir_masuk'])) ?></td>
          <td class="aksi-sel">
            <a class="tombol kecil" href="?aksi=ubah&amp;username=<?= urlencode($d['username']) ?>">Ubah</a>
            <?php if ($d['username'] !== $akun['username']): ?>
              <a class="tombol kecil bahaya" href="?aksi=hapus&amp;username=<?= urlencode($d['username']) ?>"
                 onclick="return confirm('Hapus akun <?= e($d['username']) ?>? Pegawainya tidak ikut terhapus, hanya aksesnya ke aplikasi.')">Hapus</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
