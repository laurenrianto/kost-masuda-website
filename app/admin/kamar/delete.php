<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/kamar/index.php');
}
csrf_check();

$id = post('id');
if ($id === '') {
    flash('err', 'ID kamar tidak disebutkan.');
    redirect('/admin/kamar/index.php');
}

try {
    $stmt = db()->prepare('DELETE FROM KAMAR WHERE ID_Kamar = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() === 0) {
        flash('err', 'Kamar ' . $id . ' tidak ditemukan.');
    } else {
        flash('ok', 'Kamar ' . $id . ' dihapus.');
    }
} catch (PDOException $e) {
    // RESTRICT menolak bila kamar masih dipakai transaksi sewa
    flash('err', pesan_db_error($e));
}

redirect('/admin/kamar/index.php');
