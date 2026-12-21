<?php
/** Pengelolaan data cabang. Hanya manajer. */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'CABANG',
    'modul' => 'cabang',
    'judul' => 'Cabang',
    'pk'    => ['id_cabang'],
    'list_sql' => "SELECT c.id_cabang, c.nama_cabang, c.jalan, c.kota, c.no_telp,
                          c.jam_buka, c.jam_tutup, p.nama AS manajer,
                          (SELECT COUNT(*) FROM MEJA m WHERE m.id_cabang = c.id_cabang) AS meja
                   FROM CABANG c LEFT JOIN PEGAWAI p ON p.id_pegawai = c.id_manajer",
    'cari' => ['c.nama_cabang', 'c.kota', 'c.id_cabang'],
    'urut' => 'c.id_cabang',
    'list_kolom' => [
        ['label'=>'Kode','field'=>'id_cabang'],
        ['label'=>'Nama','field'=>'nama_cabang'],
        ['label'=>'Alamat','field'=>'jalan'],
        ['label'=>'Kota','field'=>'kota'],
        ['label'=>'Telepon','field'=>'no_telp'],
        ['label'=>'Jam','field'=>'jam_buka',
         'format'=>fn($v,$b)=>e(substr($v,0,5)).'–'.e(substr($b['jam_tutup'],0,5))],
        ['label'=>'Manajer','field'=>'manajer'],
        ['label'=>'Meja','field'=>'meja','kanan'=>true],
    ],
    'field' => [
        ['nama'=>'id_cabang','label'=>'Kode cabang','tipe'=>'teks','wajib'=>true,'maks'=>4,
         'petunjuk'=>'Empat karakter, contoh CB06'],
        ['nama'=>'nama_cabang','label'=>'Nama cabang','tipe'=>'teks','wajib'=>true,'maks'=>50],
        ['nama'=>'jalan','label'=>'Jalan','tipe'=>'teks','wajib'=>true,'maks'=>100],
        ['nama'=>'kota','label'=>'Kota','tipe'=>'teks','wajib'=>true,'maks'=>50],
        ['nama'=>'kode_pos','label'=>'Kode pos','tipe'=>'teks','maks'=>5],
        ['nama'=>'no_telp','label'=>'Nomor telepon','tipe'=>'teks','wajib'=>true,'maks'=>15,
         'petunjuk'=>'Disimpan sebagai teks agar angka nol di depan tidak hilang'],
        ['nama'=>'jam_buka','label'=>'Jam buka','tipe'=>'waktu','wajib'=>true,'bawaan'=>'10:00'],
        ['nama'=>'jam_tutup','label'=>'Jam tutup','tipe'=>'waktu','wajib'=>true,'bawaan'=>'22:00'],
        ['nama'=>'id_manajer','label'=>'Manajer','tipe'=>'ref',
         'ref'=>['tabel'=>'MANAJER m JOIN PEGAWAI p ON p.id_pegawai = m.id_pegawai',
                 'nilai'=>'m.id_pegawai','tampil'=>"p.nama || ' (' || m.id_pegawai || ')'",
                 'urut'=>'p.nama'],
         'petunjuk'=>'Satu manajer hanya boleh memimpin satu cabang'],
    ],
]);
