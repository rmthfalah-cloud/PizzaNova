<?php
/**
 * Riwayat harga menu.
 *
 * Inilah tabel yang membuat BR-09 mungkin: harga lama tidak ditimpa, melainkan
 * ditutup periodenya, lalu baris baru dibuat. Dengan begitu nilai pesanan lama
 * tetap dapat ditelusuri dan laporan historis tetap akurat.
 */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'RIWAYAT_HARGA',
    'modul' => 'harga',
    'judul' => 'Riwayat Harga',
    'pk'    => ['id_menu', 'tgl_mulai', 'ukuran'],
    'penjelasan' => 'Harga yang sedang berlaku adalah baris yang tanggal selesainya kosong '
                  . 'atau belum lewat. Untuk menaikkan harga, isi tanggal selesai pada baris '
                  . 'lama lalu tambahkan baris baru, jangan mengubah angkanya.',
    'list_sql' => "SELECT rh.id_menu, rh.tgl_mulai, rh.ukuran, rh.tgl_selesai, rh.harga,
                          m.nama_menu, m.kategori,
                          CASE WHEN CURRENT_DATE >= rh.tgl_mulai
                                AND (rh.tgl_selesai IS NULL OR CURRENT_DATE <= rh.tgl_selesai)
                               THEN 'Berlaku' ELSE 'Arsip' END AS kondisi
                   FROM RIWAYAT_HARGA rh JOIN MENU m ON m.id_menu = rh.id_menu",
    'cari' => ['m.nama_menu', 'rh.ukuran'],
    'urut' => 'm.nama_menu, rh.ukuran, rh.tgl_mulai DESC',
    'list_kolom' => [
        ['label'=>'Menu','field'=>'nama_menu'],
        ['label'=>'Ukuran','field'=>'ukuran'],
        ['label'=>'Mulai','field'=>'tgl_mulai','format'=>fn($v)=>e(waktu($v,'d/m/Y'))],
        ['label'=>'Selesai','field'=>'tgl_selesai',
         'format'=>fn($v)=>$v?e(waktu($v,'d/m/Y')):'masih berlaku'],
        ['label'=>'Harga','field'=>'harga','kanan'=>true,'format'=>fn($v)=>e(rupiah($v))],
        ['label'=>'Kondisi','field'=>'kondisi',
         'format'=>fn($v)=>'<span class="lencana '.($v==='Berlaku'?'l-selesai':'').'">'.e($v).'</span>'],
    ],
    'field' => [
        ['nama'=>'id_menu','label'=>'Menu','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'MENU','nilai'=>'id_menu',
                 'tampil'=>"nama_menu || ' (' || kategori || ')'",'urut'=>'nama_menu']],
        ['nama'=>'ukuran','label'=>'Ukuran','tipe'=>'pilihan','wajib'=>true,'opsi'=>UKURAN_MENU,
         'petunjuk'=>'STD untuk menu yang tidak punya pilihan ukuran'],
        ['nama'=>'tgl_mulai','label'=>'Berlaku mulai','tipe'=>'tanggal','wajib'=>true,
         'bawaan'=>date('Y-m-d')],
        ['nama'=>'tgl_selesai','label'=>'Berlaku sampai','tipe'=>'tanggal',
         'petunjuk'=>'Dikosongkan berarti masih berlaku'],
        ['nama'=>'harga','label'=>'Harga','tipe'=>'uang','wajib'=>true],
    ],
    'validasi' => function (PDO $pdo, array $d, string $aksi, array $kunci) {
        $g = [];
        if (!empty($d['tgl_selesai']) && $d['tgl_selesai'] < $d['tgl_mulai']) {
            $g[] = 'Tanggal selesai tidak boleh mendahului tanggal mulai.';
        }
        if ((float) ($d['harga'] ?? 0) <= 0) {
            $g[] = 'Harga harus lebih dari nol.';
        }
        return $g;
    },
]);
