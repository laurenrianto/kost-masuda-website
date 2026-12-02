<?php
declare(strict_types=1);

/** Pengguna yang sedang login, atau null. */
function user_saat_ini(): ?array
{
    return $_SESSION['user'] ?? null;
}

function sudah_login(): bool
{
    return isset($_SESSION['user']);
}

/** Hanya pengurus (admin) yang boleh lewat. */
function wajib_admin(): array
{
    $u = user_saat_ini();
    if (!$u || $u['role'] !== 'admin') {
        flash('err', 'Masuk sebagai pengurus untuk membuka halaman itu.');
        redirect('/login.php');
    }

    return $u;
}

/** Hanya penghuni yang boleh lewat. */
function wajib_penghuni(): array
{
    $u = user_saat_ini();
    if (!$u || $u['role'] !== 'penghuni') {
        flash('err', 'Masuk sebagai penghuni untuk membuka halaman itu.');
        redirect('/login.php');
    }

    return $u;
}

/**
 * Coba login pengurus. Mengembalikan pesan galat, atau null bila berhasil.
 */
function login_pengurus(string $id, string $sandi): ?string
{
    $stmt = db()->prepare(
        'SELECT ID_Pengurus, Nama_Pengurus, Jenis_Pengurus, Password_Hash
           FROM PENGURUS WHERE ID_Pengurus = :id'
    );
    $stmt->execute(['id' => strtoupper($id)]);
    $row = $stmt->fetch();

    if (!$row) {
        return 'ID pengurus tidak terdaftar.';
    }
    if (empty($row['password_hash'])) {
        return 'Akun ini belum punya kata sandi. Jalankan tools/seed_password.php.';
    }
    if (!password_verify($sandi, $row['password_hash'])) {
        return 'Kata sandi salah.';
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'role'  => 'admin',
        'id'    => $row['id_pengurus'],
        'nama'  => $row['nama_pengurus'],
        'jenis' => $row['jenis_pengurus'],
    ];

    return null;
}

/**
 * Coba login penghuni. Mengembalikan pesan galat, atau null bila berhasil.
 */
function login_penghuni(string $id, string $sandi): ?string
{
    $stmt = db()->prepare(
        'SELECT ID_Client, Nama_Client, Password_Hash FROM CLIENT WHERE ID_Client = :id'
    );
    $stmt->execute(['id' => strtoupper($id)]);
    $row = $stmt->fetch();

    if (!$row) {
        return 'ID penghuni tidak terdaftar. Daftar dulu bila belum punya akun.';
    }
    if (empty($row['password_hash'])) {
        return 'Akun ini belum punya kata sandi. Hubungi pengurus.';
    }
    if (!password_verify($sandi, $row['password_hash'])) {
        return 'Kata sandi salah.';
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'role' => 'penghuni',
        'id'   => $row['id_client'],
        'nama' => $row['nama_client'],
    ];

    return null;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
