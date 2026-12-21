<?php
/** Pengelolaan meja tiap cabang (entitas lemah milik CABANG). */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'MEJA',
    'modul' => 'meja',
    'judul' => 'Meja',
    'pk'    => ['id_cabang', 'no_meja'],
    'penjelasan' => ' Status meja berubah menjadi Terisi saat dipakai pesanan dine-in.',
    'list_sql' => "SELECT m.id_cabang, m.no_meja, m.kapasitas, m.area, m.status,
                          c.nama_cabang,
                          (SELECT COUNT(*) FROM DINE_IN d
                            WHERE d.id_cabang = m.id_cabang AND d.no_meja = m.no_meja) AS dipakai
                   FROM MEJA m JOIN CABANG c ON c.id_cabang = m.id_cabang",
    'cari' => ['c.nama_cabang', 'm.area', 'm.status'],
    'urut' => 'm.id_cabang, m.no_meja',
    'list_kolom' => [
        ['label'=>'Cabang','field'=>'nama_cabang'],
        ['label'=>'Nomor','field'=>'no_meja','kanan'=>true],
        ['label'=>'Kapasitas','field'=>'kapasitas','kanan'=>true],
        ['label'=>'Area','field'=>'area'],
        ['label'=>'Status','field'=>'status',
         'format'=>fn($v)=>'<span class="lencana l-'.strtolower($v).'">'.e($v).'</span>'],
        ['label'=>'Riwayat dine-in','field'=>'dipakai','kanan'=>true],
    ],
    'field' => [
        ['nama'=>'id_cabang','label'=>'Cabang','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'CABANG','nilai'=>'id_cabang','tampil'=>'nama_cabang','urut'=>'id_cabang']],
        ['nama'=>'no_meja','label'=>'Nomor meja','tipe'=>'angka','wajib'=>true,'min'=>1],
        ['nama'=>'kapasitas','label'=>'Kapasitas kursi','tipe'=>'angka','wajib'=>true,'min'=>1],
        ['nama'=>'area','label'=>'Area','tipe'=>'pilihan','wajib'=>true,'opsi'=>AREA_MEJA],
        ['nama'=>'status','label'=>'Status','tipe'=>'pilihan','wajib'=>true,
         'opsi'=>STATUS_MEJA,'bawaan'=>'Kosong'],
    ],
]);
