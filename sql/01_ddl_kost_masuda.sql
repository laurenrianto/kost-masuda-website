-- =====================================================================
-- SISTEM PENGELOLAAN KOST MASUDA - FASE 3
-- 01_DDL_Kost_Masuda.sql
-- DBMS: PostgreSQL 15+ (diuji pada PostgreSQL 18.6)
-- 12 relasi sesuai skema logis 3NF Tahap 2
-- =====================================================================

-- Jalankan sebagai superuser, di luar database kost_masuda:
--   CREATE DATABASE kost_masuda WITH ENCODING 'UTF8';
--   \c kost_masuda

DROP TABLE IF EXISTS TIKET_KELUHAN      CASCADE;
DROP TABLE IF EXISTS SURVEY             CASCADE;
DROP TABLE IF EXISTS PERAWATAN_BULANAN  CASCADE;
DROP TABLE IF EXISTS TRANSAKSI_SEWA     CASCADE;
DROP TABLE IF EXISTS REPUTASI           CASCADE;
DROP TABLE IF EXISTS KAMAR_FASILITAS    CASCADE;
DROP TABLE IF EXISTS FASILITAS          CASCADE;
DROP TABLE IF EXISTS KAMAR              CASCADE;
DROP TABLE IF EXISTS GEDUNG             CASCADE;
DROP TABLE IF EXISTS CLIENT             CASCADE;
DROP TABLE IF EXISTS PENGURUS           CASCADE;
DROP TABLE IF EXISTS PEMILIK            CASCADE;

-- ---------------------------------------------------------------------
-- 1. PEMILIK  (superclass: Perorangan / PT dengan exclusive arc NIK-NPWP)
-- ---------------------------------------------------------------------
CREATE TABLE PEMILIK (
    ID_Pemilik          VARCHAR(10)  NOT NULL,
    Nama_Pemilik        VARCHAR(100) NOT NULL,
    Tipe_Pemilik        VARCHAR(15)  NOT NULL,
    No_Contact_Person   VARCHAR(15)  NOT NULL,
    NIK                 CHAR(16),
    NPWP                VARCHAR(16),

    CONSTRAINT pk_pemilik PRIMARY KEY (ID_Pemilik),
    CONSTRAINT chk_pemilik_tipe
        CHECK (Tipe_Pemilik IN ('Perorangan', 'PT')),
    CONSTRAINT chk_pemilik_nik_format
        CHECK (NIK IS NULL OR NIK ~ '^[0-9]{16}$'),
    CONSTRAINT chk_pemilik_npwp_format
        CHECK (NPWP IS NULL OR NPWP ~ '^[0-9]{15,16}$'),
    -- exclusive arc: tepat satu atribut subclass yang terisi
    CONSTRAINT chk_pemilik_exclusive_arc CHECK (
        (Tipe_Pemilik = 'Perorangan' AND NIK IS NOT NULL AND NPWP IS NULL)
        OR
        (Tipe_Pemilik = 'PT'         AND NPWP IS NOT NULL AND NIK IS NULL)
    ),
    CONSTRAINT uq_pemilik_nik  UNIQUE (NIK),
    CONSTRAINT uq_pemilik_npwp UNIQUE (NPWP)
);

-- ---------------------------------------------------------------------
-- 2. PENGURUS  (subclass: Marketing / Keamanan / Pengurus Gedung)
-- ---------------------------------------------------------------------
CREATE TABLE PENGURUS (
    ID_Pengurus     VARCHAR(10)  NOT NULL,
    Nama_Pengurus   VARCHAR(100) NOT NULL,
    Nomor_Telpon    VARCHAR(15)  NOT NULL,
    Alamat          TEXT,
    Jenis_Pengurus  VARCHAR(20)  NOT NULL,

    CONSTRAINT pk_pengurus PRIMARY KEY (ID_Pengurus),
    CONSTRAINT chk_pengurus_jenis
        CHECK (Jenis_Pengurus IN ('Marketing', 'Keamanan', 'Pengurus Gedung'))
);

-- ---------------------------------------------------------------------
-- 3. CLIENT  (penyewa; validasi usia via trigger trg_cek_client)
-- ---------------------------------------------------------------------
CREATE TABLE CLIENT (
    ID_Client       VARCHAR(10)  NOT NULL,
    Nama_Client     VARCHAR(100) NOT NULL,
    Nomor_Telepon   VARCHAR(15)  NOT NULL,
    Tanggal_Lahir   DATE         NOT NULL,
    Status_Mhs_IPB  BOOLEAN      NOT NULL DEFAULT FALSE,
    NIM_IPB         VARCHAR(15),

    CONSTRAINT pk_client PRIMARY KEY (ID_Client),
    CONSTRAINT uq_client_nim UNIQUE (NIM_IPB),
    CONSTRAINT chk_client_nim_wajib
        CHECK (Status_Mhs_IPB = FALSE OR NIM_IPB IS NOT NULL)
);

-- ---------------------------------------------------------------------
-- 4. GEDUNG  (subclass: Rukos / Apartemen)
-- ---------------------------------------------------------------------
CREATE TABLE GEDUNG (
    ID_Gedung       VARCHAR(10) NOT NULL,
    Alamat_Gedung   TEXT        NOT NULL,
    Tipe_Gedung     VARCHAR(15) NOT NULL,
    ID_Pemilik      VARCHAR(10) NOT NULL,
    ID_Pengurus     VARCHAR(10) NOT NULL,

    CONSTRAINT pk_gedung PRIMARY KEY (ID_Gedung),
    CONSTRAINT chk_gedung_tipe
        CHECK (Tipe_Gedung IN ('Rukos', 'Apartemen')),
    CONSTRAINT fk_gedung_pemilik
        FOREIGN KEY (ID_Pemilik)  REFERENCES PEMILIK (ID_Pemilik)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_gedung_pengurus
        FOREIGN KEY (ID_Pengurus) REFERENCES PENGURUS (ID_Pengurus)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

-- ---------------------------------------------------------------------
-- 5. KAMAR
-- ---------------------------------------------------------------------
CREATE TABLE KAMAR (
    ID_Kamar        VARCHAR(10)    NOT NULL,
    ID_Gedung       VARCHAR(10)    NOT NULL,
    Nomor_Kamar     VARCHAR(10)    NOT NULL,
    Harga_Bulanan   NUMERIC(12,2)  NOT NULL,
    Status_Kamar    VARCHAR(15)    NOT NULL DEFAULT 'Available',

    CONSTRAINT pk_kamar PRIMARY KEY (ID_Kamar),
    CONSTRAINT fk_kamar_gedung
        FOREIGN KEY (ID_Gedung) REFERENCES GEDUNG (ID_Gedung)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT uq_kamar_nomor UNIQUE (ID_Gedung, Nomor_Kamar),
    CONSTRAINT chk_kamar_harga CHECK (Harga_Bulanan > 0),
    CONSTRAINT chk_kamar_status
        CHECK (Status_Kamar IN ('Available', 'Dibooking', 'Disewa', 'Maintenance'))
);

-- ---------------------------------------------------------------------
-- 6. FASILITAS  &  7. KAMAR_FASILITAS (M:N)
-- ---------------------------------------------------------------------
CREATE TABLE FASILITAS (
    ID_Fasilitas    VARCHAR(10) NOT NULL,
    Nama_Fasilitas  VARCHAR(50) NOT NULL,

    CONSTRAINT pk_fasilitas PRIMARY KEY (ID_Fasilitas),
    CONSTRAINT uq_fasilitas_nama UNIQUE (Nama_Fasilitas)
);

CREATE TABLE KAMAR_FASILITAS (
    ID_Kamar        VARCHAR(10) NOT NULL,
    ID_Fasilitas    VARCHAR(10) NOT NULL,

    CONSTRAINT pk_kamar_fasilitas PRIMARY KEY (ID_Kamar, ID_Fasilitas),
    CONSTRAINT fk_kf_kamar
        FOREIGN KEY (ID_Kamar) REFERENCES KAMAR (ID_Kamar)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_kf_fasilitas
        FOREIGN KEY (ID_Fasilitas) REFERENCES FASILITAS (ID_Fasilitas)
        ON UPDATE CASCADE ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 8. REPUTASI  (1:1 ke CLIENT)
-- ---------------------------------------------------------------------
CREATE TABLE REPUTASI (
    ID_Client           VARCHAR(10) NOT NULL,
    Status_Blacklist    BOOLEAN     NOT NULL DEFAULT FALSE,
    Alasan_Blacklist    TEXT,
    Tanggal_Pencatatan  DATE        NOT NULL DEFAULT CURRENT_DATE,

    CONSTRAINT pk_reputasi PRIMARY KEY (ID_Client),
    CONSTRAINT fk_reputasi_client
        FOREIGN KEY (ID_Client) REFERENCES CLIENT (ID_Client)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_reputasi_alasan
        CHECK (Status_Blacklist = FALSE OR Alasan_Blacklist IS NOT NULL)
);

-- ---------------------------------------------------------------------
-- 9. TRANSAKSI_SEWA
-- ---------------------------------------------------------------------
CREATE TABLE TRANSAKSI_SEWA (
    ID_Penyewaan        SERIAL          NOT NULL,
    ID_Client           VARCHAR(10)     NOT NULL,
    ID_Kamar            VARCHAR(10)     NOT NULL,
    Tanggal_Mulai       DATE            NOT NULL,
    Tanggal_Selesai     DATE            NOT NULL,
    Tanggal_Jatuh_Tempo DATE            NOT NULL,
    Tanggal_Pembayaran  DATE,
    Total_Biaya         NUMERIC(12,2)   NOT NULL,
    Status_Sewa         VARCHAR(15)     NOT NULL DEFAULT 'Dibooking',

    CONSTRAINT pk_transaksi_sewa PRIMARY KEY (ID_Penyewaan),
    CONSTRAINT fk_ts_client
        FOREIGN KEY (ID_Client) REFERENCES CLIENT (ID_Client)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ts_kamar
        FOREIGN KEY (ID_Kamar) REFERENCES KAMAR (ID_Kamar)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_ts_rentang
        CHECK (Tanggal_Selesai > Tanggal_Mulai),
    CONSTRAINT chk_ts_biaya
        CHECK (Total_Biaya >= 0),
    CONSTRAINT chk_ts_status
        CHECK (Status_Sewa IN ('Dibooking', 'Aktif', 'Selesai', 'Dibatalkan')),
    -- tenggat keterlambatan bayar maksimal 49 hari
    CONSTRAINT chk_ts_bayar_telat CHECK (
        Tanggal_Pembayaran IS NULL
        OR Tanggal_Pembayaran <= (Tanggal_Jatuh_Tempo + INTERVAL '49 days')
    )
);

-- ---------------------------------------------------------------------
-- 10. PERAWATAN_BULANAN  (PK komposit)
-- ---------------------------------------------------------------------
CREATE TABLE PERAWATAN_BULANAN (
    ID_Gedung           VARCHAR(10) NOT NULL,
    Tanggal_Perawatan   DATE        NOT NULL,
    ID_Pengurus         VARCHAR(10) NOT NULL,
    Keterangan          TEXT,
    Status_Perawatan    VARCHAR(15) NOT NULL DEFAULT 'Terjadwal',

    CONSTRAINT pk_perawatan PRIMARY KEY (ID_Gedung, Tanggal_Perawatan),
    CONSTRAINT fk_perawatan_gedung
        FOREIGN KEY (ID_Gedung) REFERENCES GEDUNG (ID_Gedung)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_perawatan_pengurus
        FOREIGN KEY (ID_Pengurus) REFERENCES PENGURUS (ID_Pengurus)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_perawatan_status
        CHECK (Status_Perawatan IN ('Terjadwal', 'Selesai'))
);

-- ---------------------------------------------------------------------
-- 11. TIKET_KELUHAN
-- ---------------------------------------------------------------------
CREATE TABLE TIKET_KELUHAN (
    ID_Tiket        SERIAL      NOT NULL,
    ID_Client       VARCHAR(10) NOT NULL,
    ID_Kamar        VARCHAR(10) NOT NULL,
    ID_Pengurus     VARCHAR(10),
    Isi_Keluhan     TEXT        NOT NULL,
    Tanggal_Dibuat  DATE        NOT NULL DEFAULT CURRENT_DATE,
    Tanggal_Selesai DATE,
    Status_Tiket    VARCHAR(15) NOT NULL DEFAULT 'Baru',

    CONSTRAINT pk_tiket PRIMARY KEY (ID_Tiket),
    CONSTRAINT fk_tiket_client
        FOREIGN KEY (ID_Client) REFERENCES CLIENT (ID_Client)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tiket_kamar
        FOREIGN KEY (ID_Kamar) REFERENCES KAMAR (ID_Kamar)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tiket_pengurus
        FOREIGN KEY (ID_Pengurus) REFERENCES PENGURUS (ID_Pengurus)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_tiket_status
        CHECK (Status_Tiket IN ('Baru', 'Diproses', 'Selesai')),
    CONSTRAINT chk_tiket_selesai
        CHECK (Tanggal_Selesai IS NULL OR Tanggal_Selesai >= Tanggal_Dibuat)
);

-- ---------------------------------------------------------------------
-- 12. SURVEY
-- ---------------------------------------------------------------------
CREATE TABLE SURVEY (
    ID_Survey       SERIAL      NOT NULL,
    ID_Client       VARCHAR(10) NOT NULL,
    ID_Pengurus     VARCHAR(10) NOT NULL,
    Tanggal_Survey  DATE        NOT NULL,

    CONSTRAINT pk_survey PRIMARY KEY (ID_Survey),
    CONSTRAINT fk_survey_client
        FOREIGN KEY (ID_Client) REFERENCES CLIENT (ID_Client)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_survey_pengurus
        FOREIGN KEY (ID_Pengurus) REFERENCES PENGURUS (ID_Pengurus)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT uq_survey_jadwal UNIQUE (ID_Client, ID_Pengurus, Tanggal_Survey)
);

-- ---------------------------------------------------------------------
-- PARTIAL UNIQUE INDEX: satu kamar hanya boleh punya SATU sewa aktif/booking
-- ---------------------------------------------------------------------
CREATE UNIQUE INDEX idx_kamar_aktif
    ON TRANSAKSI_SEWA (ID_Kamar)
    WHERE Status_Sewa IN ('Dibooking', 'Aktif');

-- Index pendukung kueri operasional
CREATE INDEX idx_kamar_status   ON KAMAR (Status_Kamar);
CREATE INDEX idx_ts_client      ON TRANSAKSI_SEWA (ID_Client);
CREATE INDEX idx_tiket_status   ON TIKET_KELUHAN (Status_Tiket);

-- =====================================================================
-- TRIGGER 1: trg_cek_gedung
-- Satu pengurus maksimal mengelola 13 gedung.
-- =====================================================================
CREATE OR REPLACE FUNCTION fn_cek_gedung() RETURNS TRIGGER AS $$
DECLARE
    v_jumlah INTEGER;
BEGIN
    SELECT COUNT(*) INTO v_jumlah
      FROM GEDUNG
     WHERE ID_Pengurus = NEW.ID_Pengurus
       AND ID_Gedung  <> NEW.ID_Gedung;

    IF v_jumlah >= 13 THEN
        RAISE EXCEPTION
            'Pengurus % sudah mengelola % gedung. Batas maksimal 13 gedung per pengurus.',
            NEW.ID_Pengurus, v_jumlah
            USING ERRCODE = 'check_violation';
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_cek_gedung
    BEFORE INSERT OR UPDATE OF ID_Pengurus ON GEDUNG
    FOR EACH ROW EXECUTE FUNCTION fn_cek_gedung();

-- =====================================================================
-- TRIGGER 2: trg_cek_client
-- Penyewa wajib berusia >= 17 tahun ATAU mahasiswa aktif IPB,
-- dan tidak boleh berstatus blacklist.
-- =====================================================================
CREATE OR REPLACE FUNCTION fn_cek_client() RETURNS TRIGGER AS $$
DECLARE
    v_usia      INTEGER;
    v_mhs       BOOLEAN;
    v_blacklist BOOLEAN;
BEGIN
    SELECT EXTRACT(YEAR FROM AGE(CURRENT_DATE, Tanggal_Lahir))::INTEGER,
           Status_Mhs_IPB
      INTO v_usia, v_mhs
      FROM CLIENT
     WHERE ID_Client = NEW.ID_Client;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Client % tidak ditemukan.', NEW.ID_Client
            USING ERRCODE = 'check_violation';
    END IF;

    IF v_usia < 17 AND COALESCE(v_mhs, FALSE) = FALSE THEN
        RAISE EXCEPTION
            'Client % berusia % tahun dan bukan mahasiswa IPB. Minimal 17 tahun atau mahasiswa aktif IPB.',
            NEW.ID_Client, v_usia
            USING ERRCODE = 'check_violation';
    END IF;

    SELECT COALESCE(Status_Blacklist, FALSE) INTO v_blacklist
      FROM REPUTASI WHERE ID_Client = NEW.ID_Client;

    IF COALESCE(v_blacklist, FALSE) THEN
        RAISE EXCEPTION
            'Client % berstatus blacklist dan tidak dapat melakukan transaksi sewa.',
            NEW.ID_Client
            USING ERRCODE = 'check_violation';
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_cek_client
    BEFORE INSERT OR UPDATE OF ID_Client ON TRANSAKSI_SEWA
    FOR EACH ROW EXECUTE FUNCTION fn_cek_client();

-- =====================================================================
-- TRIGGER 3: trg_cek_status_kamar
-- Menjaga konsistensi status kamar dengan status sewa:
--   Dibooking -> Dibooking, Aktif -> Disewa,
--   Selesai/Dibatalkan -> Available
-- =====================================================================
CREATE OR REPLACE FUNCTION fn_cek_status_kamar() RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NEW.Status_Sewa = 'Dibooking' THEN
            UPDATE KAMAR SET Status_Kamar = 'Dibooking' WHERE ID_Kamar = NEW.ID_Kamar;
        ELSIF NEW.Status_Sewa = 'Aktif' THEN
            UPDATE KAMAR SET Status_Kamar = 'Disewa'    WHERE ID_Kamar = NEW.ID_Kamar;
        END IF;
        RETURN NEW;
    END IF;

    IF TG_OP = 'UPDATE' THEN
        IF NEW.Status_Sewa = 'Dibooking' THEN
            UPDATE KAMAR SET Status_Kamar = 'Dibooking' WHERE ID_Kamar = NEW.ID_Kamar;
        ELSIF NEW.Status_Sewa = 'Aktif' THEN
            UPDATE KAMAR SET Status_Kamar = 'Disewa'    WHERE ID_Kamar = NEW.ID_Kamar;
        ELSIF NEW.Status_Sewa IN ('Selesai', 'Dibatalkan') THEN
            -- hanya bebaskan kamar bila tidak ada sewa lain yang masih berjalan
            IF NOT EXISTS (
                SELECT 1 FROM TRANSAKSI_SEWA
                 WHERE ID_Kamar = NEW.ID_Kamar
                   AND ID_Penyewaan <> NEW.ID_Penyewaan
                   AND Status_Sewa IN ('Dibooking', 'Aktif')
            ) THEN
                UPDATE KAMAR SET Status_Kamar = 'Available' WHERE ID_Kamar = NEW.ID_Kamar;
            END IF;
        END IF;

        -- kamar berpindah unit: lepaskan unit lama bila sudah tidak dipakai
        IF NEW.ID_Kamar <> OLD.ID_Kamar AND OLD.Status_Sewa IN ('Dibooking', 'Aktif') THEN
            IF NOT EXISTS (
                SELECT 1 FROM TRANSAKSI_SEWA
                 WHERE ID_Kamar = OLD.ID_Kamar
                   AND ID_Penyewaan <> NEW.ID_Penyewaan
                   AND Status_Sewa IN ('Dibooking', 'Aktif')
            ) THEN
                UPDATE KAMAR SET Status_Kamar = 'Available' WHERE ID_Kamar = OLD.ID_Kamar;
            END IF;
        END IF;

        RETURN NEW;
    END IF;

    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_cek_status_kamar
    AFTER INSERT OR UPDATE OF Status_Sewa, ID_Kamar ON TRANSAKSI_SEWA
    FOR EACH ROW EXECUTE FUNCTION fn_cek_status_kamar();
