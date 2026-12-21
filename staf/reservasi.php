<?php
/** Reservasi meja oleh pelanggan. */
require_once __DIR__ . '/../lib/crud.php';

jalankan_crud($pdo, [
    'tabel' => 'RESERVASI',
    'modul' => 'reservasi',
    'judul' => 'Reservasi',
    'pk'    => ['id_reservasi'],
    'id_auto' => ['id_reservasi', 'RS', 4],
    'penjelasan' => 'Basis data menolak reservasi yang waktu selesainya tidak lebih besar '
                  . 'daripada waktu mulai.',
    'list_sql' => "SELECT r.id_reservasi, r.waktu_mulai, r.waktu_selesai, r.jumlah_tamu,
                          r.status, pl.nama AS nama_pelanggan, pl.no_hp,
                          (SELECT COUNT(*) FROM RESERVASI_MEJA rm
                            WHERE rm.id_reservasi = r.id_reservasi) AS meja
                   FROM RESERVASI r JOIN PELANGGAN pl ON pl.id_pelanggan = r.id_pelanggan",
    'cari' => ['pl.nama', 'r.status'],
    'urut' => 'r.waktu_mulai DESC',
    'list_kolom' => [
        ['label'=>'Kode','field'=>'id_reservasi'],
        ['label'=>'Pelanggan','field'=>'nama_pelanggan'],
        ['label'=>'Nomor HP','field'=>'no_hp'],
        ['label'=>'Mulai','field'=>'waktu_mulai','format'=>fn($v)=>e(waktu($v))],
        ['label'=>'Selesai','field'=>'waktu_selesai','format'=>fn($v)=>e(waktu($v))],
        ['label'=>'Tamu','field'=>'jumlah_tamu','kanan'=>true],
        ['label'=>'Meja','field'=>'meja','kanan'=>true],
        ['label'=>'Status','field'=>'status',
         'format'=>fn($v)=>'<span class="lencana">'.e($v).'</span>'],
    ],
    'field' => [
        ['nama'=>'id_pelanggan','label'=>'Pelanggan','tipe'=>'ref','wajib'=>true,
         'ref'=>['tabel'=>'PELANGGAN','nilai'=>'id_pelanggan',
                 'tampil'=>"nama || ' — ' || no_hp",'urut'=>'nama']],
        ['nama'=>'waktu_mulai','label'=>'Waktu mulai','tipe'=>'waktu_penuh','wajib'=>true],
        ['nama'=>'waktu_selesai','label'=>'Waktu selesai','tipe'=>'waktu_penuh','wajib'=>true],
        ['nama'=>'jumlah_tamu','label'=>'Jumlah tamu','tipe'=>'angka','min'=>1,'wajib'=>true],
        ['nama'=>'status','label'=>'Status','tipe'=>'pilihan','wajib'=>true,
         'opsi'=>STATUS_RESERVASI,'bawaan'=>'Terjadwal'],
    ],
    'validasi' => function (PDO $pdo, array $d, string $aksi, array $kunci) {
        $g = [];
        if (!empty($d['waktu_mulai']) && !empty($d['waktu_selesai'])
            && $d['waktu_selesai'] <= $d['waktu_mulai']) {
            $g[] = 'Waktu selesai harus lebih besar daripada waktu mulai.';
        }
        return $g;
    },
]);
