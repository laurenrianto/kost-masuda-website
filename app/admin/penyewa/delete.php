<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/penyewa/index.php');
}
csrf_check();

$id = post('id');
if ($id === '') {
    flash('err', 'ID penyewa tidak disebutkan.');
    redirect('/admin/penyewa/index.php');
}

try {
    $stmt = db()->prepare('DELETE FROM CLIENT WHERE ID_Client = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() === 0) {
        flash('err', 'Penyewa ' . $id . ' tidak ditemukan.');
    } else {
        // REPUTASI ikut terhapus lewat ON DELETE CASCADE
        flash('ok', 'Penyewa ' . $id . ' dihapus.');
    }
} catch (PDOException $e) {
    flash('err', pesan_db_error($e));
}

redirect('/admin/penyewa/index.php');
