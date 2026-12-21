<?php
/** Alamat pengantaran milik pelanggan (entitas lemah). */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'ALAMAT',
    'modul' => 'pelanggan',
    'judul' => 'Alamat Antar',
    'pk'    => ['id_pelanggan', 'label'],
    'penjelasan' => 'Menghapus pelanggan akan ikut menghapus alamatnya.',
    'list_sql' => "SELECT a.id_pelanggan, a.label, a.alamat_lengkap, a.kota, a.catatan,
                          pl.nama AS nama_pelanggan
                   FROM ALAMAT a JOIN PELANGGAN pl ON pl.id_pelanggan = a.id_pelanggan",
    'cari' => ['pl.nama', 'a.alamat_lengkap', 'a.kota', 'a.label'],
    'urut' => 'pl.nama, a.label',
    'list_kolom' => [
        ['label'=>'Pelanggan','field'=>'nama_pelanggan'],
        ['label'=>'Label','field'=>'label'],
        ['label'=>'Alamat lengkap','field'=>'alamat_lengkap'],
        ['label'=>'Kota','field'=>'kota'],
        ['label'=>'Catatan','field'=>'catatan'],
    ],
    'field' => [
        ['nama'=>'id_pelanggan','label'=>'Pelanggan','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'PELANGGAN','nilai'=>'id_pelanggan',
                 'tampil'=>"nama || ' — ' || no_hp",'urut'=>'nama']],
        ['nama'=>'label','label'=>'Label alamat','tipe'=>'teks','wajib'=>true,'maks'=>30,
         'petunjuk'=>'Contoh: Rumah, Kantor, Kos'],
        ['nama'=>'alamat_lengkap','label'=>'Alamat lengkap','tipe'=>'teks_panjang','wajib'=>true,'maks'=>255],
        ['nama'=>'kota','label'=>'Kota','tipe'=>'teks','wajib'=>true,'maks'=>50],
        ['nama'=>'catatan','label'=>'Catatan','tipe'=>'teks','maks'=>255,
         'petunjuk'=>'Patokan atau keterangan tambahan'],
    ],
]);
