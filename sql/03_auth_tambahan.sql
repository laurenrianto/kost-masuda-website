-- =====================================================================
-- 03_auth_tambahan.sql
-- Tambahan untuk aplikasi web (bukan bagian skema 3NF Fase 2/3).
-- Skema tetap 12 relasi: kredensial login disimpan sebagai kolom
-- tambahan pada PENGURUS (admin) dan CLIENT (penghuni).
-- =====================================================================

ALTER TABLE PENGURUS ADD COLUMN IF NOT EXISTS Password_Hash VARCHAR(255);
ALTER TABLE CLIENT   ADD COLUMN IF NOT EXISTS Password_Hash VARCHAR(255);

COMMENT ON COLUMN PENGURUS.Password_Hash IS
    'Hash kata sandi (password_hash PHP). Diisi oleh tools/seed_password.php.';
COMMENT ON COLUMN CLIENT.Password_Hash IS
    'Hash kata sandi (password_hash PHP). Diisi oleh tools/seed_password.php.';
