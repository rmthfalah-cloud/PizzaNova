<?php
/**
 * Pengelolaan pegawai beserta baris subclass-nya.
 *
 * PEGAWAI adalah superclass dengan empat subclass: MANAJER, KASIR, KOKI, dan
 * KURIR. Specialization-nya disjoint dan total, jadi setiap pegawai wajib
 * punya tepat satu baris subclass. Hook sesudah_simpan di bawah yang menjaga
 * aturan itu, dan seluruhnya berjalan di dalam satu transaksi.
 */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'PEGAWAI',
    'modul' => 'pegawai',
    'judul' => 'Pegawai',
    'pk'    => ['id_pegawai'],
    'id_auto' => ['id_pegawai', 'PG', 3],
    'list_sql' => "SELECT p.id_pegawai, p.nama, p.no_hp, p.jabatan, p.tgl_masuk,
                          p.gaji_pokok, c.nama_cabang, a.nama AS atasan,
                          ak.username
                   FROM PEGAWAI p
                   JOIN CABANG c            ON c.id_cabang  = p.id_cabang
                   LEFT JOIN PEGAWAI a      ON a.id_pegawai = p.id_atasan
                   LEFT JOIN AKUN_PENGGUNA ak ON ak.id_pegawai = p.id_pegawai",
    'cari' => ['p.nama', 'p.jabatan', 'c.nama_cabang'],
    'urut' => 'p.id_pegawai',
    'list_kolom' => [
        ['label'=>'Kode','field'=>'id_pegawai'],
        ['label'=>'Nama','field'=>'nama'],
        ['label'=>'Jabatan','field'=>'jabatan',
         'format'=>fn($v)=>'<span class="lencana">'.e($v).'</span>'],
        ['label'=>'Cabang','field'=>'nama_cabang'],
        ['label'=>'Atasan','field'=>'atasan'],
        ['label'=>'Nomor HP','field'=>'no_hp'],
        ['label'=>'Masuk','field'=>'tgl_masuk','format'=>fn($v)=>e(waktu($v,'d/m/Y'))],
        ['label'=>'Gaji pokok','field'=>'gaji_pokok','kanan'=>true,'format'=>fn($v)=>e(rupiah($v))],
        ['label'=>'Akun','field'=>'username','format'=>fn($v)=>$v?'<code>'.e($v).'</code>':'—'],
    ],
    'field' => [
        ['nama'=>'nama','label'=>'Nama lengkap','tipe'=>'teks','wajib'=>true,'maks'=>100],
        ['nama'=>'no_hp','label'=>'Nomor HP','tipe'=>'teks','wajib'=>true,'maks'=>15],
        ['nama'=>'tgl_masuk','label'=>'Tanggal masuk','tipe'=>'tanggal','wajib'=>true,
         'bawaan'=>date('Y-m-d')],
        ['nama'=>'gaji_pokok','label'=>'Gaji pokok','tipe'=>'uang','wajib'=>true,
         'petunjuk'=>'Harus lebih dari nol'],
        ['nama'=>'jabatan','label'=>'Jabatan','tipe'=>'pilihan','wajib'=>true,'opsi'=>JABATAN_PEGAWAI],
        ['nama'=>'id_cabang','label'=>'Cabang','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'CABANG','nilai'=>'id_cabang','tampil'=>'nama_cabang','urut'=>'id_cabang']],
        ['nama'=>'id_atasan','label'=>'Atasan','tipe'=>'ref',
         'ref'=>['tabel'=>'PEGAWAI','nilai'=>'id_pegawai',
                 'tampil'=>"nama || ' (' || jabatan || ')'",'urut'=>'nama'],
         'petunjuk'=>'Tidak boleh diisi dirinya sendiri'],

        ['nama'=>'perbarui_username','label'=>'Samakan username dengan nama depan','tipe'=>'boolean',
         'bukan_kolom'=>true,'bawaan'=>'1',
         'petunjuk'=>'Mengubah nama juga mengganti username untuk masuk. Lepas centang bila '
                   . 'username lamanya ingin dipertahankan.'],

        // Field di bawah milik tabel subclass, bukan kolom tabel PEGAWAI.
        ['nama'=>'tunjangan_jabatan','label'=>'Tunjangan jabatan (Manajer)','tipe'=>'uang',
         'bukan_kolom'=>true,'bawaan'=>'2000000'],
        ['nama'=>'no_counter','label'=>'Nomor counter (Kasir)','tipe'=>'angka',
         'bukan_kolom'=>true,'min'=>1,'bawaan'=>'1'],
        ['nama'=>'spesialisasi','label'=>'Spesialisasi (Koki)','tipe'=>'teks',
         'bukan_kolom'=>true,'maks'=>50,'bawaan'=>'Umum'],
        ['nama'=>'level','label'=>'Level (Koki)','tipe'=>'pilihan',
         'bukan_kolom'=>true,'opsi'=>LEVEL_KOKI,'bawaan'=>'Junior'],
        ['nama'=>'no_sim','label'=>'Nomor SIM (Kurir)','tipe'=>'teks',
         'bukan_kolom'=>true,'maks'=>20,'bawaan'=>'-'],
        ['nama'=>'plat_kendaraan','label'=>'Plat kendaraan (Kurir)','tipe'=>'teks',
         'bukan_kolom'=>true,'maks'=>15,'bawaan'=>'-'],
    ],

    'muat_ekstra' => function (PDO $pdo, array $kunci) {
        $q = $pdo->prepare("SELECT mj.tunjangan_jabatan, ks.no_counter,
                                   kk.spesialisasi, kk.level, kr.no_sim, kr.plat_kendaraan
                            FROM PEGAWAI p
                            LEFT JOIN MANAJER mj ON mj.id_pegawai = p.id_pegawai
                            LEFT JOIN KASIR   ks ON ks.id_pegawai = p.id_pegawai
                            LEFT JOIN KOKI    kk ON kk.id_pegawai = p.id_pegawai
                            LEFT JOIN KURIR   kr ON kr.id_pegawai = p.id_pegawai
                            WHERE p.id_pegawai = :id");
        $q->execute([':id' => $kunci['id_pegawai']]);
        return array_filter($q->fetch() ?: [], fn($v) => $v !== null);
    },

    'validasi' => function (PDO $pdo, array $d, string $aksi, array $kunci) {
        $g = [];
        if ($aksi === 'ubah' && !empty($d['id_atasan']) && $d['id_atasan'] === ($kunci['id_pegawai'] ?? null)) {
            $g[] = 'Seorang pegawai tidak boleh menjadi atasan dirinya sendiri.';
        }
        if (isset($d['gaji_pokok']) && (float) $d['gaji_pokok'] <= 0) {
            $g[] = 'Gaji pokok harus lebih dari nol.';
        }
        return $g;
    },

    'sesudah_simpan' => function (PDO $pdo, array $d, string $aksi, array $kunci) {
        $id = $kunci['id_pegawai'] ?? $d['id_pegawai'] ?? null;
        if (!$id) { return; }

        /* Menyelaraskan username dengan nama depan, bila diminta. Dilakukan
           secara eksplisit lewat centang pada form, bukan diam-diam, karena
           mengganti username berarti mengganti cara orang itu masuk. */
        if ($aksi === 'ubah' && !empty($d['perbarui_username'])) {
            $q = $pdo->prepare("SELECT username FROM AKUN_PENGGUNA WHERE id_pegawai = :id");
            $q->execute([':id' => $id]);
            $lamaUser = $q->fetchColumn();

            if ($lamaUser !== false) {
                $baruUser = username_dari_nama($pdo, (string) $d['nama'], (string) $lamaUser);
                if ($baruUser !== $lamaUser) {
                    $pdo->prepare("UPDATE AKUN_PENGGUNA SET username = :b WHERE username = :l")
                        ->execute([':b' => $baruUser, ':l' => $lamaUser]);
                    // Bila yang diubah akun sendiri, sesi ikut disesuaikan.
                    if (($_SESSION['akun']['username'] ?? null) === $lamaUser) {
                        $_SESSION['akun']['username'] = $baruUser;
                    }
                    set_pesan('sukses', "Pegawai diperbarui. Username untuk masuk ikut berubah "
                                      . "dari {$lamaUser} menjadi {$baruUser}.");
                }
            }
        }
        // Nama pada tanda pengenal di bilah atas ikut disegarkan.
        if ($aksi === 'ubah' && ($_SESSION['akun']['id_pegawai'] ?? null) === $id) {
            $_SESSION['akun']['nama'] = (string) $d['nama'];
        }

        /* Baris subclass untuk jabatan yang dipilih dibuat bila belum ada, atau
           diperbarui bila sudah ada. Memakai ON CONFLICT, bukan hapus lalu
           sisipkan ulang, karena baris subclass bisa saja sedang diacu tabel
           lain. KASIR diacu PESANAN, KOKI diacu PENYIAPAN, dan KURIR diacu
           DELIVERY, semuanya dengan ON DELETE RESTRICT. */
        switch ($d['jabatan']) {
            case 'Manajer':
                $pdo->prepare("INSERT INTO MANAJER (id_pegawai, tunjangan_jabatan)
                               VALUES (:id, :t)
                               ON CONFLICT (id_pegawai) DO UPDATE
                               SET tunjangan_jabatan = EXCLUDED.tunjangan_jabatan")
                    ->execute([':id'=>$id, ':t'=>(float)($d['tunjangan_jabatan'] ?: 0)]); break;
            case 'Kasir':
                $pdo->prepare("INSERT INTO KASIR (id_pegawai, no_counter)
                               VALUES (:id, :n)
                               ON CONFLICT (id_pegawai) DO UPDATE
                               SET no_counter = EXCLUDED.no_counter")
                    ->execute([':id'=>$id, ':n'=>(int)($d['no_counter'] ?: 1)]); break;
            case 'Koki':
                $pdo->prepare("INSERT INTO KOKI (id_pegawai, spesialisasi, level)
                               VALUES (:id, :s, :l)
                               ON CONFLICT (id_pegawai) DO UPDATE
                               SET spesialisasi = EXCLUDED.spesialisasi,
                                   level        = EXCLUDED.level")
                    ->execute([':id'=>$id, ':s'=>$d['spesialisasi'] ?: 'Umum',
                               ':l'=>$d['level'] ?: 'Junior']); break;
            case 'Kurir':
                $pdo->prepare("INSERT INTO KURIR (id_pegawai, no_sim, plat_kendaraan)
                               VALUES (:id, :s, :p)
                               ON CONFLICT (id_pegawai) DO UPDATE
                               SET no_sim         = EXCLUDED.no_sim,
                                   plat_kendaraan = EXCLUDED.plat_kendaraan")
                    ->execute([':id'=>$id, ':s'=>$d['no_sim'] ?: '-',
                               ':p'=>$d['plat_kendaraan'] ?: '-']); break;
        }

        /* Baris subclass yang bukan jabatannya dilepas, karena specialization
           PEGAWAI bersifat disjoint: satu pegawai hanya boleh berada di satu
           subclass. Kalau basis data menolaknya, berarti pegawai ini punya
           riwayat pada jabatan lamanya, dan jabatannya memang tidak boleh
           diubah begitu saja. */
        $tabelSub = ['Manajer'=>'MANAJER', 'Kasir'=>'KASIR', 'Koki'=>'KOKI', 'Kurir'=>'KURIR'];
        foreach ($tabelSub as $jabatanLain => $tabelLain) {
            if ($jabatanLain === $d['jabatan']) { continue; }
            $ada = $pdo->prepare("SELECT 1 FROM {$tabelLain} WHERE id_pegawai = :id");
            $ada->execute([':id'=>$id]);
            if (!$ada->fetchColumn()) { continue; }
            try {
                $pdo->prepare("DELETE FROM {$tabelLain} WHERE id_pegawai = :id")
                    ->execute([':id'=>$id]);
            } catch (PDOException $ex) {
                throw new RuntimeException(
                    "Jabatan tidak dapat diubah menjadi {$d['jabatan']}, karena pegawai ini "
                  . "masih punya riwayat sebagai {$jabatanLain} yang tercatat di tabel lain. "
                  . "Basis data menolaknya lewat ON DELETE RESTRICT, supaya data lama tidak "
                  . "kehilangan acuan. Buat pegawai baru bila memang orangnya berganti peran.");
            }
        }
    },
]);
