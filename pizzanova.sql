-- =====================================================================
-- PizzaNova — Skrip Basis Data Lengkap (PostgreSQL)
-- Tugas Proyek Fase 5: Penyempurnaan Aplikasi Web
-- Kelompok 8, Paralel Praktikum 7
--
-- Berisi 31 tabel hasil Fase 3 tanpa perubahan, ditambah satu tabel
-- AKUN_PENGGUNA untuk kebutuhan autentikasi aplikasi Fase 5.

-- ===================== BAGIAN 1: 31 TABEL HASIL FASE 3 ===============

-- ---------------------------------------------- Tabel 1: CABANG
CREATE TABLE CABANG (
    id_cabang              CHAR(4)          NOT NULL,
    nama_cabang            VARCHAR(50)      NOT NULL,
    jalan                  VARCHAR(100)     NOT NULL,
    kota                   VARCHAR(50)      NOT NULL,
    kode_pos               CHAR(5),
    no_telp                VARCHAR(15)      NOT NULL,
    jam_buka               TIME             NOT NULL,
    jam_tutup              TIME             NOT NULL,
    PRIMARY KEY (id_cabang)
);

-- ---------------------------------------------- Tabel 2: PEGAWAI
CREATE TABLE PEGAWAI (
    id_pegawai             CHAR(5)          NOT NULL,
    nama                   VARCHAR(100)     NOT NULL,
    no_hp                  VARCHAR(15)      NOT NULL,
    tgl_masuk              DATE             NOT NULL,
    gaji_pokok             NUMERIC(12,2)    NOT NULL,
    jabatan                VARCHAR(10)      NOT NULL,
    id_cabang              CHAR(4)          NOT NULL,
    id_atasan              CHAR(5),
    PRIMARY KEY (id_pegawai),
    FOREIGN KEY (id_cabang) REFERENCES CABANG(id_cabang) ON DELETE RESTRICT,
    FOREIGN KEY (id_atasan) REFERENCES PEGAWAI(id_pegawai) ON DELETE SET NULL,
    CONSTRAINT chk_pegawai_jabatan CHECK (jabatan IN ('Manajer','Kasir','Koki','Kurir')),
    CONSTRAINT chk_pegawai_gaji    CHECK (gaji_pokok > 0),
    CONSTRAINT chk_pegawai_atasan  CHECK (id_atasan <> id_pegawai)
);

-- ---------------------------------------------- Tabel 3: MANAJER
CREATE TABLE MANAJER (
    id_pegawai             CHAR(5)          NOT NULL,
    tunjangan_jabatan      NUMERIC(12,2)    NOT NULL,
    PRIMARY KEY (id_pegawai),
    FOREIGN KEY (id_pegawai) REFERENCES PEGAWAI(id_pegawai) ON DELETE CASCADE,
    CONSTRAINT chk_manajer_tunjangan CHECK (tunjangan_jabatan >= 0)
);

-- ---------------------------------------------- Tabel 4: KASIR
CREATE TABLE KASIR (
    id_pegawai             CHAR(5)          NOT NULL,
    no_counter             SMALLINT         NOT NULL,
    PRIMARY KEY (id_pegawai),
    FOREIGN KEY (id_pegawai) REFERENCES PEGAWAI(id_pegawai) ON DELETE CASCADE,
    CONSTRAINT chk_kasir_counter CHECK (no_counter > 0)
);

-- ---------------------------------------------- Tabel 5: KOKI
CREATE TABLE KOKI (
    id_pegawai             CHAR(5)          NOT NULL,
    spesialisasi           VARCHAR(50),
    level                  VARCHAR(10)      NOT NULL,
    PRIMARY KEY (id_pegawai),
    FOREIGN KEY (id_pegawai) REFERENCES PEGAWAI(id_pegawai) ON DELETE CASCADE,
    CONSTRAINT chk_koki_level CHECK (level IN ('Junior','Senior','Head'))
);

-- ---------------------------------------------- Tabel 6: KURIR
CREATE TABLE KURIR (
    id_pegawai             CHAR(5)          NOT NULL,
    no_sim                 VARCHAR(20)      NOT NULL,
    plat_kendaraan         VARCHAR(12)      NOT NULL,
    PRIMARY KEY (id_pegawai),
    FOREIGN KEY (id_pegawai) REFERENCES PEGAWAI(id_pegawai) ON DELETE CASCADE
);

-- ---------------------------------------------- Tabel 7: JADWAL_SHIFT
CREATE TABLE JADWAL_SHIFT (
    id_pegawai             CHAR(5)          NOT NULL,
    tanggal                DATE             NOT NULL,
    jam_mulai              TIME             NOT NULL,
    jam_selesai            TIME             NOT NULL,
    status_hadir           VARCHAR(12)      NOT NULL DEFAULT 'Terjadwal',
    PRIMARY KEY (id_pegawai, tanggal, jam_mulai),
    FOREIGN KEY (id_pegawai) REFERENCES PEGAWAI(id_pegawai) ON DELETE CASCADE,
    CONSTRAINT chk_shift_status CHECK (status_hadir IN ('Terjadwal','Hadir','Izin','Alpa'))
);

-- ---------------------------------------------- Tabel 8: MEJA
CREATE TABLE MEJA (
    id_cabang              CHAR(4)          NOT NULL,
    no_meja                SMALLINT         NOT NULL,
    kapasitas              SMALLINT         NOT NULL,
    area                   VARCHAR(20)      NOT NULL,
    status                 VARCHAR(10)      NOT NULL DEFAULT 'Kosong',
    PRIMARY KEY (id_cabang, no_meja),
    FOREIGN KEY (id_cabang) REFERENCES CABANG(id_cabang) ON DELETE CASCADE,
    CONSTRAINT chk_meja_nomor    CHECK (no_meja > 0),
    CONSTRAINT chk_meja_kapasitas CHECK (kapasitas > 0),
    CONSTRAINT chk_meja_area     CHECK (area IN ('Indoor','Outdoor','Smoking')),
    CONSTRAINT chk_meja_status   CHECK (status IN ('Kosong','Terisi'))
);

-- ---------------------------------------------- Tabel 9: PELANGGAN
CREATE TABLE PELANGGAN (
    id_pelanggan           CHAR(5)          NOT NULL,
    nama                   VARCHAR(100)     NOT NULL,
    no_hp                  VARCHAR(15)      NOT NULL UNIQUE,
    email                  VARCHAR(100),
    poin_loyalti           INTEGER          NOT NULL DEFAULT 0,
    tgl_daftar             DATE             NOT NULL DEFAULT CURRENT_DATE,
    PRIMARY KEY (id_pelanggan),
    CONSTRAINT chk_pelanggan_poin CHECK (poin_loyalti >= 0)
);

-- ---------------------------------------------- Tabel 10: ALAMAT
CREATE TABLE ALAMAT (
    id_pelanggan           CHAR(5)          NOT NULL,
    label                  VARCHAR(20)      NOT NULL,
    alamat_lengkap         VARCHAR(255)     NOT NULL,
    kota                   VARCHAR(50)      NOT NULL,
    catatan                VARCHAR(255),
    latitude               NUMERIC(10,8),
    longitude              NUMERIC(11,8),
    PRIMARY KEY (id_pelanggan, label),
    FOREIGN KEY (id_pelanggan) REFERENCES PELANGGAN(id_pelanggan) ON DELETE CASCADE
);

-- ---------------------------------------------- Tabel 11: RESERVASI
CREATE TABLE RESERVASI (
    id_reservasi           CHAR(6)          NOT NULL,
    waktu_mulai            TIMESTAMP        NOT NULL,
    waktu_selesai          TIMESTAMP        NOT NULL,
    jumlah_tamu            SMALLINT         NOT NULL,
    status                 VARCHAR(12)      NOT NULL DEFAULT 'Terjadwal',
    id_pelanggan           CHAR(5)          NOT NULL,
    PRIMARY KEY (id_reservasi),
    FOREIGN KEY (id_pelanggan) REFERENCES PELANGGAN(id_pelanggan) ON DELETE RESTRICT,
    CONSTRAINT chk_reservasi_waktu CHECK (waktu_selesai > waktu_mulai),
    CONSTRAINT chk_reservasi_tamu  CHECK (jumlah_tamu > 0),
    CONSTRAINT chk_reservasi_status CHECK (status IN ('Terjadwal','Hadir','Batal'))
);

-- ---------------------------------------------- Tabel 12: RESERVASI_MEJA
CREATE TABLE RESERVASI_MEJA (
    id_reservasi           CHAR(6)          NOT NULL,
    id_cabang              CHAR(4)          NOT NULL,
    no_meja                SMALLINT         NOT NULL,
    PRIMARY KEY (id_reservasi, id_cabang, no_meja),
    FOREIGN KEY (id_reservasi) REFERENCES RESERVASI(id_reservasi) ON DELETE CASCADE,
    FOREIGN KEY (id_cabang, no_meja) REFERENCES MEJA(id_cabang, no_meja) ON DELETE RESTRICT
);

-- ---------------------------------------------- Tabel 13: MENU
CREATE TABLE MENU (
    id_menu                CHAR(5)          NOT NULL,
    nama_menu              VARCHAR(80)      NOT NULL,
    deskripsi              VARCHAR(255),
    kategori               VARCHAR(10)      NOT NULL,
    status_aktif           BOOLEAN          NOT NULL DEFAULT TRUE,
    PRIMARY KEY (id_menu),
    CONSTRAINT chk_menu_kategori CHECK (kategori IN ('Pizza','Minuman','Paket'))
);

-- ---------------------------------------------- Tabel 14: PIZZA
CREATE TABLE PIZZA (
    id_menu                CHAR(5)          NOT NULL,
    jenis_crust            VARCHAR(20)      NOT NULL,
    is_vegetarian          BOOLEAN          NOT NULL DEFAULT FALSE,
    PRIMARY KEY (id_menu),
    FOREIGN KEY (id_menu) REFERENCES MENU(id_menu) ON DELETE CASCADE,
    CONSTRAINT chk_pizza_crust CHECK (jenis_crust IN ('Thin','Pan','Stuffed'))
);

-- ---------------------------------------------- Tabel 15: MINUMAN
CREATE TABLE MINUMAN (
    id_menu                CHAR(5)          NOT NULL,
    volume_ml              SMALLINT         NOT NULL,
    penyajian              VARCHAR(10)      NOT NULL,
    PRIMARY KEY (id_menu),
    FOREIGN KEY (id_menu) REFERENCES MENU(id_menu) ON DELETE CASCADE,
    CONSTRAINT chk_minuman_volume CHECK (volume_ml > 0),
    CONSTRAINT chk_minuman_sajian CHECK (penyajian IN ('Dingin','Panas'))
);

-- ---------------------------------------------- Tabel 16: PAKET
CREATE TABLE PAKET (
    id_menu                CHAR(5)          NOT NULL,
    tgl_awal_promo         DATE             NOT NULL,
    tgl_akhir_promo        DATE             NOT NULL,
    PRIMARY KEY (id_menu),
    FOREIGN KEY (id_menu) REFERENCES MENU(id_menu) ON DELETE CASCADE,
    CONSTRAINT chk_paket_promo CHECK (tgl_akhir_promo > tgl_awal_promo)
);

-- ---------------------------------------------- Tabel 17: PAKET_ITEM
CREATE TABLE PAKET_ITEM (
    id_paket               CHAR(5)          NOT NULL,
    id_menu                CHAR(5)          NOT NULL,
    jumlah                 SMALLINT         NOT NULL,
    PRIMARY KEY (id_paket, id_menu),
    FOREIGN KEY (id_paket) REFERENCES PAKET(id_menu) ON DELETE CASCADE,
    FOREIGN KEY (id_menu)  REFERENCES MENU(id_menu)  ON DELETE RESTRICT,
    CONSTRAINT chk_paket_item_jumlah CHECK (jumlah > 0),
    CONSTRAINT chk_paket_item_beda   CHECK (id_paket <> id_menu)
);

-- ---------------------------------------------- Tabel 18: RIWAYAT_HARGA
CREATE TABLE RIWAYAT_HARGA (
    id_menu                CHAR(5)          NOT NULL,
    tgl_mulai              DATE             NOT NULL,
    ukuran                 VARCHAR(3)       NOT NULL,
    tgl_selesai            DATE,
    harga                  NUMERIC(12,2)    NOT NULL,
    PRIMARY KEY (id_menu, tgl_mulai, ukuran),
    FOREIGN KEY (id_menu) REFERENCES MENU(id_menu) ON DELETE CASCADE,
    CONSTRAINT chk_harga_ukuran  CHECK (ukuran IN ('S','M','L','STD')),
    CONSTRAINT chk_harga_nilai   CHECK (harga > 0),
    CONSTRAINT chk_harga_periode CHECK (tgl_selesai IS NULL OR tgl_selesai > tgl_mulai)
);

-- ---------------------------------------------- Tabel 19: BAHAN
CREATE TABLE BAHAN (
    id_bahan               CHAR(5)          NOT NULL,
    nama_bahan             VARCHAR(60)      NOT NULL,
    satuan                 VARCHAR(10)      NOT NULL,
    kategori               VARCHAR(20),
    PRIMARY KEY (id_bahan)
);

-- ---------------------------------------------- Tabel 20: RESEP
CREATE TABLE RESEP (
    id_menu                CHAR(5)          NOT NULL,
    id_bahan               CHAR(5)          NOT NULL,
    takaran                NUMERIC(10,2)    NOT NULL,
    PRIMARY KEY (id_menu, id_bahan),
    FOREIGN KEY (id_menu)  REFERENCES MENU(id_menu)   ON DELETE CASCADE,
    FOREIGN KEY (id_bahan) REFERENCES BAHAN(id_bahan) ON DELETE RESTRICT,
    CONSTRAINT chk_resep_takaran CHECK (takaran > 0)
);

-- ---------------------------------------------- Tabel 21: STOK
CREATE TABLE STOK (
    id_cabang              CHAR(4)          NOT NULL,
    id_bahan               CHAR(5)          NOT NULL,
    jumlah_stok            NUMERIC(10,2)    NOT NULL DEFAULT 0,
    stok_minimum           NUMERIC(10,2)    NOT NULL DEFAULT 0,
    PRIMARY KEY (id_cabang, id_bahan),
    FOREIGN KEY (id_cabang) REFERENCES CABANG(id_cabang) ON DELETE CASCADE,
    FOREIGN KEY (id_bahan)  REFERENCES BAHAN(id_bahan)   ON DELETE RESTRICT,
    CONSTRAINT chk_stok_jumlah CHECK (jumlah_stok >= 0),
    CONSTRAINT chk_stok_minimum CHECK (stok_minimum >= 0)
);

-- ---------------------------------------------- Tabel 22: SUPPLIER
CREATE TABLE SUPPLIER (
    id_supplier            CHAR(5)          NOT NULL,
    nama_supplier          VARCHAR(80)      NOT NULL,
    no_telp                VARCHAR(15)      NOT NULL,
    alamat                 VARCHAR(255),
    PRIMARY KEY (id_supplier)
);

-- ---------------------------------------------- Tabel 23: PENAWARAN
CREATE TABLE PENAWARAN (
    id_supplier            CHAR(5)          NOT NULL,
    id_bahan               CHAR(5)          NOT NULL,
    harga_penawaran        NUMERIC(12,2)    NOT NULL,
    PRIMARY KEY (id_supplier, id_bahan),
    FOREIGN KEY (id_supplier) REFERENCES SUPPLIER(id_supplier) ON DELETE CASCADE,
    FOREIGN KEY (id_bahan)    REFERENCES BAHAN(id_bahan)       ON DELETE RESTRICT,
    CONSTRAINT chk_penawaran_harga CHECK (harga_penawaran > 0)
);

-- ---------------------------------------------- Tabel 24: PEMBELIAN
CREATE TABLE PEMBELIAN (
    id_cabang              CHAR(4)          NOT NULL,
    id_supplier            CHAR(5)          NOT NULL,
    id_bahan               CHAR(5)          NOT NULL,
    tgl_beli               DATE             NOT NULL,
    jumlah                 NUMERIC(10,2)    NOT NULL,
    total_biaya            NUMERIC(12,2)    NOT NULL,
    PRIMARY KEY (id_cabang, id_supplier, id_bahan, tgl_beli),
    FOREIGN KEY (id_cabang) REFERENCES CABANG(id_cabang) ON DELETE RESTRICT,
    FOREIGN KEY (id_supplier, id_bahan) REFERENCES PENAWARAN(id_supplier, id_bahan) ON DELETE RESTRICT,
    CONSTRAINT chk_beli_jumlah CHECK (jumlah > 0),
    CONSTRAINT chk_beli_biaya  CHECK (total_biaya > 0)
);

-- ---------------------------------------------- Tabel 25: PESANAN
CREATE TABLE PESANAN (
    id_pesanan             CHAR(6)          NOT NULL,
    waktu_pesan            TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status                 VARCHAR(15)      NOT NULL DEFAULT 'Diterima',
    catatan                VARCHAR(255),
    tipe_pesanan           VARCHAR(10)      NOT NULL,
    id_cabang              CHAR(4)          NOT NULL,
    id_pelanggan           CHAR(5),
    id_kasir               CHAR(5)          NOT NULL,
    PRIMARY KEY (id_pesanan),
    FOREIGN KEY (id_cabang)    REFERENCES CABANG(id_cabang)       ON DELETE RESTRICT,
    FOREIGN KEY (id_pelanggan) REFERENCES PELANGGAN(id_pelanggan) ON DELETE SET NULL,
    FOREIGN KEY (id_kasir)     REFERENCES KASIR(id_pegawai)       ON DELETE RESTRICT,
    CONSTRAINT chk_pesanan_status CHECK (status IN ('Diterima','Diproses','Siap','Diantar','Selesai','Dibatalkan')),
    CONSTRAINT chk_pesanan_tipe   CHECK (tipe_pesanan IN ('Dine-in','Takeaway','Delivery'))
);

-- ---------------------------------------------- Tabel 26: DINE_IN
CREATE TABLE DINE_IN (
    id_pesanan             CHAR(6)          NOT NULL,
    jumlah_tamu            SMALLINT         NOT NULL,
    id_cabang              CHAR(4)          NOT NULL,
    no_meja                SMALLINT         NOT NULL,
    id_reservasi           CHAR(6)          UNIQUE,
    PRIMARY KEY (id_pesanan),
    FOREIGN KEY (id_pesanan) REFERENCES PESANAN(id_pesanan) ON DELETE CASCADE,
    FOREIGN KEY (id_cabang, no_meja) REFERENCES MEJA(id_cabang, no_meja) ON DELETE RESTRICT,
    FOREIGN KEY (id_reservasi) REFERENCES RESERVASI(id_reservasi) ON DELETE SET NULL,
    CONSTRAINT chk_dinein_tamu CHECK (jumlah_tamu > 0)
);

-- ---------------------------------------------- Tabel 27: TAKEAWAY
CREATE TABLE TAKEAWAY (
    id_pesanan             CHAR(6)          NOT NULL,
    waktu_ambil            TIMESTAMP        NOT NULL,
    PRIMARY KEY (id_pesanan),
    FOREIGN KEY (id_pesanan) REFERENCES PESANAN(id_pesanan) ON DELETE CASCADE
);

-- ---------------------------------------------- Tabel 28: DELIVERY
CREATE TABLE DELIVERY (
    id_pesanan             CHAR(6)          NOT NULL,
    ongkir                 NUMERIC(12,2)    NOT NULL DEFAULT 0,
    estimasi_tiba          TIMESTAMP,
    id_kurir               CHAR(5)          NOT NULL,
    id_pelanggan           CHAR(5)          NOT NULL,
    label                  VARCHAR(20)      NOT NULL,
    waktu_berangkat        TIMESTAMP,
    waktu_tiba             TIMESTAMP,
    PRIMARY KEY (id_pesanan),
    FOREIGN KEY (id_pesanan) REFERENCES PESANAN(id_pesanan) ON DELETE CASCADE,
    FOREIGN KEY (id_kurir)   REFERENCES KURIR(id_pegawai)   ON DELETE RESTRICT,
    FOREIGN KEY (id_pelanggan, label) REFERENCES ALAMAT(id_pelanggan, label) ON DELETE RESTRICT,
    CONSTRAINT chk_delivery_ongkir CHECK (ongkir >= 0),
    CONSTRAINT chk_delivery_waktu  CHECK (waktu_tiba IS NULL OR waktu_berangkat IS NULL OR waktu_tiba >= waktu_berangkat)
);

-- ---------------------------------------------- Tabel 29: DETAIL_PESANAN
CREATE TABLE DETAIL_PESANAN (
    id_pesanan             CHAR(6)          NOT NULL,
    no_item                SMALLINT         NOT NULL,
    id_menu                CHAR(5)          NOT NULL,
    jumlah                 SMALLINT         NOT NULL,
    ukuran                 VARCHAR(3)       NOT NULL DEFAULT 'STD',
    harga_satuan           NUMERIC(12,2)    NOT NULL,
    catatan                VARCHAR(255),
    PRIMARY KEY (id_pesanan, no_item),
    FOREIGN KEY (id_pesanan) REFERENCES PESANAN(id_pesanan) ON DELETE CASCADE,
    FOREIGN KEY (id_menu)    REFERENCES MENU(id_menu)       ON DELETE RESTRICT,
    CONSTRAINT chk_detail_item   CHECK (no_item > 0),
    CONSTRAINT chk_detail_jumlah CHECK (jumlah > 0),
    CONSTRAINT chk_detail_harga  CHECK (harga_satuan >= 0),
    CONSTRAINT chk_detail_ukuran CHECK (ukuran IN ('S','M','L','STD'))
);

-- ---------------------------------------------- Tabel 30: PEMBAYARAN
CREATE TABLE PEMBAYARAN (
    id_pesanan             CHAR(6)          NOT NULL,
    no_bayar               SMALLINT         NOT NULL,
    waktu_bayar            TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    metode                 VARCHAR(10)      NOT NULL,
    nominal                NUMERIC(12,2)    NOT NULL,
    status                 VARCHAR(10)      NOT NULL DEFAULT 'Lunas',
    PRIMARY KEY (id_pesanan, no_bayar),
    FOREIGN KEY (id_pesanan) REFERENCES PESANAN(id_pesanan) ON DELETE CASCADE,
    CONSTRAINT chk_bayar_nomor   CHECK (no_bayar > 0),
    CONSTRAINT chk_bayar_nominal CHECK (nominal > 0),
    CONSTRAINT chk_bayar_metode  CHECK (metode IN ('Tunai','Kartu','QRIS','Transfer')),
    CONSTRAINT chk_bayar_status  CHECK (status IN ('Lunas','Pending','Gagal'))
);

-- ---------------------------------------------- Tabel 31: PENYIAPAN
CREATE TABLE PENYIAPAN (
    id_pesanan             CHAR(6)          NOT NULL,
    id_pegawai             CHAR(5)          NOT NULL,
    waktu_mulai            TIMESTAMP,
    waktu_selesai          TIMESTAMP,
    PRIMARY KEY (id_pesanan, id_pegawai),
    FOREIGN KEY (id_pesanan) REFERENCES PESANAN(id_pesanan) ON DELETE CASCADE,
    FOREIGN KEY (id_pegawai) REFERENCES KOKI(id_pegawai)    ON DELETE RESTRICT,
    CONSTRAINT chk_siap_waktu CHECK (waktu_selesai IS NULL OR waktu_mulai IS NULL OR waktu_selesai >= waktu_mulai)
);

-- ------------------------------------------------- Penutup relasi 1:1
-- Ditambahkan setelah MANAJER terbentuk, karena CABANG dibuat lebih dulu.
-- UNIQUE pada id_manajer itulah yang menjadikan relasinya satu ke satu;
-- foreign key saja hanya menjamin satu ke banyak.
ALTER TABLE CABANG ADD COLUMN id_manajer CHAR(5);
ALTER TABLE CABANG ADD CONSTRAINT fk_cabang_manajer
    FOREIGN KEY (id_manajer) REFERENCES MANAJER(id_pegawai) ON DELETE SET NULL;
ALTER TABLE CABANG ADD CONSTRAINT uq_cabang_manajer UNIQUE (id_manajer);

-- ============ BAGIAN 2: TABEL TAMBAHAN FASE 5 (AKUN_PENGGUNA) ========
--
-- Tabel ke-32. Rancangan 31 tabel dari Fase 3 sengaja tidak diubah
-- sama sekali, sehingga laporan Fase 2 dan Fase 3 tetap sahih.
-- Relasi PEGAWAI–AKUN_PENGGUNA adalah satu ke satu, ditegakkan dengan
-- UNIQUE pada id_pegawai, dengan pola yang sama seperti CABANG–MANAJER.
-- Kata sandi disimpan sebagai hash bcrypt, bukan teks terbuka.

CREATE TABLE AKUN_PENGGUNA (
    username               VARCHAR(30)  NOT NULL,
    id_pegawai             CHAR(5)      NOT NULL,
    kata_sandi             VARCHAR(255) NOT NULL,
    status_aktif           BOOLEAN      NOT NULL DEFAULT TRUE,
    terakhir_masuk         TIMESTAMP,
    PRIMARY KEY (username),
    FOREIGN KEY (id_pegawai) REFERENCES PEGAWAI(id_pegawai) ON DELETE CASCADE,
    CONSTRAINT uq_akun_pegawai   UNIQUE (id_pegawai),
    CONSTRAINT chk_akun_username CHECK (username ~ '^[a-z0-9_.]{3,30}$')
);

CREATE INDEX idx_akun_pegawai ON AKUN_PENGGUNA (id_pegawai);

-- ===================== BAGIAN 3: INDEKS PENUNJANG =====================

CREATE INDEX idx_pesanan_waktu    ON PESANAN (waktu_pesan);
CREATE INDEX idx_pesanan_status   ON PESANAN (status);
CREATE INDEX idx_pesanan_cabang   ON PESANAN (id_cabang);
CREATE INDEX idx_detail_menu      ON DETAIL_PESANAN (id_menu);
CREATE INDEX idx_harga_periode    ON RIWAYAT_HARGA (tgl_mulai, tgl_selesai);
CREATE INDEX idx_pegawai_cabang   ON PEGAWAI (id_cabang);
CREATE INDEX idx_delivery_kurir   ON DELIVERY (id_kurir);
CREATE INDEX idx_stok_bahan       ON STOK (id_bahan);

-- ================= BAGIAN 4: DATA CONTOH =============================

-- ---------------------------------------------------------------- 1. CABANG
INSERT INTO CABANG (id_cabang, nama_cabang, jalan, kota, kode_pos, no_telp, jam_buka, jam_tutup) VALUES
('CB01','PizzaNova Bogor Kota','Jl. Pajajaran No. 12','Bogor','16143','02518311001','10:00','22:00'),
('CB02','PizzaNova Dramaga','Jl. Raya Dramaga No. 8','Bogor','16680','02518622002','10:00','22:00'),
('CB03','PizzaNova Depok','Jl. Margonda Raya No. 45','Depok','16424','02177881003','10:00','23:00'),
('CB04','PizzaNova Cibubur','Jl. Alternatif Cibubur No. 9','Depok','16454','02184591004','10:00','23:00'),
('CB05','PizzaNova Kemang','Jl. Kemang Raya No. 21','Jakarta Selatan','12730','02171901005','11:00','23:00');

-- ------------------------------------------------- 2. PEGAWAI (manajer dulu)
INSERT INTO PEGAWAI (id_pegawai, nama, no_hp, tgl_masuk, gaji_pokok, jabatan, id_cabang, id_atasan) VALUES
('PG001','Rina Hapsari','081210000001','2023-02-01',9500000,'Manajer','CB01',NULL),
('PG002','Dimas Ardiansyah','081210000002','2023-03-15',9200000,'Manajer','CB02',NULL),
('PG003','Siti Nurhaliza','081210000003','2023-05-02',9300000,'Manajer','CB03',NULL),
('PG004','Bayu Pratama','081210000004','2024-01-08',9000000,'Manajer','CB04',NULL),
('PG005','Laras Wulandari','081210000005','2024-04-22',9400000,'Manajer','CB05',NULL);

INSERT INTO PEGAWAI (id_pegawai, nama, no_hp, tgl_masuk, gaji_pokok, jabatan, id_cabang, id_atasan) VALUES
('PG006','Andi Saputra','081220000006','2024-02-01',4500000,'Kasir','CB01','PG001'),
('PG007','Maya Kusuma','081220000007','2024-02-12',4500000,'Kasir','CB02','PG002'),
('PG008','Rizky Ramadhan','081220000008','2024-06-03',4600000,'Kasir','CB03','PG003'),
('PG009','Nadia Permata','081220000009','2025-01-20',4400000,'Kasir','CB04','PG004'),
('PG010','Fajar Nugroho','081220000010','2025-02-17',4700000,'Kasir','CB05','PG005'),
('PG011','Agus Firmansyah','081230000011','2023-04-10',6200000,'Koki','CB01','PG001'),
('PG012','Dewi Anggraini','081230000012','2023-07-19',5800000,'Koki','CB02','PG002'),
('PG013','Hendra Gunawan','081230000013','2024-03-05',6000000,'Koki','CB03','PG003'),
('PG014','Putri Maharani','081230000014','2024-09-11',5600000,'Koki','CB04','PG004'),
('PG015','Yoga Prasetyo','081230000015','2025-03-01',5700000,'Koki','CB05','PG005'),
('PG016','Budi Santoso','081240000016','2024-05-06',4200000,'Kurir','CB01','PG001'),
('PG017','Eka Wijaya','081240000017','2024-08-14',4200000,'Kurir','CB02','PG002'),
('PG018','Galih Pamungkas','081240000018','2025-01-09',4300000,'Kurir','CB03','PG003'),
('PG019','Intan Safitri','081240000019','2025-04-02',4100000,'Kurir','CB04','PG004'),
('PG020','Reza Mahendra','081240000020','2025-06-23',4300000,'Kurir','CB05','PG005');

-- -------------------------------------------------------- 3. SUBCLASS PEGAWAI
INSERT INTO MANAJER (id_pegawai, tunjangan_jabatan) VALUES
('PG001',2500000),('PG002',2400000),('PG003',2450000),('PG004',2300000),('PG005',2400000);

INSERT INTO KASIR (id_pegawai, no_counter) VALUES
('PG006',1),('PG007',1),('PG008',2),('PG009',1),('PG010',2);

INSERT INTO KOKI (id_pegawai, spesialisasi, level) VALUES
('PG011','Pizza oven','Head'),
('PG012','Pizza oven','Senior'),
('PG013','Pasta dan appetizer','Senior'),
('PG014','Dessert','Junior'),
('PG015','Pizza oven','Junior');

INSERT INTO KURIR (id_pegawai, no_sim, plat_kendaraan) VALUES
('PG016','SIM1240000016','F 1234 AB'),
('PG017','SIM1240000017','F 2345 CD'),
('PG018','SIM1240000018','B 3456 EF'),
('PG019','SIM1240000019','B 4567 GH'),
('PG020','SIM1240000020','B 5678 IJ');

-- Relasi 1:1 MEMIMPIN diisi setelah tabel MANAJER terbentuk.
UPDATE CABANG SET id_manajer = 'PG001' WHERE id_cabang = 'CB01';
UPDATE CABANG SET id_manajer = 'PG002' WHERE id_cabang = 'CB02';
UPDATE CABANG SET id_manajer = 'PG003' WHERE id_cabang = 'CB03';
UPDATE CABANG SET id_manajer = 'PG004' WHERE id_cabang = 'CB04';
UPDATE CABANG SET id_manajer = 'PG005' WHERE id_cabang = 'CB05';

-- -------------------------------------------------------- 4. JADWAL_SHIFT
INSERT INTO JADWAL_SHIFT (id_pegawai, tanggal, jam_mulai, jam_selesai, status_hadir) VALUES
('PG006','2026-11-03','10:00','18:00','Hadir'),
('PG006','2026-11-04','10:00','18:00','Hadir'),
('PG011','2026-11-03','09:00','17:00','Hadir'),
('PG011','2026-11-04','09:00','17:00','Izin'),
('PG016','2026-11-03','11:00','19:00','Hadir'),
('PG016','2026-11-05','11:00','19:00','Terjadwal');

-- -------------------------------------------------------------- 5. MEJA
INSERT INTO MEJA (id_cabang, no_meja, kapasitas, area, status) VALUES
('CB01',1,2,'Indoor','Kosong'),
('CB01',2,4,'Indoor','Kosong'),
('CB01',3,4,'Outdoor','Kosong'),
('CB01',4,6,'Indoor','Kosong'),
('CB01',5,8,'Outdoor','Kosong'),
('CB02',1,2,'Indoor','Kosong'),
('CB02',2,4,'Indoor','Kosong'),
('CB02',3,6,'Outdoor','Kosong'),
('CB03',1,4,'Indoor','Kosong'),
('CB03',2,6,'Indoor','Kosong');

-- --------------------------------------------------------- 6. PELANGGAN
INSERT INTO PELANGGAN (id_pelanggan, nama, no_hp, email, poin_loyalti, tgl_daftar) VALUES
('PL001','Rina Oktaviani','081311100001','rina.okta@example.com',120,'2025-08-14'),
('PL002','Dimas Kurniawan','081311100002','dimas.kurnia@example.com',80,'2025-09-02'),
('PL003','Salsabila Putri','081311100003','salsa.putri@example.com',45,'2025-11-19'),
('PL004','Arif Setiawan','081311100004',NULL,230,'2024-12-05'),
('PL005','Tiara Mahendra','081311100005','tiara.m@example.com',15,'2026-02-27'),
('PL006','Bagas Nurrahman','081311100006','bagas.nur@example.com',0,'2026-10-11'),
('PL007','Citra Amelia','081311100007','citra.amelia@example.com',65,'2026-01-30'),
('PL008','Hafiz Maulana','081311100008',NULL,10,'2026-09-08');

-- ------------------------------------------------------------ 7. ALAMAT
INSERT INTO ALAMAT (id_pelanggan, label, alamat_lengkap, kota, catatan, latitude, longitude) VALUES
('PL001','Rumah','Jl. Achmad Adnawijaya No. 30','Bogor','Pagar hitam, sebelah warung',-6.57510000,106.80120000),
('PL001','Kantor','Jl. Raya Pajajaran No. 88 Lt. 3','Bogor','Titipkan ke resepsionis',-6.59340000,106.80550000),
('PL002','Rumah','Jl. Babakan Raya No. 14','Bogor','Kos pintu nomor 5',-6.55890000,106.72770000),
('PL003','Rumah','Jl. Margonda Raya No. 120','Depok','Apartemen tower B unit 712',-6.37280000,106.83170000),
('PL004','Rumah','Jl. Kemang Selatan VIII No. 4','Jakarta Selatan',NULL,-6.26640000,106.81330000),
('PL007','Rumah','Jl. Alternatif Cibubur No. 77','Depok','Perumahan Citra Indah blok C',-6.38210000,106.89440000);

-- --------------------------------------------------------- 8. RESERVASI
INSERT INTO RESERVASI (id_reservasi, waktu_mulai, waktu_selesai, jumlah_tamu, status, id_pelanggan) VALUES
('RS0001','2026-11-03 18:00','2026-11-03 20:00',4,'Hadir','PL001'),
('RS0002','2026-11-05 19:00','2026-11-05 21:00',6,'Hadir','PL004'),
('RS0003','2026-11-08 12:00','2026-11-08 14:00',2,'Batal','PL002'),
('RS0004','2026-11-12 18:30','2026-11-12 20:30',8,'Terjadwal','PL003'),
('RS0005','2026-11-15 17:00','2026-11-15 19:00',4,'Terjadwal','PL007');

-- --------------------------------------------------- 9. RESERVASI_MEJA
INSERT INTO RESERVASI_MEJA (id_reservasi, id_cabang, no_meja) VALUES
('RS0001','CB01',2),
('RS0002','CB01',4),
('RS0002','CB01',5),
('RS0003','CB02',1),
('RS0004','CB01',5),
('RS0005','CB03',2);

-- -------------------------------------------------------------- 10. MENU
INSERT INTO MENU (id_menu, nama_menu, deskripsi, kategori, status_aktif) VALUES
('MN001','Pizza Margherita','Saus tomat, keju mozzarella, daun basil','Pizza',TRUE),
('MN002','Pizza Rendang','Topping rendang sapi khas Indonesia','Pizza',TRUE),
('MN003','Pizza Tuna Melt','Tuna, bawang bombay, keju mozzarella','Pizza',TRUE),
('MN004','Pizza Veggie Garden','Paprika, jamur, zaitun, tanpa daging','Pizza',TRUE),
('MN005','Pizza Meat Lovers','Sapi asap, sosis, dan ayam panggang','Pizza',FALSE),
('MN006','Es Teh Manis','Teh seduh dingin','Minuman',TRUE),
('MN007','Lemon Squash','Perasan lemon dengan soda','Minuman',TRUE),
('MN008','Hot Cappuccino','Espresso dengan susu steam','Minuman',TRUE),
('MN009','Air Mineral','Air mineral kemasan','Minuman',TRUE),
('MN010','Paket Hemat Berdua','Dua pizza ukuran M dan dua minuman','Paket',TRUE),
('MN011','Paket Keluarga','Dua pizza ukuran L dan empat minuman','Paket',TRUE),
('MN012','Paket Sahabat','Satu pizza ukuran L dan dua minuman','Paket',TRUE);

-- ------------------------------------------------- 11. SUBCLASS MENU
INSERT INTO PIZZA (id_menu, jenis_crust, is_vegetarian) VALUES
('MN001','Thin',TRUE),
('MN002','Pan',FALSE),
('MN003','Thin',FALSE),
('MN004','Thin',TRUE),
('MN005','Stuffed',FALSE);

INSERT INTO MINUMAN (id_menu, volume_ml, penyajian) VALUES
('MN006',350,'Dingin'),
('MN007',400,'Dingin'),
('MN008',250,'Panas'),
('MN009',600,'Dingin');

INSERT INTO PAKET (id_menu, tgl_awal_promo, tgl_akhir_promo) VALUES
('MN010','2026-10-01','2026-12-31'),
('MN011','2026-11-01','2026-12-31'),
('MN012','2026-11-01','2027-01-31');

-- -------------------------------------------------------- 12. PAKET_ITEM
INSERT INTO PAKET_ITEM (id_paket, id_menu, jumlah) VALUES
('MN010','MN001',2),
('MN010','MN006',2),
('MN011','MN002',2),
('MN011','MN006',4),
('MN012','MN003',1),
('MN012','MN007',2);

-- ----------------------------------------------------- 13. RIWAYAT_HARGA
INSERT INTO RIWAYAT_HARGA (id_menu, tgl_mulai, ukuran, tgl_selesai, harga) VALUES
('MN001','2026-01-01','S','2026-06-30',55000),
('MN001','2026-07-01','S',NULL,60000),
('MN001','2026-07-01','M',NULL,85000),
('MN001','2026-07-01','L',NULL,110000),
('MN002','2026-01-01','M','2026-06-30',90000),
('MN002','2026-07-01','M',NULL,95000),
('MN002','2026-07-01','L',NULL,125000),
('MN003','2026-07-01','M',NULL,92000),
('MN003','2026-07-01','L',NULL,120000),
('MN004','2026-07-01','M',NULL,88000),
('MN005','2026-07-01','L',NULL,135000),
('MN006','2026-01-01','STD',NULL,8000),
('MN007','2026-01-01','STD',NULL,18000),
('MN008','2026-01-01','STD',NULL,25000),
('MN009','2026-01-01','STD',NULL,6000),
('MN010','2026-10-01','STD',NULL,165000),
('MN011','2026-11-01','STD',NULL,260000),
('MN012','2026-11-01','STD',NULL,150000);

-- ------------------------------------------------------------- 14. BAHAN
INSERT INTO BAHAN (id_bahan, nama_bahan, satuan, kategori) VALUES
('BH001','Adonan pizza','pcs','Dasar'),
('BH002','Keju mozzarella','kg','Dairy'),
('BH003','Saus tomat','liter','Saus'),
('BH004','Daun basil','gram','Rempah'),
('BH005','Rendang sapi','kg','Protein'),
('BH006','Tuna kaleng','kg','Protein'),
('BH007','Paprika','kg','Sayuran'),
('BH008','Jamur champignon','kg','Sayuran'),
('BH009','Teh celup','box','Minuman'),
('BH010','Lemon','kg','Buah');

-- -------------------------------------------------------------- 15. RESEP
INSERT INTO RESEP (id_menu, id_bahan, takaran) VALUES
('MN001','BH001',1.00),
('MN001','BH002',0.20),
('MN001','BH003',0.15),
('MN001','BH004',10.00),
('MN002','BH001',1.00),
('MN002','BH002',0.25),
('MN002','BH005',0.30),
('MN003','BH001',1.00),
('MN003','BH002',0.20),
('MN003','BH006',0.25),
('MN004','BH001',1.00),
('MN004','BH007',0.15),
('MN004','BH008',0.15),
('MN006','BH009',1.00),
('MN007','BH010',0.10);

-- --------------------------------------------------------------- 16. STOK
INSERT INTO STOK (id_cabang, id_bahan, jumlah_stok, stok_minimum) VALUES
('CB01','BH001',120.00,50.00),
('CB01','BH002',8.50,10.00),
('CB01','BH003',15.00,8.00),
('CB01','BH005',4.00,5.00),
('CB01','BH009',12.00,4.00),
('CB02','BH001',75.00,50.00),
('CB02','BH002',11.00,10.00),
('CB02','BH006',2.50,3.00),
('CB03','BH001',90.00,50.00),
('CB03','BH002',14.00,10.00);

-- ----------------------------------------------------------- 17. SUPPLIER
INSERT INTO SUPPLIER (id_supplier, nama_supplier, no_telp, alamat) VALUES
('SP001','CV Boga Sejahtera','02518111201','Jl. Sholeh Iskandar No. 5, Bogor'),
('SP002','PT Dairy Nusantara','02177551202','Jl. Raya Bogor KM 32, Depok'),
('SP003','UD Tani Makmur','02518111203','Jl. Raya Ciapus No. 17, Bogor'),
('SP004','PT Protein Prima','02129881204','Jl. TB Simatupang No. 9, Jakarta Selatan'),
('SP005','CV Segar Alami','02518111205','Jl. Baranangsiang No. 22, Bogor');

-- ---------------------------------------------------------- 18. PENAWARAN
INSERT INTO PENAWARAN (id_supplier, id_bahan, harga_penawaran) VALUES
('SP001','BH001',7000),
('SP001','BH003',28000),
('SP002','BH002',135000),
('SP002','BH009',22000),
('SP003','BH007',32000),
('SP003','BH008',45000),
('SP004','BH005',180000),
('SP004','BH006',95000),
('SP005','BH010',25000);

-- ---------------------------------------------------------- 19. PEMBELIAN
INSERT INTO PEMBELIAN (id_cabang, id_supplier, id_bahan, tgl_beli, jumlah, total_biaya) VALUES
('CB01','SP001','BH001','2026-11-02',200.00,1400000),
('CB01','SP002','BH002','2026-11-02',20.00,2700000),
('CB01','SP004','BH005','2026-11-04',10.00,1800000),
('CB02','SP001','BH001','2026-11-03',150.00,1050000),
('CB02','SP002','BH002','2026-11-03',15.00,2025000),
('CB03','SP003','BH007','2026-11-05',8.00,256000);

-- ------------------------------------------------------------ 20. PESANAN
INSERT INTO PESANAN (id_pesanan, waktu_pesan, status, catatan, tipe_pesanan, id_cabang, id_pelanggan, id_kasir) VALUES
('PS0001','2026-11-03 19:05','Selesai','Tanpa basil','Dine-in','CB01','PL001','PG006'),
('PS0002','2026-11-03 19:20','Selesai',NULL,'Takeaway','CB01',NULL,'PG006'),
('PS0003','2026-11-04 12:10','Selesai','Jangan pedas','Delivery','CB01','PL002','PG006'),
('PS0004','2026-11-05 19:30','Selesai',NULL,'Dine-in','CB01','PL004','PG006'),
('PS0005','2026-11-06 13:45','Selesai',NULL,'Delivery','CB01','PL001','PG006'),
('PS0006','2026-11-07 18:15','Selesai','Potong 8 bagian','Takeaway','CB02',NULL,'PG007'),
('PS0007','2026-11-08 12:30','Dibatalkan','Pelanggan membatalkan','Dine-in','CB02','PL002','PG007'),
('PS0008','2026-11-09 19:40','Selesai',NULL,'Delivery','CB03','PL003','PG008'),
('PS0009','2026-11-10 11:50','Selesai',NULL,'Takeaway','CB03',NULL,'PG008'),
('PS0010','2026-11-11 18:05','Siap',NULL,'Dine-in','CB01','PL007','PG006'),
('PS0011','2026-11-12 19:15','Diproses','Pakai crust tipis','Delivery','CB04','PL007','PG009'),
('PS0012','2026-11-13 20:00','Diterima',NULL,'Takeaway','CB05',NULL,'PG010');

-- ------------------------------------------------------------ 21. DINE_IN
INSERT INTO DINE_IN (id_pesanan, jumlah_tamu, id_cabang, no_meja, id_reservasi) VALUES
('PS0001',4,'CB01',2,'RS0001'),
('PS0004',6,'CB01',4,'RS0002'),
('PS0007',2,'CB02',1,'RS0003'),
('PS0010',3,'CB01',3,NULL);

-- ---------------------------------------------------------- 22. TAKEAWAY
INSERT INTO TAKEAWAY (id_pesanan, waktu_ambil) VALUES
('PS0002','2026-11-03 19:45'),
('PS0006','2026-11-07 18:40'),
('PS0009','2026-11-10 12:15'),
('PS0012','2026-11-13 20:30');

-- ---------------------------------------------------------- 23. DELIVERY
INSERT INTO DELIVERY (id_pesanan, ongkir, estimasi_tiba, id_kurir, id_pelanggan, label, waktu_berangkat, waktu_tiba) VALUES
('PS0003',12000,'2026-11-04 12:45','PG016','PL002','Rumah','2026-11-04 12:25','2026-11-04 12:48'),
('PS0005',10000,'2026-11-06 14:15','PG016','PL001','Rumah','2026-11-06 13:58','2026-11-06 14:21'),
('PS0008',15000,'2026-11-09 20:15','PG018','PL003','Rumah','2026-11-09 19:55','2026-11-09 20:19'),
('PS0011',13000,'2026-11-12 19:55','PG019','PL007','Rumah','2026-11-12 19:32',NULL);

-- --------------------------------------------------- 24. DETAIL_PESANAN
INSERT INTO DETAIL_PESANAN (id_pesanan, no_item, id_menu, jumlah, ukuran, harga_satuan, catatan) VALUES
('PS0001',1,'MN002',2,'L',125000,'Tanpa basil'),
('PS0001',2,'MN006',4,'STD',8000,NULL),
('PS0002',1,'MN001',1,'M',85000,NULL),
('PS0002',2,'MN009',2,'STD',6000,NULL),
('PS0003',1,'MN002',1,'M',95000,'Jangan pedas'),
('PS0003',2,'MN007',2,'STD',18000,NULL),
('PS0004',1,'MN011',1,'STD',260000,NULL),
('PS0004',2,'MN008',2,'STD',25000,NULL),
('PS0005',1,'MN003',1,'L',120000,NULL),
('PS0005',2,'MN006',2,'STD',8000,NULL),
('PS0006',1,'MN001',2,'M',85000,'Potong 8 bagian'),
('PS0007',1,'MN004',1,'M',88000,NULL),
('PS0008',1,'MN010',1,'STD',165000,NULL),
('PS0008',2,'MN009',3,'STD',6000,NULL),
('PS0009',1,'MN002',1,'L',125000,NULL),
('PS0010',1,'MN012',1,'STD',150000,NULL),
('PS0010',2,'MN006',3,'STD',8000,NULL),
('PS0011',1,'MN003',1,'M',92000,'Crust tipis'),
('PS0011',2,'MN007',1,'STD',18000,NULL),
('PS0012',1,'MN001',1,'S',60000,NULL);

-- ------------------------------------------------------- 25. PEMBAYARAN
INSERT INTO PEMBAYARAN (id_pesanan, no_bayar, waktu_bayar, metode, nominal, status) VALUES
('PS0001',1,'2026-11-03 20:05','QRIS',182000,'Lunas'),
('PS0001',2,'2026-11-03 20:06','Tunai',100000,'Lunas'),
('PS0002',1,'2026-11-03 19:25','Tunai',97000,'Lunas'),
('PS0003',1,'2026-11-04 12:12','Transfer',143000,'Lunas'),
('PS0004',1,'2026-11-05 21:00','Kartu',310000,'Lunas'),
('PS0005',1,'2026-11-06 13:50','QRIS',146000,'Lunas'),
('PS0006',1,'2026-11-07 18:20','Tunai',170000,'Lunas'),
('PS0008',1,'2026-11-09 19:45','QRIS',198000,'Lunas'),
('PS0009',1,'2026-11-10 11:55','Kartu',125000,'Lunas'),
('PS0011',1,'2026-11-12 19:18','Transfer',123000,'Pending');

-- -------------------------------------------------------- 26. PENYIAPAN
INSERT INTO PENYIAPAN (id_pesanan, id_pegawai, waktu_mulai, waktu_selesai) VALUES
('PS0001','PG011','2026-11-03 19:07','2026-11-03 19:28'),
('PS0002','PG011','2026-11-03 19:22','2026-11-03 19:40'),
('PS0003','PG011','2026-11-04 12:12','2026-11-04 12:24'),
('PS0004','PG011','2026-11-05 19:32','2026-11-05 19:58'),
('PS0005','PG011','2026-11-06 13:47','2026-11-06 13:56'),
('PS0006','PG012','2026-11-07 18:17','2026-11-07 18:35'),
('PS0008','PG013','2026-11-09 19:42','2026-11-09 19:53'),
('PS0010','PG011','2026-11-11 18:07','2026-11-11 18:26'),
('PS0011','PG014','2026-11-12 19:17',NULL);

-- ============== BAGIAN 5: AKUN PENGGUNA APLIKASI (FASE 5) ==============
--
-- Satu akun untuk setiap pegawai. Kata sandi seluruh akun contoh adalah
-- "pizzanova", disimpan dalam bentuk hash bcrypt sehingga tidak terbaca
-- langsung dari basis data.
--
-- Contoh akun untuk demonstrasi:
--   rina  / pizzanova   Manajer  cabang CB01
--   andi  / pizzanova   Kasir    cabang CB01
--   agus  / pizzanova   Koki     cabang CB01
--   budi  / pizzanova   Kurir    cabang CB01

INSERT INTO AKUN_PENGGUNA (username, id_pegawai, kata_sandi, status_aktif) VALUES
('rina','PG001','$2y$10$DkKsXK4yknRckYsTBGikQeOIcpFm.Rz76rDbjsFdKLV8zmw7YSh/G',TRUE),
('dimas','PG002','$2y$10$gYM1JCPF7bSWjWBimUffj.vjLgnLcPf/CTPrIXbFfnK7hahNuzeGi',TRUE),
('siti','PG003','$2y$10$rCd7heatlsdV7LbJqtljLO36IEhOZiMEAwD9dOnb3QSq/k/qyW6SG',TRUE),
('bayu','PG004','$2y$10$S6unlNBw5ThnSq3KfssKV.YDM623X/5.s.OxvaGUUvPJ7v6jrW.2K',TRUE),
('laras','PG005','$2y$10$5OJPFqYBbcSxDHXn32woBuVnsP5KganbdGZIQ27K1O3et0D639qhG',TRUE),
('andi','PG006','$2y$10$fcq8C1GdMTU6Vu5KdcGFX.z1sg.nxFaMekxsH9wXkflzoOuzfDVfO',TRUE),
('maya','PG007','$2y$10$c7w6vgVaKe59wBu4ce3dZe.ywKcMCmzmVGSNPBdDZvLXm19noCh36',TRUE),
('rizky','PG008','$2y$10$uYmHE0Wc3mGfH8dkNBvQSOKNVjWUmKOpmeV5y8ewtyGT4EhdTaMJW',TRUE),
('nadia','PG009','$2y$10$f2EQ57jKaQc/ldvxqPGDxeaqbaZpnTcKIxNWZbt53uwN.VJq/TV4G',TRUE),
('fajar','PG010','$2y$10$OQdAmZt2/FU64isN..a0Ouhb1MnAw31FeCMhjei71mbpHDb57J1ri',TRUE),
('agus','PG011','$2y$10$Zky2ZPnvwjWSUn5SN3M93OHtiMbCVBXZ7bSwsPqTOWiuvPEXxzjwG',TRUE),
('dewi','PG012','$2y$10$6HlxuzBfb2hY5CU.7Cew9uzj..0/EHM6Hny3QCsAwxxsxoo5HyV0i',TRUE),
('hendra','PG013','$2y$10$dPnSx1Rqo0bCXkZcVC8JMuU3WGt.lbBxFMDe.3E9AEkBUXtluA3jS',TRUE),
('putri','PG014','$2y$10$Mz1L.wSzk8ocH3CA/E/il.EpfTSi.X6f7cqP6QI2mSdC1WnUXyNIG',TRUE),
('yoga','PG015','$2y$10$hqZvWOddn5EpvblwS9vqzeLzjvXcgWD05J4BmEYmUdiVok94lzKf6',TRUE),
('budi','PG016','$2y$10$yHlMe7P1POtoN4wfN02jUON.bqD7B2NZF171pZWGBHV4wPkWBLs72',TRUE),
('eka','PG017','$2y$10$Z.PNJGmstsfrFQg6MfDlJu8YQZIGR/paSLHstUWts6U5Uu8md1hf2',TRUE),
('galih','PG018','$2y$10$U4ZL0NFnKKOHh0J851fFQej2kHlxKc6VsYXakRWfES0dwWFPBuy1S',TRUE),
('intan','PG019','$2y$10$j9ASDm2Nj29nIDYP0702mO1jpZCKDs9lGagxmm/LT4aWsJnxj5viG',TRUE),
('reza','PG020','$2y$10$9ZrIrQysGPlrEzO.d6DOducD4jK4KHAbCx5QMln3F6ARWhKgW0GiS',TRUE);

-- ========== BAGIAN 6: PELENGKAP DATA (FASE 5) ==========================
--
-- Menambah baris pada lima tabel yang semula berisi kurang dari lima baris,
-- yaitu MINUMAN, PAKET, DINE_IN, TAKEAWAY, dan DELIVERY, supaya setiap tabel
-- memenuhi ketentuan minimal lima baris data contoh.

-- Menu baru: satu minuman dan dua paket
INSERT INTO MENU (id_menu, nama_menu, deskripsi, kategori, status_aktif) VALUES
('MN013','Lemon Tea Segar','Teh lemon dingin dengan irisan lemon asli','Minuman',TRUE),
('MN014','Paket Hemat Berdua','Satu pizza ukuran M dan dua minuman','Paket',TRUE),
('MN015','Paket Keluarga Besar','Dua pizza ukuran L dan empat minuman','Paket',TRUE);

INSERT INTO MINUMAN (id_menu, volume_ml, penyajian) VALUES
('MN013',450,'Dingin');

INSERT INTO PAKET (id_menu, tgl_awal_promo, tgl_akhir_promo) VALUES
('MN014','2026-12-01','2027-02-28'),
('MN015','2026-12-01','2027-02-28');

INSERT INTO PAKET_ITEM (id_paket, id_menu, jumlah) VALUES
('MN014','MN001',1),
('MN014','MN013',2),
('MN015','MN002',2),
('MN015','MN013',4);

INSERT INTO RIWAYAT_HARGA (id_menu, tgl_mulai, ukuran, tgl_selesai, harga) VALUES
('MN013','2026-01-01','STD',NULL,9000),
('MN014','2026-12-01','STD',NULL,115000),
('MN015','2026-12-01','STD',NULL,265000);

-- Pesanan baru: satu untuk setiap kanal, supaya ketiga subclass terisi
INSERT INTO PESANAN (id_pesanan, waktu_pesan, status, catatan, tipe_pesanan, id_cabang, id_pelanggan, id_kasir) VALUES
('PS0013','2026-12-14 18:20','Selesai','Meja dekat jendela','Dine-in','CB01','PL005','PG006'),
('PS0014','2026-12-15 12:40','Selesai',NULL,'Takeaway','CB02',NULL,'PG007'),
('PS0015','2026-12-16 19:10','Diantar','Titip di pos satpam','Delivery','CB01','PL003','PG006');

INSERT INTO DINE_IN (id_pesanan, jumlah_tamu, id_cabang, no_meja, id_reservasi) VALUES
('PS0013',2,'CB01',5,NULL);

INSERT INTO TAKEAWAY (id_pesanan, waktu_ambil) VALUES
('PS0014','2026-12-15 13:05');

INSERT INTO DELIVERY (id_pesanan, ongkir, estimasi_tiba, id_kurir, id_pelanggan, label, waktu_berangkat, waktu_tiba) VALUES
('PS0015',14000,'2026-12-16 19:45','PG016','PL003','Rumah','2026-12-16 19:28',NULL);

INSERT INTO DETAIL_PESANAN (id_pesanan, no_item, id_menu, jumlah, ukuran, harga_satuan, catatan) VALUES
('PS0013',1,'MN014',1,'STD',115000,NULL),
('PS0013',2,'MN013',1,'STD',9000,NULL),
('PS0014',1,'MN003',1,'M',95000,NULL),
('PS0014',2,'MN013',2,'STD',9000,NULL),
('PS0015',1,'MN015',1,'STD',265000,'Titip di pos satpam');

INSERT INTO PEMBAYARAN (id_pesanan, no_bayar, waktu_bayar, metode, nominal, status) VALUES
('PS0013',1,'2026-12-14 19:35','QRIS',124000,'Lunas'),
('PS0014',1,'2026-12-15 12:42','Tunai',113000,'Lunas');

INSERT INTO PENYIAPAN (id_pesanan, id_pegawai, waktu_mulai, waktu_selesai) VALUES
('PS0013','PG011','2026-12-14 18:24','2026-12-14 18:49'),
('PS0014','PG012','2026-12-15 12:44','2026-12-15 13:02'),
('PS0015','PG011','2026-12-16 19:13','2026-12-16 19:26');

SELECT c.id_cabang,
       c.nama_cabang,
       COALESCE(p.nama, '>>> BELUM ADA MANAJER') AS manajer
FROM CABANG c
LEFT JOIN PEGAWAI p ON p.id_pegawai = c.id_manajer
ORDER BY c.id_cabang;
