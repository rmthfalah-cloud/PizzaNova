<?php
/**
 * Pembelian bahan dari supplier.
 *
 * Ini relasi terner: melibatkan CABANG, SUPPLIER, dan BAHAN sekaligus, plus
 * tanggal sebagai bagian kunci. Relasi terner tidak bisa diwakili foreign key
 * biasa, jadi harus menjadi tabel tersendiri.
 */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'PEMBELIAN',
    'modul' => 'pembelian',
    'judul' => 'Pembelian Bahan',
    'pk'    => ['id_cabang', 'id_supplier', 'id_bahan', 'tgl_beli'],
    'penjelasan' => 'Kunci primernya gabungan empat kolom, karena satu catatan pembelian '
                  . 'baru bermakna bila disebut cabangnya, suppliernya, bahannya, dan tanggalnya.',
    'list_sql' => "SELECT pb.id_cabang, pb.id_supplier, pb.id_bahan, pb.tgl_beli,
                          pb.jumlah, pb.total_biaya,
                          c.nama_cabang, s.nama_supplier, b.nama_bahan, b.satuan
                   FROM PEMBELIAN pb
                   JOIN CABANG   c ON c.id_cabang   = pb.id_cabang
                   JOIN SUPPLIER s ON s.id_supplier = pb.id_supplier
                   JOIN BAHAN    b ON b.id_bahan    = pb.id_bahan",
    'cari' => ['c.nama_cabang', 's.nama_supplier', 'b.nama_bahan'],
    'urut' => 'pb.tgl_beli DESC',
    'list_kolom' => [
        ['label'=>'Tanggal','field'=>'tgl_beli','format'=>fn($v)=>e(waktu($v,'d/m/Y'))],
        ['label'=>'Cabang','field'=>'nama_cabang'],
        ['label'=>'Supplier','field'=>'nama_supplier'],
        ['label'=>'Bahan','field'=>'nama_bahan'],
        ['label'=>'Jumlah','field'=>'jumlah','kanan'=>true,
         'format'=>fn($v,$b)=>e(rtrim(rtrim((string)$v,'0'),'.')).' '.e($b['satuan'])],
        ['label'=>'Total biaya','field'=>'total_biaya','kanan'=>true,'format'=>fn($v)=>e(rupiah($v))],
    ],
    'field' => [
        ['nama'=>'id_cabang','label'=>'Cabang penerima','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'CABANG','nilai'=>'id_cabang','tampil'=>'nama_cabang','urut'=>'id_cabang']],
        ['nama'=>'id_supplier','label'=>'Supplier','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'SUPPLIER','nilai'=>'id_supplier','tampil'=>'nama_supplier','urut'=>'nama_supplier']],
        ['nama'=>'id_bahan','label'=>'Bahan','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'BAHAN','nilai'=>'id_bahan',
                 'tampil'=>"nama_bahan || ' (' || satuan || ')'",'urut'=>'nama_bahan']],
        ['nama'=>'tgl_beli','label'=>'Tanggal beli','tipe'=>'tanggal','wajib'=>true,'bawaan'=>date('Y-m-d')],
        ['nama'=>'jumlah','label'=>'Jumlah','tipe'=>'angka','step'=>'0.01','min'=>0,'wajib'=>true],
        ['nama'=>'total_biaya','label'=>'Total biaya','tipe'=>'uang','wajib'=>true],
    ],
]);
