<?php
/** Resep: bahan apa saja dan berapa takarannya untuk tiap menu. */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'RESEP',
    'modul' => 'resep',
    'judul' => 'Resep',
    'pk'    => ['id_menu', 'id_bahan'],
    'list_sql' => "SELECT r.id_menu, r.id_bahan, r.takaran,
                          m.nama_menu, m.kategori, b.nama_bahan, b.satuan
                   FROM RESEP r
                   JOIN MENU  m ON m.id_menu  = r.id_menu
                   JOIN BAHAN b ON b.id_bahan = r.id_bahan",
    'cari' => ['m.nama_menu', 'b.nama_bahan'],
    'urut' => 'm.nama_menu, b.nama_bahan',
    'list_kolom' => [
        ['label'=>'Menu','field'=>'nama_menu'],
        ['label'=>'Kategori','field'=>'kategori'],
        ['label'=>'Bahan','field'=>'nama_bahan'],
        ['label'=>'Takaran','field'=>'takaran','kanan'=>true,
         'format'=>fn($v,$b)=>e(rtrim(rtrim((string)$v,'0'),'.')).' '.e($b['satuan'])],
    ],
    'field' => [
        ['nama'=>'id_menu','label'=>'Menu','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'MENU','nilai'=>'id_menu',
                 'tampil'=>"nama_menu || ' (' || kategori || ')'",'urut'=>'nama_menu']],
        ['nama'=>'id_bahan','label'=>'Bahan','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'BAHAN','nilai'=>'id_bahan',
                 'tampil'=>"nama_bahan || ' (' || satuan || ')'",'urut'=>'nama_bahan']],
        ['nama'=>'takaran','label'=>'Takaran','tipe'=>'angka','step'=>'0.01','min'=>0,'wajib'=>true,
         'petunjuk'=>'Dalam satuan bahan yang dipilih'],
    ],
]);
