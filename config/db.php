<?php
/**
 * Koneksi basis data PizzaNova
 * Proyek Basis Data Fase 4 - Kelompok 8, Paralel 7
 *
 * File ini dipanggil oleh seluruh halaman melalui require_once.
 * Seluruh query pada aplikasi memakai prepared statement.
 *
 * CARA MENYESUAIKAN DI KOMPUTER MASING-MASING:
 * ubah nilai pada bagian KONFIGURASI di bawah sesuai PostgreSQL lokal.
 */

// ---------------------------------------------------------------- KONFIGURASI
$DB_HOST = getenv('PGHOST') ?: 'localhost';
$DB_PORT = getenv('PGPORT') ?: '5432';
$DB_NAME = getenv('PGDATABASE') ?: 'pizzavova';
$DB_USER = getenv('PGUSER') ?: 'postgres';
$DB_PASS = getenv('PGPASSWORD') ?: 'fafafafa';

// ------------------------------------------------------------------- KONEKSI
$dsn = "pgsql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME}";

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo '<h2>Koneksi basis data gagal</h2>';
    echo '<p>Periksa kembali konfigurasi pada <code>config/db.php</code>.</p>';
    echo '<p><b>Pesan:</b> ' . htmlspecialchars($e->getMessage()) . '</p>';
    exit;
}

// ---------------------------------------------------------- FUNGSI PEMBANTU

/** Mencegah serangan XSS saat menampilkan data ke halaman. */
function e(?string $teks): string
{
    return htmlspecialchars($teks ?? '', ENT_QUOTES, 'UTF-8');
}

/** Memformat angka menjadi format rupiah, contoh: Rp95.000 */
function rupiah($angka): string
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

/** Menyimpan pesan singkat yang tampil satu kali pada halaman berikutnya. */
function set_pesan(string $tipe, string $isi): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['pesan'] = ['tipe' => $tipe, 'isi' => $isi];
}

function ambil_pesan(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['pesan'])) {
        $pesan = $_SESSION['pesan'];
        unset($_SESSION['pesan']);
        return $pesan;
    }
    return null;
}

/**
 * Membuat id_pesanan baru dengan pola PS0001, PS0002, dan seterusnya.
 * Nomor diambil dari id terbesar yang sudah ada di tabel PESANAN.
 */
function id_pesanan_baru(PDO $pdo): string
{
    $sql  = "SELECT COALESCE(MAX(CAST(SUBSTRING(id_pesanan FROM 3) AS INTEGER)), 0) AS urut
             FROM PESANAN";
    $stmt = $pdo->query($sql);
    $urut = (int) $stmt->fetchColumn() + 1;

    return 'PS' . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
}

/**
 * Mengambil harga satuan sebuah menu yang berlaku pada tanggal tertentu,
 * sesuai aturan bisnis BR-09: harga dibekukan saat pesanan dibuat.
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
    $harga = $stmt->fetchColumn();

    return $harga === false ? null : (float) $harga;
}

/** Daftar nilai yang sah, disamakan dengan constraint CHECK di basis data. */
const STATUS_PESANAN = ['Diterima', 'Diproses', 'Siap', 'Diantar', 'Selesai', 'Dibatalkan'];
const TIPE_PESANAN   = ['Dine-in', 'Takeaway', 'Delivery'];
const UKURAN_MENU    = ['S', 'M', 'L', 'STD'];
