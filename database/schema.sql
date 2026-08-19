-- ============================================================
-- SKEMA DATABASE SISTEM MANAJEMEN INVENTARIS BARANG
-- PT Cybersmart Network Asia - Service Point Cirebon
-- Metode Prediksi : Simple Moving Average (SMA)
-- ============================================================

CREATE DATABASE IF NOT EXISTS inventaris
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE inventaris;

-- -----------------------------------------------------------
-- TABEL 1 : users (autentikasi SPL & Teknisi)
-- -----------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap    VARCHAR(100)    NOT NULL,
    username        VARCHAR(50)     NOT NULL UNIQUE,
    password        VARCHAR(255)    NOT NULL,
    email           VARCHAR(100)    NULL,
    no_telepon      VARCHAR(20)     NULL,
    role            ENUM('SPL','Teknisi') NOT NULL,
    foto            VARCHAR(255)    NULL,
    status          ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- TABEL 2 : tipe_barang
-- -----------------------------------------------------------
DROP TABLE IF EXISTS tipe_barang;
CREATE TABLE tipe_barang (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode_tipe   VARCHAR(20)     NOT NULL UNIQUE,
    nama_tipe   VARCHAR(100)    NOT NULL,
    deskripsi       TEXT            NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- TABEL 3 : barang (data master + stok realtime)
-- -----------------------------------------------------------
DROP TABLE IF EXISTS barang;
CREATE TABLE barang (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang     VARCHAR(30)     NOT NULL UNIQUE,
    nama_barang     VARCHAR(200)    NOT NULL,
    id_tipe     INT             NOT NULL,
    harga_beli      DECIMAL(15,2)   NOT NULL DEFAULT 0,
    harga_jual      DECIMAL(15,2)   NULL DEFAULT 0,
    stok            INT             NOT NULL DEFAULT 0,
    stok_minimum    INT             NOT NULL DEFAULT 0,
    stok_maksimum   INT             NULL DEFAULT 0,
    deskripsi       TEXT            NULL,
    foto_barang            VARCHAR(255)    NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_tipe) REFERENCES tipe_barang(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_stok (stok),
    INDEX idx_tipe (id_tipe)
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- TABEL 4 : transaksi_masuk (barang masuk / pembelian)
-- -----------------------------------------------------------
DROP TABLE IF EXISTS transaksi_masuk;
CREATE TABLE transaksi_masuk (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi  VARCHAR(30)     NOT NULL UNIQUE,
    tanggal_masuk   DATE            NOT NULL,
    id_barang       INT             NOT NULL,
    jumlah_masuk    INT             NOT NULL,
    harga_satuan    DECIMAL(15,2)   NOT NULL DEFAULT 0,
    total_harga     DECIMAL(15,2)   NOT NULL DEFAULT 0,
    no_surat_jalan  VARCHAR(50)     NULL,
    catatan         TEXT            NULL,
    id_user         INT             NOT NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_barang) REFERENCES barang(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_tanggal_masuk (tanggal_masuk),
    INDEX idx_barang_masuk (id_barang)
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- TABEL 5 : transaksi_keluar (barang keluar / pemakaian)
-- -----------------------------------------------------------
DROP TABLE IF EXISTS transaksi_keluar;
CREATE TABLE transaksi_keluar (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi  VARCHAR(30)     NOT NULL UNIQUE,
    tanggal_keluar  DATE            NOT NULL,
    id_barang       INT             NOT NULL,
    jumlah_keluar   INT             NOT NULL,
    tujuan          VARCHAR(150)    NULL,
    penerima        VARCHAR(100)    NULL,
    no_permintaan   VARCHAR(50)     NULL,
    catatan         TEXT            NULL,
    id_user         INT             NOT NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_barang) REFERENCES barang(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_tanggal_keluar (tanggal_keluar),
    INDEX idx_barang_keluar (id_barang)
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- TABEL 7 : riwayat_stok (mutasi stok untuk keperluan SMA)
-- -----------------------------------------------------------
DROP TABLE IF EXISTS riwayat_stok;
CREATE TABLE riwayat_stok (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    id_barang       INT             NOT NULL,
    periode         DATE            NOT NULL,
    jumlah_masuk    INT             NOT NULL DEFAULT 0,
    jumlah_keluar   INT             NOT NULL DEFAULT 0,
    stok_awal       INT             NOT NULL DEFAULT 0,
    stok_akhir      INT             NOT NULL DEFAULT 0,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_barang_periode (id_barang, periode),
    FOREIGN KEY (id_barang) REFERENCES barang(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- TABEL 8 : prediksi (hasil perhitungan Simple Moving Average)
-- -----------------------------------------------------------
DROP TABLE IF EXISTS prediksi;
CREATE TABLE prediksi (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    id_barang       INT             NOT NULL,
    periode_prediksi DATE           NOT NULL,
    jumlah_data     INT             NOT NULL,
    window_size     INT             NOT NULL,
    nilai_aktual    INT             NULL,
    nilai_prediksi  DECIMAL(15,2)   NOT NULL,
    error           DECIMAL(15,2)   NULL,
    abs_error       DECIMAL(15,2)   NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_barang) REFERENCES barang(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY uniq_prediksi (id_barang, periode_prediksi, window_size)
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- TABEL 9 : permintaan_barang (request barang dari Teknisi ke SPL)
-- -----------------------------------------------------------
DROP TABLE IF EXISTS permintaan_barang;
CREATE TABLE permintaan_barang (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    kode_permintaan     VARCHAR(30)     NOT NULL UNIQUE,
    tanggal_permintaan  DATE            NOT NULL,
    id_user_pemohon     INT             NOT NULL,
    id_barang           INT             NOT NULL,
    jumlah_permintaan   INT             NOT NULL,
    tujuan              VARCHAR(150)    NULL,
    keterangan          TEXT            NULL,
    status              ENUM('Pending','Disetujui','Ditolak') NOT NULL DEFAULT 'Pending',
    id_user_validasi    INT             NULL,
    tanggal_validasi    DATETIME        NULL,
    catatan_validasi    TEXT            NULL,
    id_transaksi_keluar INT             NULL,
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user_pemohon) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (id_barang) REFERENCES barang(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (id_user_validasi) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (id_transaksi_keluar) REFERENCES transaksi_keluar(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_status (status),
    INDEX idx_tanggal_permintaan (tanggal_permintaan),
    INDEX idx_barang_permintaan (id_barang),
    INDEX idx_pemohon (id_user_pemohon)
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- TABEL 10 : log_aktivitas (audit trail)
-- -----------------------------------------------------------
DROP TABLE IF EXISTS log_aktivitas;
CREATE TABLE log_aktivitas (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    id_user         INT             NULL,
    aksi            VARCHAR(50)     NOT NULL,
    tabel_terkait   VARCHAR(50)     NULL,
    id_data         INT             NULL,
    keterangan      TEXT            NULL,
    ip_address      VARCHAR(50)     NULL,
    user_agent      VARCHAR(255)    NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_waktu (created_at)
) ENGINE=InnoDB;

-- ============================================================
-- TRIGGER : Update stok otomatis saat transaksi masuk/keluar
-- ============================================================

DELIMITER //

DROP TRIGGER IF EXISTS trg_after_insert_masuk//
CREATE TRIGGER trg_after_insert_masuk
AFTER INSERT ON transaksi_masuk
FOR EACH ROW
BEGIN
    UPDATE barang SET stok = stok + NEW.jumlah_masuk
    WHERE id = NEW.id_barang;

    INSERT INTO riwayat_stok (id_barang, periode, jumlah_masuk, stok_awal, stok_akhir)
    VALUES (
        NEW.id_barang,
        DATE_FORMAT(NEW.tanggal_masuk, '%Y-%m-01'),
        NEW.jumlah_masuk,
        (SELECT stok FROM barang WHERE id = NEW.id_barang) - NEW.jumlah_masuk,
        (SELECT stok FROM barang WHERE id = NEW.id_barang)
    )
    ON DUPLICATE KEY UPDATE
        jumlah_masuk = jumlah_masuk + NEW.jumlah_masuk,
        stok_akhir   = stok_akhir + NEW.jumlah_masuk;
END//

DROP TRIGGER IF EXISTS trg_after_delete_masuk//
CREATE TRIGGER trg_after_delete_masuk
AFTER DELETE ON transaksi_masuk
FOR EACH ROW
BEGIN
    UPDATE barang SET stok = stok - OLD.jumlah_masuk
    WHERE id = OLD.id_barang;

    UPDATE riwayat_stok
    SET jumlah_masuk = jumlah_masuk - OLD.jumlah_masuk,
        stok_akhir   = stok_akhir - OLD.jumlah_masuk
    WHERE id_barang = OLD.id_barang
      AND periode   = DATE_FORMAT(OLD.tanggal_masuk, '%Y-%m-01');
END//

DROP TRIGGER IF EXISTS trg_after_insert_keluar//
CREATE TRIGGER trg_after_insert_keluar
AFTER INSERT ON transaksi_keluar
FOR EACH ROW
BEGIN
    UPDATE barang SET stok = stok - NEW.jumlah_keluar
    WHERE id = NEW.id_barang;

    INSERT INTO riwayat_stok (id_barang, periode, jumlah_keluar, stok_awal, stok_akhir)
    VALUES (
        NEW.id_barang,
        DATE_FORMAT(NEW.tanggal_keluar, '%Y-%m-01'),
        NEW.jumlah_keluar,
        (SELECT stok FROM barang WHERE id = NEW.id_barang) + NEW.jumlah_keluar,
        (SELECT stok FROM barang WHERE id = NEW.id_barang)
    )
    ON DUPLICATE KEY UPDATE
        jumlah_keluar = jumlah_keluar + NEW.jumlah_keluar,
        stok_akhir    = stok_akhir - NEW.jumlah_keluar;
END//

DROP TRIGGER IF EXISTS trg_after_delete_keluar//
CREATE TRIGGER trg_after_delete_keluar
AFTER DELETE ON transaksi_keluar
FOR EACH ROW
BEGIN
    UPDATE barang SET stok = stok + OLD.jumlah_keluar
    WHERE id = OLD.id_barang;

    UPDATE riwayat_stok
    SET jumlah_keluar = jumlah_keluar - OLD.jumlah_keluar,
        stok_akhir    = stok_akhir + OLD.jumlah_keluar
    WHERE id_barang = OLD.id_barang
      AND periode   = DATE_FORMAT(OLD.tanggal_keluar, '%Y-%m-01');
END//

DELIMITER ;

-- ============================================================
-- VIEW : Laporan ringkas (untuk keperluan laporan otomatis)
-- ============================================================

DROP VIEW IF EXISTS v_laporan_stok;
CREATE VIEW v_laporan_stok AS
SELECT
    b.kode_barang,
    b.nama_barang,
    k.nama_tipe,
    b.stok,
    b.stok_minimum,
    CASE
        WHEN b.stok <= b.stok_minimum THEN 'Stok Menipis'
        WHEN b.stok = 0 THEN 'Stok Habis'
        ELSE 'Aman'
    END AS status_stok
FROM barang b
JOIN tipe_barang k ON k.id = b.id_tipe;

DROP VIEW IF EXISTS v_rekap_bulanan;
CREATE VIEW v_rekap_bulanan AS
SELECT
    r.periode,
    b.kode_barang,
    b.nama_barang,
    k.nama_tipe,
    r.stok_awal,
    r.jumlah_masuk,
    r.jumlah_keluar,
    r.stok_akhir
FROM riwayat_stok r
JOIN barang b ON b.id = r.id_barang
JOIN tipe_barang k ON k.id = b.id_tipe;

-- ============================================================
-- SEED DATA : Data awal untuk testing
-- ============================================================

INSERT INTO users (nama_lengkap, username, password, email, no_telepon, role) VALUES
('Admin SPL',       'spl',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'spl@csna.id', '081111111111', 'SPL'),
('Teknisi Utama',   'teknisi',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teknisi@csna.id', '082222222222', 'Teknisi');

INSERT INTO tipe_barang (kode_tipe, nama_tipe, deskripsi) VALUES
('KAT-001', 'Router',         'Perangkat jaringan router berbagai merk'),
('KAT-002', 'Switch',         'Switch hub jaringan manageable & unmanaged'),
('KAT-003', 'Kabel LAN',      'Kabel UTP, Fiber Optic, Patch cord'),
('KAT-004', 'Access Point',   'Perangkat WiFi Access Point indoor/outdoor'),
('KAT-005', 'Sparepart',      'Suku cadang perangkat jaringan');

INSERT INTO barang (kode_barang, nama_barang, id_tipe, harga_beli, harga_jual, stok, stok_minimum, stok_maksimum, deskripsi) VALUES
('BRG-001', 'Router TP-Link TL-WR840N',  1, 250000,  350000,  25,  5, 50, 'Router Wireless N 300Mbps'),
('BRG-002', 'Router MikroTik RB941-2nD', 1, 580000,  750000,  12,  3, 30, 'MikroTik hAP Lite 4 port'),
('BRG-003', 'Switch 8 Port TP-Link SF1008D', 2, 180000, 260000, 40, 10, 80, 'Switch 8 port 10/100 Mbps unmanaged'),
('BRG-004', 'Kabel UTP CAT6 305m',       3, 1250000, 1600000, 8, 2, 20, 'Kabel LAN UTP Cat6 indoor 305 meter'),
('BRG-005', 'Access Point TP-Link EAP225', 4, 950000, 1250000, 10, 3, 25, 'Access Point Dual Band AC1200 Indoor'),
('BRG-006', 'Patch Cord CAT6 1m',        3, 25000,   40000,  150, 30, 300, 'Patch cord CAT6 1 meter jumper'),
('BRG-007', 'Router Cisco ISR 4331',     1, 8500000, 10500000, 2, 1, 5, 'Cisco ISR 4331 Enterprise Router'),
('BRG-008', 'Switch 24 Port Managed SG350-28', 2, 3200000, 4200000, 5, 2, 15, 'Cisco SG350-28 24 Port Gigabit Managed');
