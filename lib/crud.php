<?php
/**
 * PizzaNova — Kerangka CRUD bersama untuk tabel master.
 *
 * Lima belas modul pengelolaan data pada aplikasi ini berbentuk sama: sebuah
 * daftar, sebuah form tambah, sebuah form ubah, dan tombol hapus. Daripada
 * menyalin kode yang sama lima belas kali, polanya dikumpulkan di berkas ini,
 * sedangkan setiap modul cukup menuliskan definisi tabelnya sendiri.
 *
 * Yang tetap eksplisit di tiap modul: nama tabel, kolom, query daftar, dan
 * aturan validasinya. Jadi SQL setiap modul tetap bisa ditunjuk dan dijelaskan.
 *
 * Nama tabel dan nama kolom berasal dari definisi yang ditulis pemrogram,
 * bukan dari masukan pengguna. Seluruh NILAI tetap dikirim lewat prepared
 * statement, sehingga aman dari SQL injection.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';

/* ===================== PEMBANTU PENYUSUN ELEMEN FORM ==================== */

function crud_opsi_ref(PDO $pdo, array $ref): array
{
    $sql = "SELECT {$ref['nilai']} AS v, {$ref['tampil']} AS t FROM {$ref['tabel']}";
    if (!empty($ref['syarat'])) {
        $sql .= " WHERE {$ref['syarat']}";
    }
    $sql .= " ORDER BY " . ($ref['urut'] ?? $ref['tampil']);
    $out = [];
    foreach ($pdo->query($sql) as $r) {
        $out[(string) $r['v']] = (string) $r['t'];
    }
    return $out;
}

function crud_input(PDO $pdo, array $f, $nilai, bool $kunci = false): string
{
    $n  = e($f['nama']);
    $v  = $nilai === null ? '' : (string) $nilai;
    $ro = $kunci ? ' readonly' : '';
    $wj = !empty($f['wajib']) ? ' required' : '';

    switch ($f['tipe']) {
        case 'pilihan':
            $h = "<select name=\"{$n}\" id=\"{$n}\"{$wj}" . ($kunci ? ' disabled' : '') . '>';
            if (empty($f['wajib'])) {
                $h .= '<option value="">— tidak diisi —</option>';
            }
            foreach ($f['opsi'] as $o) {
                $sel = ((string) $o === $v) ? ' selected' : '';
                $h .= '<option value="' . e($o) . "\"{$sel}>" . e($o) . '</option>';
            }
            $h .= '</select>';
            if ($kunci) {
                $h .= "<input type=\"hidden\" name=\"{$n}\" value=\"" . e($v) . '">';
            }
            return $h;

        case 'ref':
            $opsi = crud_opsi_ref($pdo, $f['ref']);
            $h = "<select name=\"{$n}\" id=\"{$n}\"{$wj}" . ($kunci ? ' disabled' : '') . '>';
            if (empty($f['wajib'])) {
                $h .= '<option value="">— tidak diisi —</option>';
            }
            foreach ($opsi as $k => $t) {
                $sel = ((string) $k === $v) ? ' selected' : '';
                $h .= '<option value="' . e($k) . "\"{$sel}>" . e($t) . '</option>';
            }
            $h .= '</select>';
            if ($kunci) {
                $h .= "<input type=\"hidden\" name=\"{$n}\" value=\"" . e($v) . '">';
            }
            return $h;

        case 'boolean':
            $c = ($v === '1' || $v === 't' || $v === 'true') ? ' checked' : '';
            return "<label class=\"sejajar\"><input type=\"checkbox\" name=\"{$n}\" value=\"1\"{$c}"
                 . ($kunci ? ' disabled' : '') . '> <span>Ya</span></label>';

        case 'teks_panjang':
            return "<textarea name=\"{$n}\" id=\"{$n}\" rows=\"3\"{$wj}{$ro}>" . e($v) . '</textarea>';

        case 'angka':
            $step = $f['step'] ?? '1';
            $min  = isset($f['min']) ? ' min="' . e((string) $f['min']) . '"' : '';
            return "<input type=\"number\" step=\"{$step}\"{$min} name=\"{$n}\" id=\"{$n}\" value=\""
                 . e($v) . "\"{$wj}{$ro}>";

        case 'uang':
            return "<input type=\"number\" step=\"0.01\" min=\"0\" name=\"{$n}\" id=\"{$n}\" value=\""
                 . e($v) . "\"{$wj}{$ro}>";

        case 'tanggal':
            return "<input type=\"date\" name=\"{$n}\" id=\"{$n}\" value=\""
                 . e(substr($v, 0, 10)) . "\"{$wj}{$ro}>";

        case 'waktu':
            return "<input type=\"time\" name=\"{$n}\" id=\"{$n}\" value=\""
                 . e(substr($v, 0, 5)) . "\"{$wj}{$ro}>";

        case 'waktu_penuh':
            $vv = $v ? date('Y-m-d\TH:i', strtotime($v)) : '';
            return "<input type=\"datetime-local\" name=\"{$n}\" id=\"{$n}\" value=\""
                 . e($vv) . "\"{$wj}{$ro}>";

        default: // teks
            $mx = isset($f['maks']) ? ' maxlength="' . (int) $f['maks'] . '"' : '';
            return "<input type=\"text\" name=\"{$n}\" id=\"{$n}\" value=\"" . e($v)
                 . "\"{$mx}{$wj}{$ro}>";
    }
}

/** Mengambil nilai sebuah field dari form, sudah disesuaikan tipenya. */
function crud_ambil($f)
{
    $nama = $f['nama'];
    if ($f['tipe'] === 'boolean') {
        return isset($_POST[$nama]) ? 1 : 0;
    }
    $v = trim((string) ($_POST[$nama] ?? ''));
    if ($v === '') {
        return null;
    }
    if ($f['tipe'] === 'waktu_penuh') {
        return str_replace('T', ' ', $v);
    }
    return $v;
}

/* ========================= MESIN UTAMA CRUD ============================= */

function jalankan_crud(PDO $pdo, array $def): void
{
    wajib_akses($def['modul'], '..');

    $aksi  = $_GET['aksi'] ?? 'daftar';
    $pk    = $def['pk'];
    $tabel = $def['tabel'];
    $diri  = basename($_SERVER['PHP_SELF']);

    // Nilai kunci primer yang sedang dibuka, diambil dari query string.
    $kunci = [];
    foreach ($pk as $k) {
        if (isset($_GET[$k])) {
            $kunci[$k] = $_GET[$k];
        }
    }
    $punyaKunci = count($kunci) === count($pk);

    /* ----------------------------- SIMPAN ----------------------------- */
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($aksi, ['tambah', 'ubah'], true)) {
        try {
            $data   = [];
            $galat  = [];
            foreach ($def['field'] as $f) {
                if ($aksi === 'ubah' && !empty($f['hanya_tambah'])) {
                    continue;
                }
                $nilai = crud_ambil($f);
                if (!empty($f['wajib']) && ($nilai === null || $nilai === '')) {
                    $galat[] = 'Kolom ' . $f['label'] . ' wajib diisi.';
                }
                $data[$f['nama']] = $nilai;
            }

            // Validasi tambahan khusus modul, bila didefinisikan.
            if (isset($def['validasi'])) {
                $galat = array_merge($galat, (array) $def['validasi']($pdo, $data, $aksi, $kunci));
            }

            if ($galat) {
                throw new RuntimeException(implode(' ', $galat));
            }

            // Seluruh penyimpanan dibungkus transaksi, supaya baris induk dan
            // baris turunannya (bila ada) tersimpan sekaligus atau tidak sama
            // sekali. Contohnya PEGAWAI yang selalu disertai baris subclass.
            $pdo->beginTransaction();

            // Field bertanda bukan_kolom milik tabel lain (umumnya tabel
            // subclass). Nilainya tetap dikumpulkan dan diteruskan ke
            // sesudah_simpan, tetapi tidak ikut INSERT atau UPDATE tabel induk.
            $ekstra = [];
            foreach ($def['field'] as $f) {
                if (!empty($f['bukan_kolom']) && array_key_exists($f['nama'], $data)) {
                    $ekstra[$f['nama']] = $data[$f['nama']];
                    unset($data[$f['nama']]);
                }
            }
            $semuaNilai = $data + $ekstra;

            if ($aksi === 'tambah') {
                // Kunci primer dibuat otomatis bila modul memintanya.
                if (!empty($def['id_auto'])) {
                    [$kol, $awalan, $digit] = $def['id_auto'];
                    $data[$kol] = id_baru($pdo, $tabel, $kol, $awalan, $digit);
                    $semuaNilai[$kol] = $data[$kol];
                }
                $kolom = array_keys($data);
                $titik = array_map(fn($k) => ':' . $k, $kolom);
                $sql = "INSERT INTO {$tabel} (" . implode(', ', $kolom) . ')
                        VALUES (' . implode(', ', $titik) . ')';
                $stmt = $pdo->prepare($sql);
                foreach ($data as $k => $v) {
                    $stmt->bindValue(':' . $k, $v);
                }
                $stmt->execute();
                set_pesan('sukses', $def['judul'] . ' berhasil ditambahkan.');
            } else {
                $set = [];
                foreach (array_keys($data) as $k) {
                    if (in_array($k, $pk, true)) {
                        continue;
                    }
                    $set[] = "{$k} = :{$k}";
                }
                $where = [];
                foreach ($pk as $k) {
                    $where[] = "{$k} = :pk_{$k}";
                }
                $sql  = "UPDATE {$tabel} SET " . implode(', ', $set)
                      . ' WHERE ' . implode(' AND ', $where);
                $stmt = $pdo->prepare($sql);
                foreach ($data as $k => $v) {
                    if (in_array($k, $pk, true)) {
                        continue;
                    }
                    $stmt->bindValue(':' . $k, $v);
                }
                foreach ($pk as $k) {
                    $stmt->bindValue(':pk_' . $k, $kunci[$k]);
                }
                $stmt->execute();
                set_pesan('sukses', $def['judul'] . ' berhasil diperbarui.');
            }

            // Langkah lanjutan khusus modul, misalnya menulis baris subclass.
            if (isset($def['sesudah_simpan'])) {
                $def['sesudah_simpan']($pdo, $semuaNilai, $aksi, $kunci);
            }

            $pdo->commit();
            header('Location: ' . $diri);
            exit;

        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_pesan('gagal', 'Gagal menyimpan: ' . $ex->getMessage());
            // Form ditampilkan ulang di bawah dengan isian terakhir.
        }
    }

    /* ----------------------------- HAPUS ------------------------------ */
    if ($aksi === 'hapus' && $punyaKunci) {
        try {
            $where = [];
            foreach ($pk as $k) {
                $where[] = "{$k} = :{$k}";
            }
            $stmt = $pdo->prepare("DELETE FROM {$tabel} WHERE " . implode(' AND ', $where));
            foreach ($pk as $k) {
                $stmt->bindValue(':' . $k, $kunci[$k]);
            }
            $stmt->execute();
            set_pesan('sukses', $def['judul'] . ' berhasil dihapus.');
        } catch (PDOException $ex) {
            // Biasanya karena ON DELETE RESTRICT: baris ini masih dipakai tabel lain.
            set_pesan('gagal', 'Tidak dapat dihapus karena datanya masih dipakai tabel lain. '
                             . 'Pesan basis data: ' . $ex->getMessage());
        }
        header('Location: ' . $diri);
        exit;
    }

    /* -------------------- DATA UNTUK FORM UBAH ------------------------ */
    $isi = [];
    if ($aksi === 'ubah' && $punyaKunci && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $where = [];
        foreach ($pk as $k) {
            $where[] = "{$k} = :{$k}";
        }
        $stmt = $pdo->prepare("SELECT * FROM {$tabel} WHERE " . implode(' AND ', $where));
        foreach ($pk as $k) {
            $stmt->bindValue(':' . $k, $kunci[$k]);
        }
        $stmt->execute();
        $isi = $stmt->fetch() ?: [];
        if (!$isi) {
            set_pesan('gagal', 'Data yang hendak diubah tidak ditemukan.');
            header('Location: ' . $diri);
            exit;
        }
        // Nilai field yang berasal dari tabel lain dimuat terpisah.
        if (isset($def['muat_ekstra'])) {
            $isi = array_merge($isi, (array) $def['muat_ekstra']($pdo, $kunci, $isi));
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $isi = $_POST;  // supaya isian terakhir tidak hilang saat validasi gagal
    }

    /* ------------------------- QUERY DAFTAR --------------------------- */
    $cari  = trim((string) ($_GET['q'] ?? ''));
    $sql   = $def['list_sql'];
    $param = [];
    if ($cari !== '' && !empty($def['cari'])) {
        $pot = [];
        foreach ($def['cari'] as $i => $kol) {
            $pot[] = "CAST({$kol} AS TEXT) ILIKE :q{$i}";
            $param[":q{$i}"] = '%' . $cari . '%';
        }
        $sql .= (stripos($sql, ' where ') !== false ? ' AND ' : ' WHERE ')
              . '(' . implode(' OR ', $pot) . ')';
    }
    if (!empty($def['urut'])) {
        $sql .= ' ORDER BY ' . $def['urut'];
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    $baris = $stmt->fetchAll();

    /* ---------------------------- TAMPILAN ---------------------------- */
    $judul = $def['judul'];
    $basis = '..';
    require __DIR__ . '/../layout/header.php';
    ?>

    <div class="kepala">
      <div>
        <h1><?= e($def['judul']) ?></h1>
        <p class="keterangan">
          <?= e($def['catatan'] ?? '') ?>
          <?= count($baris) ?> baris ditampilkan dari tabel <code><?= e($tabel) ?></code>.
        </p>
      </div>
      <div class="aksi">
        <?php if ($aksi === 'daftar'): ?>
          <a class="tombol tombol-utama" href="?aksi=tambah">+ Tambah</a>
        <?php else: ?>
          <a class="tombol" href="<?= e($diri) ?>">Kembali ke daftar</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($aksi === 'tambah' || $aksi === 'ubah'): ?>
      <form method="post" action="?aksi=<?= e($aksi) ?><?php
          foreach ($kunci as $k => $v) { echo '&amp;' . e($k) . '=' . e($v); } ?>">
        <div class="kartu">
          <h3><?= $aksi === 'tambah' ? 'Tambah' : 'Ubah' ?> <?= e($def['judul']) ?></h3>
          <div class="kisi-form">
            <?php foreach ($def['field'] as $f):
                if ($aksi === 'ubah' && !empty($f['hanya_tambah'])) { continue; }
                $kunciField = ($aksi === 'ubah' && in_array($f['nama'], $pk, true)); ?>
              <div class="bidang">
                <label for="<?= e($f['nama']) ?>">
                  <?= e($f['label']) ?><?= !empty($f['wajib']) ? ' <span class="wajib">*</span>' : '' ?>
                </label>
                <?= crud_input($pdo, $f, $isi[$f['nama']] ?? ($f['bawaan'] ?? null), $kunciField) ?>
                <?php if (!empty($f['petunjuk'])): ?>
                  <small><?= e($f['petunjuk']) ?></small>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="aksi" style="margin-top:14px">
            <button class="tombol tombol-utama" type="submit">Simpan</button>
            <a class="tombol" href="<?= e($diri) ?>">Batal</a>
          </div>
        </div>
      </form>

    <?php else: ?>

      <?php if (!empty($def['cari'])): ?>
        <form class="kartu baris-cari" method="get">
          <div class="bidang" style="flex:1">
            <label for="q">Cari</label>
            <input type="text" id="q" name="q" value="<?= e($cari) ?>"
                   placeholder="<?= e($def['petunjuk_cari'] ?? 'Ketik kata kunci') ?>">
          </div>
          <div class="aksi">
            <button class="tombol tombol-utama" type="submit">Terapkan</button>
            <a class="tombol" href="<?= e($diri) ?>">Atur ulang</a>
          </div>
        </form>
      <?php endif; ?>

      <div class="tabel-bungkus">
        <table>
          <thead>
            <tr>
              <?php foreach ($def['list_kolom'] as $k): ?>
                <th class="<?= !empty($k['kanan']) ? 'angka-kanan' : '' ?>"><?= e($k['label']) ?></th>
              <?php endforeach; ?>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
          <?php if (!$baris): ?>
            <tr><td colspan="<?= count($def['list_kolom']) + 1 ?>" class="kosong">
              Belum ada data yang cocok.</td></tr>
          <?php endif; ?>
          <?php foreach ($baris as $b): ?>
            <tr>
              <?php foreach ($def['list_kolom'] as $k):
                  $v = $b[$k['field']] ?? null;
                  if (isset($k['format'])) { $teks = $k['format']($v, $b); }
                  else { $teks = e($v === null ? '—' : (string) $v); } ?>
                <td class="<?= !empty($k['kanan']) ? 'angka-kanan' : '' ?>"><?= $teks ?></td>
              <?php endforeach; ?>
              <td class="aksi-sel">
                <?php $qs = [];
                      foreach ($pk as $k) { $qs[] = $k . '=' . urlencode((string) $b[$k]); }
                      $qs = implode('&amp;', $qs); ?>
                <a class="tombol kecil" href="?aksi=ubah&amp;<?= $qs ?>">Ubah</a>
                <a class="tombol kecil bahaya" href="?aksi=hapus&amp;<?= $qs ?>"
                   onclick="return confirm('Hapus baris ini? Tindakan ini tidak dapat dibatalkan.')">Hapus</a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if (!empty($def['penjelasan'])): ?>
        <p class="petunjuk" style="margin-top:14px"><?= e($def['penjelasan']) ?></p>
      <?php endif; ?>

    <?php endif; ?>

    <?php
    require __DIR__ . '/../layout/footer.php';
}
