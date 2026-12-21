<?php
/** Pengelolaan pemasok bahan baku. */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'SUPPLIER',
    'modul' => 'supplier',
    'judul' => 'Supplier',
    'pk'    => ['id_supplier'],
    'id_auto' => ['id_supplier', 'SP', 3],
    'list_sql' => "SELECT s.id_supplier, s.nama_supplier, s.no_telp, s.alamat,
                          (SELECT COUNT(*) FROM PENAWARAN pn WHERE pn.id_supplier = s.id_supplier) AS tawaran,
                          (SELECT COUNT(*) FROM PEMBELIAN pb WHERE pb.id_supplier = s.id_supplier) AS beli
                   FROM SUPPLIER s",
    'cari' => ['s.nama_supplier', 's.alamat'],
    'urut' => 's.nama_supplier',
    'list_kolom' => [
        ['label'=>'Kode','field'=>'id_supplier'],
        ['label'=>'Nama','field'=>'nama_supplier'],
        ['label'=>'Telepon','field'=>'no_telp'],
        ['label'=>'Alamat','field'=>'alamat'],
        ['label'=>'Penawaran','field'=>'tawaran','kanan'=>true],
        ['label'=>'Pembelian','field'=>'beli','kanan'=>true],
    ],
    'field' => [
        ['nama'=>'nama_supplier','label'=>'Nama supplier','tipe'=>'teks','wajib'=>true,'maks'=>100],
        ['nama'=>'no_telp','label'=>'Nomor telepon','tipe'=>'teks','wajib'=>true,'maks'=>15],
        ['nama'=>'alamat','label'=>'Alamat','tipe'=>'teks_panjang','wajib'=>true,'maks'=>255],
    ],
]);
