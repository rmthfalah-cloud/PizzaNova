<?php
/**
 * Pengelolaan menu beserta baris subclass PIZZA, MINUMAN, atau PAKET.
 * Pola subclass-nya sama dengan PEGAWAI: disjoint dan total.
 */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'MENU',
    'modul' => 'menu',
    'judul' => 'Menu',
    'pk'    => ['id_menu'],
    'id_auto' => ['id_menu', 'MN', 3],
    'penjelasan' => 'Harga tidak disimpan di tabel MENU, melainkan di RIWAYAT_HARGA, '
                  . 'supaya harga lama tetap tersimpan saat harga diperbarui. Atur harganya '
                  . 'pada halaman Riwayat Harga.',
    'list_sql' => "SELECT m.id_menu, m.nama_menu, m.kategori, m.deskripsi, m.status_aktif,
                          (SELECT rh.harga FROM RIWAYAT_HARGA rh
                            WHERE rh.id_menu = m.id_menu
                              AND CURRENT_DATE >= rh.tgl_mulai
                              AND (rh.tgl_selesai IS NULL OR CURRENT_DATE <= rh.tgl_selesai)
                            ORDER BY rh.harga LIMIT 1) AS harga_mulai,
                          (SELECT COUNT(*) FROM RESEP r WHERE r.id_menu = m.id_menu) AS bahan
                   FROM MENU m",
    'cari' => ['m.nama_menu', 'm.kategori', 'm.deskripsi'],
    'urut' => 'm.kategori, m.nama_menu',
    'list_kolom' => [
        ['label'=>'Kode','field'=>'id_menu'],
        ['label'=>'Nama menu','field'=>'nama_menu'],
        ['label'=>'Kategori','field'=>'kategori',
         'format'=>fn($v)=>'<span class="lencana">'.e($v).'</span>'],
        ['label'=>'Deskripsi','field'=>'deskripsi'],
        ['label'=>'Mulai dari','field'=>'harga_mulai','kanan'=>true,
         'format'=>fn($v)=>$v===null?'belum ada harga':e(rupiah($v))],
        ['label'=>'Bahan','field'=>'bahan','kanan'=>true],
        ['label'=>'Aktif','field'=>'status_aktif',
         'format'=>fn($v)=>($v?'<span class="lencana l-selesai">Aktif</span>'
                              :'<span class="lencana l-dibatalkan">Nonaktif</span>')],
    ],
    'field' => [
        ['nama'=>'nama_menu','label'=>'Nama menu','tipe'=>'teks','wajib'=>true,'maks'=>100],
        ['nama'=>'deskripsi','label'=>'Deskripsi','tipe'=>'teks_panjang','maks'=>255],
        ['nama'=>'kategori','label'=>'Kategori','tipe'=>'pilihan','wajib'=>true,'opsi'=>KATEGORI_MENU],
        ['nama'=>'status_aktif','label'=>'Tampilkan di katalog','tipe'=>'boolean','bawaan'=>'1'],

        // Field di bawah milik tabel subclass, bukan kolom tabel MENU.
        ['nama'=>'jenis_crust','label'=>'Jenis crust (Pizza)','tipe'=>'pilihan','bukan_kolom'=>true,
         'opsi'=>CRUST_PIZZA,'bawaan'=>'Thin','petunjuk'=>'Hanya dipakai bila kategorinya Pizza'],
        ['nama'=>'is_vegetarian','label'=>'Vegetarian (Pizza)','tipe'=>'boolean','bukan_kolom'=>true],
        ['nama'=>'volume_ml','label'=>'Volume ml (Minuman)','tipe'=>'angka','bukan_kolom'=>true,
         'min'=>1,'bawaan'=>'350','petunjuk'=>'Hanya dipakai bila kategorinya Minuman'],
        ['nama'=>'penyajian','label'=>'Penyajian (Minuman)','tipe'=>'pilihan','bukan_kolom'=>true,
         'opsi'=>PENYAJIAN_MINUM,'bawaan'=>'Dingin'],
        ['nama'=>'tgl_awal_promo','label'=>'Promo mulai (Paket)','tipe'=>'tanggal','bukan_kolom'=>true,
         'bawaan'=>date('Y-m-d'),'petunjuk'=>'Hanya dipakai bila kategorinya Paket'],
        ['nama'=>'tgl_akhir_promo','label'=>'Promo sampai (Paket)','tipe'=>'tanggal','bukan_kolom'=>true,
         'bawaan'=>date('Y-m-d', strtotime('+90 days'))],
    ],

    'muat_ekstra' => function (PDO $pdo, array $kunci) {
        $q = $pdo->prepare("SELECT pz.jenis_crust, pz.is_vegetarian,
                                   mn.volume_ml, mn.penyajian,
                                   pk.tgl_awal_promo, pk.tgl_akhir_promo
                            FROM MENU m
                            LEFT JOIN PIZZA   pz ON pz.id_menu = m.id_menu
                            LEFT JOIN MINUMAN mn ON mn.id_menu = m.id_menu
                            LEFT JOIN PAKET   pk ON pk.id_menu = m.id_menu
                            WHERE m.id_menu = :id");
        $q->execute([':id' => $kunci['id_menu']]);
        return array_filter($q->fetch() ?: [], fn($v) => $v !== null);
    },

    'validasi' => function (PDO $pdo, array $d, string $aksi, array $kunci) {
        $g = [];
        if (($d['kategori'] ?? '') === 'Paket'
            && !empty($d['tgl_awal_promo']) && !empty($d['tgl_akhir_promo'])
            && $d['tgl_akhir_promo'] <= $d['tgl_awal_promo']) {
            $g[] = 'Tanggal akhir promo harus lebih besar daripada tanggal awal promo.';
        }
        return $g;
    },

    'sesudah_simpan' => function (PDO $pdo, array $d, string $aksi, array $kunci) {
        $id = $kunci['id_menu'] ?? $d['id_menu'] ?? null;
        if (!$id) { return; }
        /* Sama seperti PEGAWAI, baris subclass diperbarui dengan ON CONFLICT dan
           bukan dihapus lalu disisipkan ulang. Menghapus baris PAKET akan ikut
           menghapus seluruh isinya di PAKET_ITEM melalui ON DELETE CASCADE. */
        switch ($d['kategori']) {
            case 'Pizza':
                $pdo->prepare("INSERT INTO PIZZA (id_menu, jenis_crust, is_vegetarian)
                               VALUES (:id, :cr, :vg)
                               ON CONFLICT (id_menu) DO UPDATE
                               SET jenis_crust   = EXCLUDED.jenis_crust,
                                   is_vegetarian = EXCLUDED.is_vegetarian")
                    ->execute([':id'=>$id, ':cr'=>$d['jenis_crust'] ?: 'Thin',
                               ':vg'=>!empty($d['is_vegetarian'])]); break;
            case 'Minuman':
                $pdo->prepare("INSERT INTO MINUMAN (id_menu, volume_ml, penyajian)
                               VALUES (:id, :vl, :py)
                               ON CONFLICT (id_menu) DO UPDATE
                               SET volume_ml = EXCLUDED.volume_ml,
                                   penyajian = EXCLUDED.penyajian")
                    ->execute([':id'=>$id, ':vl'=>(int)($d['volume_ml'] ?: 350),
                               ':py'=>$d['penyajian'] ?: 'Dingin']); break;
            case 'Paket':
                $pdo->prepare("INSERT INTO PAKET (id_menu, tgl_awal_promo, tgl_akhir_promo)
                               VALUES (:id, :a, :b)
                               ON CONFLICT (id_menu) DO UPDATE
                               SET tgl_awal_promo  = EXCLUDED.tgl_awal_promo,
                                   tgl_akhir_promo = EXCLUDED.tgl_akhir_promo")
                    ->execute([':id'=>$id, ':a'=>$d['tgl_awal_promo'] ?: date('Y-m-d'),
                               ':b'=>$d['tgl_akhir_promo'] ?: date('Y-m-d', strtotime('+90 days'))]);
                break;
        }

        foreach (['Pizza'=>'PIZZA', 'Minuman'=>'MINUMAN', 'Paket'=>'PAKET'] as $katLain => $tabLain) {
            if ($katLain === $d['kategori']) { continue; }
            $pdo->prepare("DELETE FROM {$tabLain} WHERE id_menu = :id")->execute([':id'=>$id]);
        }
    },
]);
