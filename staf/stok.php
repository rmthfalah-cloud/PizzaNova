<?php
/** Stok bahan per cabang (tabel penghubung relasi M:N MENYIMPAN). */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'STOK',
    'modul' => 'stok',
    'judul' => 'Stok Bahan',
    'pk'    => ['id_cabang', 'id_bahan'],
    'list_sql' => "SELECT s.id_cabang, s.id_bahan, s.jumlah_stok, s.stok_minimum,
                          c.nama_cabang, b.nama_bahan, b.satuan,
                          CASE WHEN s.jumlah_stok <= s.stok_minimum THEN 'Menipis' ELSE 'Aman' END AS kondisi
                   FROM STOK s
                   JOIN CABANG c ON c.id_cabang = s.id_cabang
                   JOIN BAHAN  b ON b.id_bahan  = s.id_bahan",
    'cari' => ['c.nama_cabang', 'b.nama_bahan'],
    'urut' => 's.id_cabang, b.nama_bahan',
    'list_kolom' => [
        ['label'=>'Cabang','field'=>'nama_cabang'],
        ['label'=>'Bahan','field'=>'nama_bahan'],
        ['label'=>'Jumlah','field'=>'jumlah_stok','kanan'=>true,
         'format'=>fn($v,$b)=>e(rtrim(rtrim((string)$v,'0'),'.')).' '.e($b['satuan'])],
        ['label'=>'Minimum','field'=>'stok_minimum','kanan'=>true,
         'format'=>fn($v,$b)=>e(rtrim(rtrim((string)$v,'0'),'.')).' '.e($b['satuan'])],
        ['label'=>'Kondisi','field'=>'kondisi',
         'format'=>fn($v)=>'<span class="lencana '.($v==='Menipis'?'l-gagal':'l-selesai').'">'.e($v).'</span>'],
    ],
    'field' => [
        ['nama'=>'id_cabang','label'=>'Cabang','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'CABANG','nilai'=>'id_cabang','tampil'=>'nama_cabang','urut'=>'id_cabang']],
        ['nama'=>'id_bahan','label'=>'Bahan','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'BAHAN','nilai'=>'id_bahan',
                 'tampil'=>"nama_bahan || ' (' || satuan || ')'",'urut'=>'nama_bahan']],
        ['nama'=>'jumlah_stok','label'=>'Jumlah stok','tipe'=>'angka','step'=>'0.01','min'=>0,'wajib'=>true],
        ['nama'=>'stok_minimum','label'=>'Stok minimum','tipe'=>'angka','step'=>'0.01','min'=>0,'wajib'=>true,
         'petunjuk'=>'Batas untuk peringatan di dasbor'],
    ],
]);
