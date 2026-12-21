<?php
/** Pengelolaan data pelanggan. */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'PELANGGAN',
    'modul' => 'pelanggan',
    'judul' => 'Pelanggan',
    'pk'    => ['id_pelanggan'],
    'id_auto' => ['id_pelanggan', 'PL', 3],
    'list_sql' => "SELECT pl.id_pelanggan, pl.nama, pl.no_hp, pl.email,
                          pl.poin_loyalti, pl.tgl_daftar,
                          (SELECT COUNT(*) FROM PESANAN p WHERE p.id_pelanggan = pl.id_pelanggan) AS pesanan,
                          (SELECT COUNT(*) FROM ALAMAT a WHERE a.id_pelanggan = pl.id_pelanggan) AS alamat
                   FROM PELANGGAN pl",
    'cari' => ['pl.nama', 'pl.no_hp', 'pl.email'],
    'urut' => 'pl.nama',
    'list_kolom' => [
        ['label'=>'Kode','field'=>'id_pelanggan'],
        ['label'=>'Nama','field'=>'nama'],
        ['label'=>'Nomor HP','field'=>'no_hp'],
        ['label'=>'Surel','field'=>'email'],
        ['label'=>'Poin','field'=>'poin_loyalti','kanan'=>true],
        ['label'=>'Alamat','field'=>'alamat','kanan'=>true],
        ['label'=>'Pesanan','field'=>'pesanan','kanan'=>true],
        ['label'=>'Terdaftar','field'=>'tgl_daftar','format'=>fn($v)=>e(waktu($v,'d/m/Y'))],
    ],
    'field' => [
        ['nama'=>'nama','label'=>'Nama pelanggan','tipe'=>'teks','wajib'=>true,'maks'=>100],
        ['nama'=>'no_hp','label'=>'Nomor HP','tipe'=>'teks','wajib'=>true,'maks'=>15,
         'petunjuk'=>'Harus unik di seluruh tabel'],
        ['nama'=>'email','label'=>'Surel','tipe'=>'teks','maks'=>100],
        ['nama'=>'poin_loyalti','label'=>'Poin loyalti','tipe'=>'angka','min'=>0,'bawaan'=>'0'],
    ],
]);
