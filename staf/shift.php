<?php
/** Jadwal shift pegawai (entitas lemah milik PEGAWAI). */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'JADWAL_SHIFT',
    'modul' => 'shift',
    'judul' => 'Jadwal Shift',
    'pk'    => ['id_pegawai', 'tanggal', 'jam_mulai'],
    'list_sql' => "SELECT js.id_pegawai, js.tanggal, js.jam_mulai, js.jam_selesai,
                          js.status_hadir, p.nama, p.jabatan, c.nama_cabang
                   FROM JADWAL_SHIFT js
                   JOIN PEGAWAI p ON p.id_pegawai = js.id_pegawai
                   JOIN CABANG  c ON c.id_cabang  = p.id_cabang",
    'cari' => ['p.nama', 'js.status_hadir', 'c.nama_cabang'],
    'urut' => 'js.tanggal DESC, js.jam_mulai',
    'list_kolom' => [
        ['label'=>'Pegawai','field'=>'nama'],
        ['label'=>'Jabatan','field'=>'jabatan'],
        ['label'=>'Cabang','field'=>'nama_cabang'],
        ['label'=>'Tanggal','field'=>'tanggal','format'=>fn($v)=>e(waktu($v,'d/m/Y'))],
        ['label'=>'Mulai','field'=>'jam_mulai','format'=>fn($v)=>e(substr($v,0,5))],
        ['label'=>'Selesai','field'=>'jam_selesai','format'=>fn($v)=>e(substr($v,0,5))],
        ['label'=>'Kehadiran','field'=>'status_hadir',
         'format'=>fn($v)=>'<span class="lencana">'.e($v).'</span>'],
    ],
    'field' => [
        ['nama'=>'id_pegawai','label'=>'Pegawai','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'PEGAWAI','nilai'=>'id_pegawai',
                 'tampil'=>"nama || ' (' || jabatan || ')'",'urut'=>'nama']],
        ['nama'=>'tanggal','label'=>'Tanggal','tipe'=>'tanggal','wajib'=>true,'bawaan'=>date('Y-m-d')],
        ['nama'=>'jam_mulai','label'=>'Jam mulai','tipe'=>'waktu','wajib'=>true,'bawaan'=>'09:00'],
        ['nama'=>'jam_selesai','label'=>'Jam selesai','tipe'=>'waktu','wajib'=>true,'bawaan'=>'17:00'],
        ['nama'=>'status_hadir','label'=>'Kehadiran','tipe'=>'pilihan','wajib'=>true,
         'opsi'=>STATUS_HADIR,'bawaan'=>'Terjadwal'],
    ],
]);
