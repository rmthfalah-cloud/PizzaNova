<?php
/**
 * PizzaNova — Konfigurasi koneksi basis data dan fungsi pembantu umum.
 * Tugas Proyek Fase 5, Kelompok 8 Paralel Praktikum 7.
 *
 * Seluruh halaman memanggil berkas ini lebih dahulu. Variabel $pdo yang
 * dibuat di sini dipakai oleh semua modul; jangan diganti namanya.
 */

/* ============================== KONFIGURASI ============================== */
/* Sesuaikan empat baris berikut dengan PostgreSQL di komputer masing-masing. */

$DB_HOST = getenv('PGHOST') ?: 'localhost';
$DB_PORT = getenv('PGPORT') ?: '5432';
$DB_NAME = getenv('PGDATABASE') ?: 'pizzanova';
$DB_USER = getenv('PGUSER') ?: 'postgres';
$DB_PASS = getenv('PGPASSWORD') ?: 'postgres';

/* ======================== PEMBUKAAN KONEKSI PDO ========================= */

$dsn = "pgsql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME}";

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        // Kesalahan dilemparkan sebagai exception, bukan dibiarkan diam-diam.
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Hasil query dibaca sebagai array berindeks nama kolom.
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Prepared statement benar-benar dijalankan PostgreSQL, bukan ditiru PHP.
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8">'
       . '<div style="font-family:system-ui;max-width:40rem;margin:4rem auto;padding:1.5rem;'
       . 'border:1px solid #e3ded4;border-radius:12px;background:#fff">'
       . '<h2 style="color:#C1442A;margin-top:0">Koneksi basis data gagal</h2>'
       . '<p>Periksa kembali bagian KONFIGURASI pada <code>config/db.php</code>.</p>'
       . '<p style="color:#6b6257;font-size:.9rem">Pesan: '
       . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p></div>';
    exit;
}

/* ===================== DAFTAR NILAI SAH (IKUT CHECK) ===================== */
/* Nilainya disamakan persis dengan constraint CHECK pada basis data Fase 3,
   supaya aplikasi menolak lebih dulu sebelum basis data yang menolak.      */

const STATUS_PESANAN  = ['Diterima', 'Diproses', 'Siap', 'Diantar', 'Selesai', 'Dibatalkan'];
const TIPE_PESANAN    = ['Dine-in', 'Takeaway', 'Delivery'];
const UKURAN_MENU     = ['S', 'M', 'L', 'STD'];
const KATEGORI_MENU   = ['Pizza', 'Minuman', 'Paket'];
const JABATAN_PEGAWAI = ['Manajer', 'Kasir', 'Koki', 'Kurir'];
const CRUST_PIZZA     = ['Thin', 'Pan', 'Stuffed'];
const LEVEL_KOKI      = ['Junior', 'Senior', 'Head'];
const METODE_BAYAR    = ['Tunai', 'Kartu', 'QRIS', 'Transfer'];
const STATUS_BAYAR    = ['Lunas', 'Pending', 'Gagal'];
const AREA_MEJA       = ['Indoor', 'Outdoor', 'Smoking'];
const STATUS_MEJA     = ['Kosong', 'Terisi'];
const STATUS_RESERVASI = ['Terjadwal', 'Hadir', 'Batal'];
const STATUS_HADIR    = ['Terjadwal', 'Hadir', 'Izin', 'Alpa'];
const PENYAJIAN_MINUM = ['Dingin', 'Panas'];

/* ========================= FUNGSI PEMBANTU UMUM ========================= */

/** Meloloskan teks sebelum ditampilkan, supaya aman dari serangan XSS. */
function e(?string $teks): string
{
    return htmlspecialchars($teks ?? '', ENT_QUOTES, 'UTF-8');
}

/** Memformat angka menjadi rupiah. */
function rupiah($nilai): string
{
    return 'Rp' . number_format((float) $nilai, 0, ',', '.');
}

/** Memformat timestamp dari basis data menjadi tanggal yang mudah dibaca. */
function waktu(?string $ts, string $pola = 'd/m/Y H:i'): string
{
    if (!$ts) {
        return '—';
    }
    return date($pola, strtotime($ts));
}

/** Menyimpan pesan singkat untuk ditampilkan pada halaman berikutnya. */
function set_pesan(string $jenis, string $teks): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['pesan'] = ['jenis' => $jenis, 'teks' => $teks];
}

/** Mengambil sekaligus menghapus pesan yang tersimpan. */
function ambil_pesan(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['pesan'])) {
        return null;
    }
    $p = $_SESSION['pesan'];
    unset($_SESSION['pesan']);
    return $p;
}

/* ====================== PEMBANTU KHUSUS BASIS DATA ====================== */

/**
 * Membuat nomor urut berikutnya untuk sebuah tabel.
 * Contoh: id_baru($pdo, 'PESANAN', 'id_pesanan', 'PS', 4) menghasilkan PS0016.
 */
function id_baru(PDO $pdo, string $tabel, string $kolom, string $awalan, int $digit): string
{
    // Posisi awal dihitung dari panjang awalan yang ditulis pemrogram, lalu
    // ditempelkan sebagai angka. Posisi pada SUBSTRING tidak boleh dikirim
    // sebagai parameter terikat, karena PostgreSQL akan menganggapnya pola
    // ekspresi reguler, bukan nomor karakter.
    $mulai = strlen($awalan) + 1;
    $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING({$kolom} FROM {$mulai}) AS INTEGER)), 0) + 1 AS n
            FROM {$tabel}
            WHERE {$kolom} LIKE :pola";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':pola' => $awalan . '%']);
    $n = (int) $stmt->fetchColumn();
    return $awalan . str_pad((string) $n, $digit, '0', STR_PAD_LEFT);
}

/**
 * Mengambil harga yang berlaku hari ini untuk sebuah menu dan ukuran.
 *
 * Inilah penegakan BR-09 di sisi aplikasi: harga dibaca dari RIWAYAT_HARGA
 * satu kali saat pesanan dibuat, lalu disalin ke DETAIL_PESANAN.harga_satuan.
 * Dengan begitu perubahan harga di kemudian hari tidak mengubah nilai
 * pesanan yang sudah terjadi.
 */
function harga_berlaku(PDO $pdo, string $idMenu, string $ukuran): ?float
{
    $sql = "SELECT harga
            FROM RIWAYAT_HARGA
            WHERE id_menu = :id_menu
              AND ukuran  = :ukuran
              AND CURRENT_DATE >= tgl_mulai
              AND (tgl_selesai IS NULL OR CURRENT_DATE <= tgl_selesai)
            ORDER BY tgl_mulai DESC
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id_menu' => $idMenu, ':ukuran' => $ukuran]);
    $h = $stmt->fetchColumn();
    return $h === false ? null : (float) $h;
}

/**
 * Mencari pelanggan berdasarkan nomor HP, atau membuat barisnya bila belum ada.
 *
 * Dipakai oleh form pesanan yang membolehkan kasir mengetik nama pelanggan
 * secara bebas. Nomor HP wajib diisi karena kolom PELANGGAN.no_hp bersifat
 * UNIQUE NOT NULL, sekaligus menjadi penanda bahwa dua nama yang sama tetap
 * merupakan dua orang berbeda.
 *
 * Mengembalikan id_pelanggan.
 */
function pelanggan_cari_atau_buat(PDO $pdo, string $nama, string $noHp, ?string $email = null): string
{
    $noHp = preg_replace('/[^0-9+]/', '', $noHp);

    $cek = $pdo->prepare("SELECT id_pelanggan FROM PELANGGAN WHERE no_hp = :hp");
    $cek->execute([':hp' => $noHp]);
    $ada = $cek->fetchColumn();
    if ($ada !== false) {
        return (string) $ada;
    }

    $id  = id_baru($pdo, 'PELANGGAN', 'id_pelanggan', 'PL', 3);
    $ins = $pdo->prepare(
        "INSERT INTO PELANGGAN (id_pelanggan, nama, no_hp, email, poin_loyalti, tgl_daftar)
         VALUES (:id, :nama, :hp, :email, 0, CURRENT_DATE)"
    );
    $ins->execute([
        ':id'    => $id,
        ':nama'  => $nama,
        ':hp'    => $noHp,
        ':email' => $email !== '' ? $email : null,
    ]);
    return $id;
}

/** Daftar menu aktif beserta harga yang berlaku hari ini, untuk dropdown. */
function daftar_menu_aktif(PDO $pdo): array
{
    $sql = "SELECT m.id_menu, m.nama_menu, m.kategori,
                   rh.ukuran, rh.harga
            FROM MENU m
            JOIN RIWAYAT_HARGA rh ON rh.id_menu = m.id_menu
            WHERE m.status_aktif = TRUE
              AND CURRENT_DATE >= rh.tgl_mulai
              AND (rh.tgl_selesai IS NULL OR CURRENT_DATE <= rh.tgl_selesai)
            ORDER BY m.kategori, m.nama_menu,
                     CASE rh.ukuran WHEN 'S' THEN 1 WHEN 'M' THEN 2
                                    WHEN 'L' THEN 3 ELSE 4 END";
    return $pdo->query($sql)->fetchAll();
}

/** Kasir yang bertugas di sebuah cabang, dipakai untuk pesanan dari web publik. */
function kasir_cabang(PDO $pdo, string $idCabang): ?string
{
    $sql = "SELECT k.id_pegawai
            FROM KASIR k
            JOIN PEGAWAI p ON p.id_pegawai = k.id_pegawai
            WHERE p.id_cabang = :cb
            ORDER BY k.id_pegawai
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':cb' => $idCabang]);
    $v = $stmt->fetchColumn();
    return $v === false ? null : (string) $v;
}

/** Menghitung total harga sebuah pesanan dari detailnya (atribut turunan). */
function total_pesanan(PDO $pdo, string $idPesanan): float
{
    $sql = "SELECT COALESCE(SUM(jumlah * harga_satuan), 0)
            FROM DETAIL_PESANAN WHERE id_pesanan = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $idPesanan]);
    return (float) $stmt->fetchColumn();
}
