CREATE DATABASE IF NOT EXISTS db_inventaris
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE db_inventaris;

DROP TABLE IF EXISTS barang;

CREATE TABLE barang (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang   VARCHAR(10)  NOT NULL,
    nama_barang   VARCHAR(100) NOT NULL,
    kategori      VARCHAR(30)  NOT NULL,
    jumlah        INT          NOT NULL DEFAULT 0,
    stok_minimum  INT          NOT NULL DEFAULT 1,   -- fitur pengayaan (opsional)
    kondisi       VARCHAR(20)  NOT NULL DEFAULT 'Baik',
    tanggal_masuk DATE         NOT NULL,
    keterangan    TEXT         NULL,
    CONSTRAINT uq_kode_barang UNIQUE (kode_barang),
    CONSTRAINT chk_jumlah     CHECK (jumlah >= 0),
    CONSTRAINT chk_stok_min   CHECK (stok_minimum > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

INSERT INTO barang
    (kode_barang, nama_barang, kategori, jumlah, stok_minimum, kondisi, tanggal_masuk, keterangan)
VALUES
    ('BRG001', 'Meja Guru',      'Furniture',    10, 3, 'Baik',  '2026-01-10', 'Ruangan kepala sekolah'),
    ('BRG002', 'Papan Tulis',    'Perlengkapan',  5, 2, 'Baik',  '2026-02-01', 'Kelas XII'),
    ('BRG003', 'Kursi Plastik',  'Furniture',    20, 5, 'Rusak', '2026-02-15', '3 rusak ringan'),
    ('BRG004', 'Proyektor',      'Elektronik',    2, 3, 'Baik',  '2026-03-05', 'Untuk presentasi');