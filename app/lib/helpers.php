<?php
declare(strict_types=1);

/** Escape keluaran HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Format angka menjadi rupiah tanpa desimal. */
function rupiah($angka): string
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

/** Format tanggal ISO (Y-m-d) menjadi 29 Nov 2026. */
function tanggal(?string $iso): string
{
    if (!$iso) {
        return '-';
    }
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($iso);

    return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

/** Redirect internal. */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/** Simpan pesan sekali-tampil. */
function flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

/** Ambil sekaligus hapus pesan sekali-tampil. */
function ambil_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $f;
}

/** Token CSRF untuk form POST. */
function csrf_field(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

/** Tolak POST tanpa token yang sah. */
function csrf_check(): void
{
    $token = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string) $token)) {
        http_response_code(419);
        exit('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

/**
 * Ubah PDOException menjadi pesan yang bisa dibaca pengguna.
 * Pesan dari CHECK/TRIGGER PostgreSQL memang layak ditampilkan apa adanya,
 * karena itulah aturan bisnis yang sebenarnya.
 */
function pesan_db_error(PDOException $e): string
{
    $raw = $e->getMessage();
    $sqlstate = $e->getCode();

    if (str_contains($raw, 'idx_kamar_aktif')) {
        return 'Kamar ini sudah punya pengajuan sewa yang masih berjalan. '
             . 'Satu kamar hanya boleh punya satu sewa aktif atau satu booking.';
    }

    if ($sqlstate === '23505') {
        return 'Data serupa sudah ada. Periksa kembali nilai yang unik seperti ID atau nomor kamar.';
    }

    if (preg_match('/ERROR:\s+(.+?)(?:\n|$)/', $raw, $m)) {
        return trim($m[1]);
    }

    return 'Operasi ditolak oleh basis data.';
}

/** Nilai POST yang aman dipakai sebagai string kosong bila tidak ada. */
function post(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/** Nilai POST atau null bila kosong (untuk kolom opsional). */
function post_atau_null(string $key): ?string
{
    $v = post($key);

    return $v === '' ? null : $v;
}

/**
 * ID berikutnya untuk primary key berformat awalan + angka (CLN001, KMR013).
 * Nama tabel dan kolom hanya berasal dari kode aplikasi, bukan dari input pengguna.
 */
function next_id(PDO $pdo, string $tabel, string $kolom, string $prefix, int $pad = 3): string
{
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $tabel) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $kolom)) {
        throw new InvalidArgumentException('Nama tabel atau kolom tidak sah.');
    }

    $stmt = $pdo->prepare(
        "SELECT $kolom AS id FROM $tabel WHERE $kolom LIKE :pola ORDER BY LENGTH($kolom) DESC, $kolom DESC LIMIT 1"
    );
    $stmt->execute(['pola' => $prefix . '%']);
    $akhir = $stmt->fetchColumn();

    $angka = 0;
    if ($akhir !== false && preg_match('/(\d+)$/', (string) $akhir, $m)) {
        $angka = (int) $m[1];
    }

    return $prefix . str_pad((string) ($angka + 1), $pad, '0', STR_PAD_LEFT);
}
