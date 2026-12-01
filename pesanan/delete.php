<?php
/**
 * DELETE — Proses hapus pesanan.
 *
 * Konfirmasi dilakukan di halaman daftar melalui popup confirm() pada JavaScript.
 * Detail pesanan ikut terhapus otomatis karena foreign key DETAIL_PESANAN
 * dideklarasikan dengan ON DELETE CASCADE pada Fase 3.
 */
require_once __DIR__ . '/../config/db.php';

$idPesanan = trim($_GET['id'] ?? '');

if ($idPesanan === '') {
    set_pesan('gagal', 'Nomor pesanan tidak diberikan.');
    header('Location: index.php');
    exit;
}

try {
    // Dipastikan dulu pesanannya memang ada, supaya pesan yang tampil tepat.
    $cek = $pdo->prepare("SELECT id_pesanan FROM PESANAN WHERE id_pesanan = :id");
    $cek->execute([':id' => $idPesanan]);

    if (!$cek->fetch()) {
        set_pesan('gagal', "Pesanan {$idPesanan} tidak ditemukan.");
        header('Location: index.php');
        exit;
    }

    // Jumlah item dihitung dulu untuk ditampilkan pada pesan hasil.
    $hitung = $pdo->prepare("SELECT COUNT(*) FROM DETAIL_PESANAN WHERE id_pesanan = :id");
    $hitung->execute([':id' => $idPesanan]);
    $jumlahItem = (int) $hitung->fetchColumn();

    $pdo->prepare("DELETE FROM PESANAN WHERE id_pesanan = :id")
        ->execute([':id' => $idPesanan]);

    set_pesan(
        'sukses',
        "Pesanan {$idPesanan} dihapus beserta {$jumlahItem} item detailnya melalui ON DELETE CASCADE."
    );

} catch (PDOException $e) {
    set_pesan('gagal', 'Pesanan tidak dapat dihapus: ' . $e->getMessage());
}

header('Location: index.php');
exit;
