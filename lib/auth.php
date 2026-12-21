<?php
/**
 * PizzaNova — Autentikasi dan hak akses berdasarkan jabatan.
 *
 * Login memakai tabel AKUN_PENGGUNA (tabel ke-32, tambahan Fase 5). Jabatan
 * tidak disimpan ulang di tabel akun, melainkan dibaca dari PEGAWAI.jabatan —
 * kolom yang sejak Fase 1 berperan sebagai diskriminator subclass PEGAWAI.
 * Jadi pembagian hak akses pada aplikasi ini adalah penerapan langsung dari
 * hierarki superclass–subclass pada rancangan konseptual.
 */

require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ===================== PETA HAK AKSES PER JABATAN ====================== */
/* Kunci array adalah nilai kolom PEGAWAI.jabatan, yang pada basis data
   sudah dibatasi CHECK ke empat nilai berikut.                           */

const AKSES_PERAN = [
    'Manajer' => ['pesanan', 'pembayaran', 'pelanggan', 'reservasi', 'meja',
                  'dapur', 'antaran', 'cabang', 'pegawai', 'akun', 'shift',
                  'menu', 'harga', 'bahan', 'resep', 'stok', 'supplier',
                  'penawaran', 'pembelian', 'laporan'],
    'Kasir'   => ['pesanan', 'pembayaran', 'pelanggan', 'reservasi', 'meja'],
    'Koki'    => ['dapur', 'resep', 'stok'],
    'Kurir'   => ['antaran'],
];

/** Mengembalikan data akun yang sedang masuk, atau null bila belum masuk. */
function akun_aktif(): ?array
{
    return $_SESSION['akun'] ?? null;
}

/** Benar bila ada pengguna yang sedang masuk. */
function sudah_masuk(): bool
{
    return akun_aktif() !== null;
}

/** Benar bila pengguna yang sedang masuk berhak membuka modul tertentu. */
function boleh(string $modul): bool
{
    $a = akun_aktif();
    if (!$a) {
        return false;
    }
    return in_array($modul, AKSES_PERAN[$a['jabatan']] ?? [], true);
}

/**
 * Penjaga halaman. Dipanggil di baris paling atas setiap halaman staf.
 * Bila belum masuk, pengguna dialihkan ke halaman login. Bila sudah masuk
 * tetapi jabatannya tidak berhak, aksesnya ditolak.
 */
function wajib_akses(string $modul, string $basis = '..'): void
{
    if (!sudah_masuk()) {
        set_pesan('gagal', 'Silakan masuk terlebih dahulu untuk membuka halaman tersebut.');
        header('Location: ' . $basis . '/masuk.php');
        exit;
    }
    if (!boleh($modul)) {
        $a = akun_aktif();
        set_pesan('gagal', "Halaman tersebut tidak dapat dibuka oleh jabatan {$a['jabatan']}.");
        header('Location: ' . $basis . '/staf/index.php');
        exit;
    }
}

/**
 * Mencoba masuk. Mengembalikan null bila berhasil, atau pesan kesalahan.
 *
 * Kata sandi dicocokkan dengan password_verify terhadap hash bcrypt yang
 * tersimpan, sehingga kata sandi asli tidak pernah tersimpan di basis data.
 */
function coba_masuk(PDO $pdo, string $username, string $sandi): ?string
{
    $sql = "SELECT a.username, a.kata_sandi, a.status_aktif,
                   p.id_pegawai, p.nama, p.jabatan, p.id_cabang,
                   c.nama_cabang
            FROM AKUN_PENGGUNA a
            JOIN PEGAWAI p ON p.id_pegawai = a.id_pegawai
            JOIN CABANG  c ON c.id_cabang  = p.id_cabang
            WHERE a.username = :u";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':u' => strtolower(trim($username))]);
    $baris = $stmt->fetch();

    if (!$baris || !password_verify($sandi, $baris['kata_sandi'])) {
        // Pesan sengaja tidak membedakan username salah dan sandi salah.
        return 'Username atau kata sandi tidak cocok.';
    }
    if (!$baris['status_aktif']) {
        return 'Akun ini sedang dinonaktifkan. Hubungi manajer cabang.';
    }

    $pdo->prepare("UPDATE AKUN_PENGGUNA SET terakhir_masuk = CURRENT_TIMESTAMP
                   WHERE username = :u")->execute([':u' => $baris['username']]);

    session_regenerate_id(true);
    $_SESSION['akun'] = [
        'username'    => $baris['username'],
        'id_pegawai'  => $baris['id_pegawai'],
        'nama'        => $baris['nama'],
        'jabatan'     => $baris['jabatan'],
        'id_cabang'   => $baris['id_cabang'],
        'nama_cabang' => $baris['nama_cabang'],
    ];
    return null;
}

/**
 * Menyusun username dari nama pegawai, memakai kata pertamanya.
 *
 * Contoh: "Siti Nurhaliza" menjadi "siti". Bila username itu sudah dipakai
 * akun lain, ditambahkan angka di belakangnya: siti2, siti3, dan seterusnya.
 * Bentuknya disesuaikan dengan constraint CHECK pada basis data, yaitu huruf
 * kecil, angka, titik, dan garis bawah, sepanjang tiga sampai tiga puluh
 * karakter.
 *
 * Parameter $usernameSekarang dikecualikan dari pemeriksaan bentrok, supaya
 * akun yang sedang diubah tidak dianggap bentrok dengan dirinya sendiri.
 */
function username_dari_nama(PDO $pdo, string $nama, ?string $usernameSekarang = null): string
{
    $potong = preg_split('/\s+/', trim($nama));
    $dasar  = preg_replace('/[^a-z0-9]/', '', strtolower($potong[0] ?? ''));

    // Nama depan yang terlalu pendek, misalnya "Bu", dilengkapi nama berikutnya.
    if (strlen($dasar) < 3) {
        $dasar = preg_replace('/[^a-z0-9]/', '', strtolower(implode('', $potong)));
    }
    if ($dasar === '') {
        $dasar = 'pengguna';
    }
    $dasar = substr($dasar, 0, 27);
    if (strlen($dasar) < 3) {
        $dasar = str_pad($dasar, 3, '0');
    }

    $cek   = $pdo->prepare("SELECT 1 FROM AKUN_PENGGUNA
                            WHERE username = :u AND username <> :s");
    $calon = $dasar;
    for ($n = 2; $n <= 99; $n++) {
        $cek->execute([':u' => $calon, ':s' => $usernameSekarang ?? '']);
        if (!$cek->fetchColumn()) {
            return $calon;
        }
        $calon = $dasar . $n;
    }
    return $dasar . substr((string) time(), -4);
}

/** Mengakhiri sesi. */
function keluar(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
