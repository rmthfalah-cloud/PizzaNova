<?php
/** Penawaran harga bahan dari supplier (relasi M:N MENAWARKAN). */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'PENAWARAN',
    'modul' => 'penawaran',
    'judul' => 'Penawaran Supplier',
    'pk'    => ['id_supplier', 'id_bahan'],
    'penjelasan' => 'Satu supplier menawarkan banyak bahan, dan satu bahan ditawarkan banyak '
                  . 'supplier. Karena keduanya banyak, hubungannya memerlukan tabel tersendiri, '
                  . 'yang sekaligus menjadi tempat menyimpan harga penawarannya.',
    'list_sql' => "SELECT pn.id_supplier, pn.id_bahan, pn.harga_penawaran,
                          s.nama_supplier, b.nama_bahan, b.satuan
                   FROM PENAWARAN pn
                   JOIN SUPPLIER s ON s.id_supplier = pn.id_supplier
                   JOIN BAHAN    b ON b.id_bahan    = pn.id_bahan",
    'cari' => ['s.nama_supplier', 'b.nama_bahan'],
    'urut' => 'b.nama_bahan, pn.harga_penawaran',
    'list_kolom' => [
        ['label'=>'Bahan','field'=>'nama_bahan'],
        ['label'=>'Supplier','field'=>'nama_supplier'],
        ['label'=>'Harga penawaran','field'=>'harga_penawaran','kanan'=>true,
         'format'=>fn($v,$b)=>e(rupiah($v)).' / '.e($b['satuan'])],
    ],
    'field' => [
        ['nama'=>'id_supplier','label'=>'Supplier','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'SUPPLIER','nilai'=>'id_supplier','tampil'=>'nama_supplier','urut'=>'nama_supplier']],
        ['nama'=>'id_bahan','label'=>'Bahan','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'BAHAN','nilai'=>'id_bahan',
                 'tampil'=>"nama_bahan || ' (' || satuan || ')'",'urut'=>'nama_bahan']],
        ['nama'=>'harga_penawaran','label'=>'Harga per satuan','tipe'=>'uang','wajib'=>true],
    ],
]);
