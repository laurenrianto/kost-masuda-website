<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/keluhan/index.php');
}
csrf_check();

$id   = (int) post('id');
$aksi = post('aksi');

if ($id <= 0) {
    flash('err', 'Tiket tidak disebutkan.');
    redirect('/admin/keluhan/index.php');
}

try {
    if ($aksi === 'proses') {
        // pengurus yang sedang login langsung ditugaskan bila belum ada
        $stmt = db()->prepare(
            "UPDATE TIKET_KELUHAN
                SET Status_Tiket = 'Diproses',
                    ID_Pengurus = COALESCE(ID_Pengurus, :pengurus)
              WHERE ID_Tiket = :id AND Status_Tiket = 'Baru'"
        );
        $stmt->execute(['pengurus' => user_saat_ini()['id'], 'id' => $id]);
        $pesan = 'Tiket #' . $id . ' mulai diproses.';
    } elseif ($aksi === 'selesai') {
        $stmt = db()->prepare(
            "UPDATE TIKET_KELUHAN
                SET Status_Tiket = 'Selesai', Tanggal_Selesai = CURRENT_DATE,
                    ID_Pengurus = COALESCE(ID_Pengurus, :pengurus)
              WHERE ID_Tiket = :id AND Status_Tiket = 'Diproses'"
        );
        $stmt->execute(['pengurus' => user_saat_ini()['id'], 'id' => $id]);
        $pesan = 'Tiket #' . $id . ' ditandai selesai.';
    } else {
        flash('err', 'Aksi tidak dikenal.');
        redirect('/admin/keluhan/index.php');
    }

    if ($stmt->rowCount() === 0) {
        flash('err', 'Tiket #' . $id . ' sudah berubah status. Muat ulang halaman.');
    } else {
        flash('ok', $pesan);
    }
} catch (PDOException $e) {
    flash('err', pesan_db_error($e));
}

redirect('/admin/keluhan/index.php');
