<?php
/** Pengelolaan bahan baku. */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'BAHAN',
    'modul' => 'bahan',
    'judul' => 'Bahan Baku',
    'pk'    => ['id_bahan'],
    'id_auto' => ['id_bahan', 'BH', 3],
    'penjelasan' => 'Bahan tidak dapat dihapus selama masih dipakai pada resep, stok, '
                  . 'penawaran, atau pembelian.',
    'list_sql' => "SELECT b.id_bahan, b.nama_bahan, b.satuan, b.kategori,
                          (SELECT COUNT(*) FROM RESEP r WHERE r.id_bahan = b.id_bahan) AS dipakai,
                          (SELECT COALESCE(SUM(s.jumlah_stok),0) FROM STOK s
                            WHERE s.id_bahan = b.id_bahan) AS total_stok
                   FROM BAHAN b",
    'cari' => ['b.nama_bahan', 'b.kategori'],
    'urut' => 'b.nama_bahan',
    'list_kolom' => [
        ['label'=>'Kode','field'=>'id_bahan'],
        ['label'=>'Nama bahan','field'=>'nama_bahan'],
        ['label'=>'Satuan','field'=>'satuan'],
        ['label'=>'Kategori','field'=>'kategori'],
        ['label'=>'Dipakai di resep','field'=>'dipakai','kanan'=>true],
        ['label'=>'Total stok','field'=>'total_stok','kanan'=>true,
         'format'=>fn($v,$b)=>e(rtrim(rtrim((string)$v,'0'),'.')).' '.e($b['satuan'])],
    ],
    'field' => [
        ['nama'=>'nama_bahan','label'=>'Nama bahan','tipe'=>'teks','wajib'=>true,'maks'=>100],
        ['nama'=>'satuan','label'=>'Satuan','tipe'=>'teks','wajib'=>true,'maks'=>20,
         'petunjuk'=>'Contoh: gram, ml, buah'],
        ['nama'=>'kategori','label'=>'Kategori','tipe'=>'teks','wajib'=>true,'maks'=>50],
    ],
]);
