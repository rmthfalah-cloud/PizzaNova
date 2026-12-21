<?php
/**
 * DELETE — menghapus pesanan.
 *
 * Detail pesanan, pembayaran, penyiapan, dan baris subclass ikut terhapus
 * sendiri karena seluruh foreign key-nya dideklarasikan ON DELETE CASCADE
 * pada Fase 3. Aplikasi tidak perlu menghapusnya satu per satu.
 */
require_once __DIR__ . '/../../lib/auth.php';
wajib_akses('pesanan', '../..');

$id = trim((string) ($_GET['id'] ?? ''));
if ($id === '') {
    set_pesan('gagal', 'Nomor pesanan tidak diberikan.');
    header('Location: index.php'); exit;
}

try {
    $cek = $pdo->prepare("SELECT tipe_pesanan FROM PESANAN WHERE id_pesanan = :id");
    $cek->execute([':id' => $id]);
    $pes = $cek->fetch();
    if (!$pes) {
        set_pesan('gagal', "Pesanan {$id} tidak ditemukan.");
        header('Location: index.php'); exit;
    }

    $n = $pdo->prepare("SELECT COUNT(*) FROM DETAIL_PESANAN WHERE id_pesanan = :id");
    $n->execute([':id' => $id]);
    $jumlahItem = (int) $n->fetchColumn();

    $pdo->beginTransaction();

    // Meja yang dipakai dilepas kembali sebelum barisnya hilang.
    if ($pes['tipe_pesanan'] === 'Dine-in') {
        $pdo->prepare("UPDATE MEJA SET status = 'Kosong'
                       WHERE (id_cabang, no_meja) IN
                             (SELECT id_cabang, no_meja FROM DINE_IN WHERE id_pesanan = :id)")
            ->execute([':id' => $id]);
    }

    $pdo->prepare("DELETE FROM PESANAN WHERE id_pesanan = :id")->execute([':id' => $id]);
    $pdo->commit();

    set_pesan('sukses', "Pesanan {$id} dihapus beserta {$jumlahItem} item detailnya "
                      . "melalui ON DELETE CASCADE.");
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    set_pesan('gagal', 'Pesanan tidak dapat dihapus: ' . $ex->getMessage());
}
header('Location: index.php');
exit;
