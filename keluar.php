<?php
/** Mengakhiri sesi staf, lalu kembali ke beranda publik. */
require_once __DIR__ . '/lib/auth.php';
keluar();
session_start();
set_pesan('info', 'Anda sudah keluar. Area publik tetap dapat diakses tanpa masuk.');
header('Location: index.php');
exit;
