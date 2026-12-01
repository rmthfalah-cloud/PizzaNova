--
-- PostgreSQL database dump
--

\restrict Yaz8WZraWeQFq6XCvh3WvpuNqA0OBc1jkU8gsskw4A2faFwRsryG62caJ9AKq5K

-- Dumped from database version 16.15 (Ubuntu 16.15-0ubuntu0.24.04.1)
-- Dumped by pg_dump version 16.15 (Ubuntu 16.15-0ubuntu0.24.04.1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: alamat; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.alamat (
    id_pelanggan character(5) NOT NULL,
    label character varying(20) NOT NULL,
    alamat_lengkap character varying(255) NOT NULL,
    kota character varying(50) NOT NULL,
    catatan character varying(255),
    latitude numeric(10,8),
    longitude numeric(11,8)
);


--
-- Name: bahan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bahan (
    id_bahan character(5) NOT NULL,
    nama_bahan character varying(60) NOT NULL,
    satuan character varying(10) NOT NULL,
    kategori character varying(20)
);


--
-- Name: cabang; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cabang (
    id_cabang character(4) NOT NULL,
    nama_cabang character varying(50) NOT NULL,
    jalan character varying(100) NOT NULL,
    kota character varying(50) NOT NULL,
    kode_pos character(5),
    no_telp character varying(15) NOT NULL,
    jam_buka time without time zone NOT NULL,
    jam_tutup time without time zone NOT NULL,
    id_manajer character(5)
);


--
-- Name: delivery; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.delivery (
    id_pesanan character(6) NOT NULL,
    ongkir numeric(12,2) DEFAULT 0 NOT NULL,
    estimasi_tiba timestamp without time zone,
    id_kurir character(5) NOT NULL,
    id_pelanggan character(5) NOT NULL,
    label character varying(20) NOT NULL,
    waktu_berangkat timestamp without time zone,
    waktu_tiba timestamp without time zone,
    CONSTRAINT chk_delivery_ongkir CHECK ((ongkir >= (0)::numeric)),
    CONSTRAINT chk_delivery_waktu CHECK (((waktu_tiba IS NULL) OR (waktu_berangkat IS NULL) OR (waktu_tiba >= waktu_berangkat)))
);


--
-- Name: detail_pesanan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.detail_pesanan (
    id_pesanan character(6) NOT NULL,
    no_item smallint NOT NULL,
    id_menu character(5) NOT NULL,
    jumlah smallint NOT NULL,
    ukuran character varying(3) DEFAULT 'STD'::character varying NOT NULL,
    harga_satuan numeric(12,2) NOT NULL,
    catatan character varying(255),
    CONSTRAINT chk_detail_harga CHECK ((harga_satuan >= (0)::numeric)),
    CONSTRAINT chk_detail_item CHECK ((no_item > 0)),
    CONSTRAINT chk_detail_jumlah CHECK ((jumlah > 0)),
    CONSTRAINT chk_detail_ukuran CHECK (((ukuran)::text = ANY ((ARRAY['S'::character varying, 'M'::character varying, 'L'::character varying, 'STD'::character varying])::text[])))
);


--
-- Name: dine_in; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dine_in (
    id_pesanan character(6) NOT NULL,
    jumlah_tamu smallint NOT NULL,
    id_cabang character(4) NOT NULL,
    no_meja smallint NOT NULL,
    id_reservasi character(6),
    CONSTRAINT chk_dinein_tamu CHECK ((jumlah_tamu > 0))
);


--
-- Name: jadwal_shift; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.jadwal_shift (
    id_pegawai character(5) NOT NULL,
    tanggal date NOT NULL,
    jam_mulai time without time zone NOT NULL,
    jam_selesai time without time zone NOT NULL,
    status_hadir character varying(12) DEFAULT 'Terjadwal'::character varying NOT NULL,
    CONSTRAINT chk_shift_status CHECK (((status_hadir)::text = ANY ((ARRAY['Terjadwal'::character varying, 'Hadir'::character varying, 'Izin'::character varying, 'Alpa'::character varying])::text[])))
);


--
-- Name: kasir; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.kasir (
    id_pegawai character(5) NOT NULL,
    no_counter smallint NOT NULL,
    CONSTRAINT chk_kasir_counter CHECK ((no_counter > 0))
);


--
-- Name: koki; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.koki (
    id_pegawai character(5) NOT NULL,
    spesialisasi character varying(50),
    level character varying(10) NOT NULL,
    CONSTRAINT chk_koki_level CHECK (((level)::text = ANY ((ARRAY['Junior'::character varying, 'Senior'::character varying, 'Head'::character varying])::text[])))
);


--
-- Name: kurir; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.kurir (
    id_pegawai character(5) NOT NULL,
    no_sim character varying(20) NOT NULL,
    plat_kendaraan character varying(12) NOT NULL
);


--
-- Name: manajer; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.manajer (
    id_pegawai character(5) NOT NULL,
    tunjangan_jabatan numeric(12,2) NOT NULL,
    CONSTRAINT chk_manajer_tunjangan CHECK ((tunjangan_jabatan >= (0)::numeric))
);


--
-- Name: meja; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.meja (
    id_cabang character(4) NOT NULL,
    no_meja smallint NOT NULL,
    kapasitas smallint NOT NULL,
    area character varying(20) NOT NULL,
    status character varying(10) DEFAULT 'Kosong'::character varying NOT NULL,
    CONSTRAINT chk_meja_area CHECK (((area)::text = ANY ((ARRAY['Indoor'::character varying, 'Outdoor'::character varying, 'Smoking'::character varying])::text[]))),
    CONSTRAINT chk_meja_kapasitas CHECK ((kapasitas > 0)),
    CONSTRAINT chk_meja_nomor CHECK ((no_meja > 0)),
    CONSTRAINT chk_meja_status CHECK (((status)::text = ANY ((ARRAY['Kosong'::character varying, 'Terisi'::character varying])::text[])))
);


--
-- Name: menu; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.menu (
    id_menu character(5) NOT NULL,
    nama_menu character varying(80) NOT NULL,
    deskripsi character varying(255),
    kategori character varying(10) NOT NULL,
    status_aktif boolean DEFAULT true NOT NULL,
    CONSTRAINT chk_menu_kategori CHECK (((kategori)::text = ANY ((ARRAY['Pizza'::character varying, 'Minuman'::character varying, 'Paket'::character varying])::text[])))
);


--
-- Name: minuman; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.minuman (
    id_menu character(5) NOT NULL,
    volume_ml smallint NOT NULL,
    penyajian character varying(10) NOT NULL,
    CONSTRAINT chk_minuman_sajian CHECK (((penyajian)::text = ANY ((ARRAY['Dingin'::character varying, 'Panas'::character varying])::text[]))),
    CONSTRAINT chk_minuman_volume CHECK ((volume_ml > 0))
);


--
-- Name: paket; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.paket (
    id_menu character(5) NOT NULL,
    tgl_awal_promo date NOT NULL,
    tgl_akhir_promo date NOT NULL,
    CONSTRAINT chk_paket_promo CHECK ((tgl_akhir_promo > tgl_awal_promo))
);


--
-- Name: paket_item; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.paket_item (
    id_paket character(5) NOT NULL,
    id_menu character(5) NOT NULL,
    jumlah smallint NOT NULL,
    CONSTRAINT chk_paket_item_beda CHECK ((id_paket <> id_menu)),
    CONSTRAINT chk_paket_item_jumlah CHECK ((jumlah > 0))
);


--
-- Name: pegawai; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pegawai (
    id_pegawai character(5) NOT NULL,
    nama character varying(100) NOT NULL,
    no_hp character varying(15) NOT NULL,
    tgl_masuk date NOT NULL,
    gaji_pokok numeric(12,2) NOT NULL,
    jabatan character varying(10) NOT NULL,
    id_cabang character(4) NOT NULL,
    id_atasan character(5),
    CONSTRAINT chk_pegawai_atasan CHECK ((id_atasan <> id_pegawai)),
    CONSTRAINT chk_pegawai_gaji CHECK ((gaji_pokok > (0)::numeric)),
    CONSTRAINT chk_pegawai_jabatan CHECK (((jabatan)::text = ANY ((ARRAY['Manajer'::character varying, 'Kasir'::character varying, 'Koki'::character varying, 'Kurir'::character varying])::text[])))
);


--
-- Name: pelanggan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pelanggan (
    id_pelanggan character(5) NOT NULL,
    nama character varying(100) NOT NULL,
    no_hp character varying(15) NOT NULL,
    email character varying(100),
    poin_loyalti integer DEFAULT 0 NOT NULL,
    tgl_daftar date DEFAULT CURRENT_DATE NOT NULL,
    CONSTRAINT chk_pelanggan_poin CHECK ((poin_loyalti >= 0))
);


--
-- Name: pembayaran; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pembayaran (
    id_pesanan character(6) NOT NULL,
    no_bayar smallint NOT NULL,
    waktu_bayar timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    metode character varying(10) NOT NULL,
    nominal numeric(12,2) NOT NULL,
    status character varying(10) DEFAULT 'Lunas'::character varying NOT NULL,
    CONSTRAINT chk_bayar_metode CHECK (((metode)::text = ANY ((ARRAY['Tunai'::character varying, 'Kartu'::character varying, 'QRIS'::character varying, 'Transfer'::character varying])::text[]))),
    CONSTRAINT chk_bayar_nominal CHECK ((nominal > (0)::numeric)),
    CONSTRAINT chk_bayar_nomor CHECK ((no_bayar > 0)),
    CONSTRAINT chk_bayar_status CHECK (((status)::text = ANY ((ARRAY['Lunas'::character varying, 'Pending'::character varying, 'Gagal'::character varying])::text[])))
);


--
-- Name: pembelian; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pembelian (
    id_cabang character(4) NOT NULL,
    id_supplier character(5) NOT NULL,
    id_bahan character(5) NOT NULL,
    tgl_beli date NOT NULL,
    jumlah numeric(10,2) NOT NULL,
    total_biaya numeric(12,2) NOT NULL,
    CONSTRAINT chk_beli_biaya CHECK ((total_biaya > (0)::numeric)),
    CONSTRAINT chk_beli_jumlah CHECK ((jumlah > (0)::numeric))
);


--
-- Name: penawaran; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.penawaran (
    id_supplier character(5) NOT NULL,
    id_bahan character(5) NOT NULL,
    harga_penawaran numeric(12,2) NOT NULL,
    CONSTRAINT chk_penawaran_harga CHECK ((harga_penawaran > (0)::numeric))
);


--
-- Name: penyiapan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.penyiapan (
    id_pesanan character(6) NOT NULL,
    id_pegawai character(5) NOT NULL,
    waktu_mulai timestamp without time zone,
    waktu_selesai timestamp without time zone,
    CONSTRAINT chk_siap_waktu CHECK (((waktu_selesai IS NULL) OR (waktu_mulai IS NULL) OR (waktu_selesai >= waktu_mulai)))
);


--
-- Name: pesanan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pesanan (
    id_pesanan character(6) NOT NULL,
    waktu_pesan timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    status character varying(15) DEFAULT 'Diterima'::character varying NOT NULL,
    catatan character varying(255),
    tipe_pesanan character varying(10) NOT NULL,
    id_cabang character(4) NOT NULL,
    id_pelanggan character(5),
    id_kasir character(5) NOT NULL,
    CONSTRAINT chk_pesanan_status CHECK (((status)::text = ANY ((ARRAY['Diterima'::character varying, 'Diproses'::character varying, 'Siap'::character varying, 'Diantar'::character varying, 'Selesai'::character varying, 'Dibatalkan'::character varying])::text[]))),
    CONSTRAINT chk_pesanan_tipe CHECK (((tipe_pesanan)::text = ANY ((ARRAY['Dine-in'::character varying, 'Takeaway'::character varying, 'Delivery'::character varying])::text[])))
);


--
-- Name: pizza; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pizza (
    id_menu character(5) NOT NULL,
    jenis_crust character varying(20) NOT NULL,
    is_vegetarian boolean DEFAULT false NOT NULL,
    CONSTRAINT chk_pizza_crust CHECK (((jenis_crust)::text = ANY ((ARRAY['Thin'::character varying, 'Pan'::character varying, 'Stuffed'::character varying])::text[])))
);


--
-- Name: resep; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.resep (
    id_menu character(5) NOT NULL,
    id_bahan character(5) NOT NULL,
    takaran numeric(10,2) NOT NULL,
    CONSTRAINT chk_resep_takaran CHECK ((takaran > (0)::numeric))
);


--
-- Name: reservasi; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reservasi (
    id_reservasi character(6) NOT NULL,
    waktu_mulai timestamp without time zone NOT NULL,
    waktu_selesai timestamp without time zone NOT NULL,
    jumlah_tamu smallint NOT NULL,
    status character varying(12) DEFAULT 'Terjadwal'::character varying NOT NULL,
    id_pelanggan character(5) NOT NULL,
    CONSTRAINT chk_reservasi_status CHECK (((status)::text = ANY ((ARRAY['Terjadwal'::character varying, 'Hadir'::character varying, 'Batal'::character varying])::text[]))),
    CONSTRAINT chk_reservasi_tamu CHECK ((jumlah_tamu > 0)),
    CONSTRAINT chk_reservasi_waktu CHECK ((waktu_selesai > waktu_mulai))
);


--
-- Name: reservasi_meja; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reservasi_meja (
    id_reservasi character(6) NOT NULL,
    id_cabang character(4) NOT NULL,
    no_meja smallint NOT NULL
);


--
-- Name: riwayat_harga; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.riwayat_harga (
    id_menu character(5) NOT NULL,
    tgl_mulai date NOT NULL,
    ukuran character varying(3) NOT NULL,
    tgl_selesai date,
    harga numeric(12,2) NOT NULL,
    CONSTRAINT chk_harga_nilai CHECK ((harga > (0)::numeric)),
    CONSTRAINT chk_harga_periode CHECK (((tgl_selesai IS NULL) OR (tgl_selesai > tgl_mulai))),
    CONSTRAINT chk_harga_ukuran CHECK (((ukuran)::text = ANY ((ARRAY['S'::character varying, 'M'::character varying, 'L'::character varying, 'STD'::character varying])::text[])))
);


--
-- Name: stok; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.stok (
    id_cabang character(4) NOT NULL,
    id_bahan character(5) NOT NULL,
    jumlah_stok numeric(10,2) DEFAULT 0 NOT NULL,
    stok_minimum numeric(10,2) DEFAULT 0 NOT NULL,
    CONSTRAINT chk_stok_jumlah CHECK ((jumlah_stok >= (0)::numeric)),
    CONSTRAINT chk_stok_minimum CHECK ((stok_minimum >= (0)::numeric))
);


--
-- Name: supplier; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.supplier (
    id_supplier character(5) NOT NULL,
    nama_supplier character varying(80) NOT NULL,
    no_telp character varying(15) NOT NULL,
    alamat character varying(255)
);


--
-- Name: takeaway; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.takeaway (
    id_pesanan character(6) NOT NULL,
    waktu_ambil timestamp without time zone NOT NULL
);


--
-- Data for Name: alamat; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.alamat (id_pelanggan, label, alamat_lengkap, kota, catatan, latitude, longitude) FROM stdin;
PL001	Rumah	Jl. Achmad Adnawijaya No. 30	Bogor	Pagar hitam, sebelah warung	-6.57510000	106.80120000
PL001	Kantor	Jl. Raya Pajajaran No. 88 Lt. 3	Bogor	Titipkan ke resepsionis	-6.59340000	106.80550000
PL002	Rumah	Jl. Babakan Raya No. 14	Bogor	Kos pintu nomor 5	-6.55890000	106.72770000
PL003	Rumah	Jl. Margonda Raya No. 120	Depok	Apartemen tower B unit 712	-6.37280000	106.83170000
PL004	Rumah	Jl. Kemang Selatan VIII No. 4	Jakarta Selatan	\N	-6.26640000	106.81330000
PL007	Rumah	Jl. Alternatif Cibubur No. 77	Depok	Perumahan Citra Indah blok C	-6.38210000	106.89440000
\.


--
-- Data for Name: bahan; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.bahan (id_bahan, nama_bahan, satuan, kategori) FROM stdin;
BH001	Adonan pizza	pcs	Dasar
BH002	Keju mozzarella	kg	Dairy
BH003	Saus tomat	liter	Saus
BH004	Daun basil	gram	Rempah
BH005	Rendang sapi	kg	Protein
BH006	Tuna kaleng	kg	Protein
BH007	Paprika	kg	Sayuran
BH008	Jamur champignon	kg	Sayuran
BH009	Teh celup	box	Minuman
BH010	Lemon	kg	Buah
\.


--
-- Data for Name: cabang; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.cabang (id_cabang, nama_cabang, jalan, kota, kode_pos, no_telp, jam_buka, jam_tutup, id_manajer) FROM stdin;
CB01	PizzaNova Bogor Kota	Jl. Pajajaran No. 12	Bogor	16143	02518311001	10:00:00	22:00:00	PG001
CB02	PizzaNova Dramaga	Jl. Raya Dramaga No. 8	Bogor	16680	02518622002	10:00:00	22:00:00	PG002
CB03	PizzaNova Depok	Jl. Margonda Raya No. 45	Depok	16424	02177881003	10:00:00	23:00:00	PG003
CB04	PizzaNova Cibubur	Jl. Alternatif Cibubur No. 9	Depok	16454	02184591004	10:00:00	23:00:00	PG004
CB05	PizzaNova Kemang	Jl. Kemang Raya No. 21	Jakarta Selatan	12730	02171901005	11:00:00	23:00:00	PG005
\.


--
-- Data for Name: delivery; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.delivery (id_pesanan, ongkir, estimasi_tiba, id_kurir, id_pelanggan, label, waktu_berangkat, waktu_tiba) FROM stdin;
PS0003	12000.00	2026-11-04 12:45:00	PG016	PL002	Rumah	2026-11-04 12:25:00	2026-11-04 12:48:00
PS0005	10000.00	2026-11-06 14:15:00	PG016	PL001	Rumah	2026-11-06 13:58:00	2026-11-06 14:21:00
PS0008	15000.00	2026-11-09 20:15:00	PG018	PL003	Rumah	2026-11-09 19:55:00	2026-11-09 20:19:00
PS0011	13000.00	2026-11-12 19:55:00	PG019	PL007	Rumah	2026-11-12 19:32:00	\N
PS0015	11000.00	2026-11-16 19:45:00	PG017	PL002	Rumah	2026-11-16 19:28:00	2026-11-16 19:51:00
\.


--
-- Data for Name: detail_pesanan; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.detail_pesanan (id_pesanan, no_item, id_menu, jumlah, ukuran, harga_satuan, catatan) FROM stdin;
PS0001	1	MN002	2	L	125000.00	Tanpa basil
PS0001	2	MN006	4	STD	8000.00	\N
PS0002	1	MN001	1	M	85000.00	\N
PS0002	2	MN009	2	STD	6000.00	\N
PS0003	1	MN002	1	M	95000.00	Jangan pedas
PS0003	2	MN007	2	STD	18000.00	\N
PS0004	1	MN011	1	STD	260000.00	\N
PS0004	2	MN008	2	STD	25000.00	\N
PS0005	1	MN003	1	L	120000.00	\N
PS0005	2	MN006	2	STD	8000.00	\N
PS0006	1	MN001	2	M	85000.00	Potong 8 bagian
PS0007	1	MN004	1	M	88000.00	\N
PS0008	1	MN010	1	STD	165000.00	\N
PS0008	2	MN009	3	STD	6000.00	\N
PS0009	1	MN002	1	L	125000.00	\N
PS0010	1	MN012	1	STD	150000.00	\N
PS0010	2	MN006	3	STD	8000.00	\N
PS0011	1	MN003	1	M	92000.00	Crust tipis
PS0011	2	MN007	1	STD	18000.00	\N
PS0012	1	MN001	1	S	60000.00	\N
PS0013	1	MN014	1	STD	520000.00	\N
PS0013	2	MN013	2	STD	20000.00	\N
PS0014	1	MN015	1	STD	78000.00	Dibungkus terpisah
PS0015	1	MN004	1	M	88000.00	\N
PS0015	2	MN013	1	STD	20000.00	\N
\.


--
-- Data for Name: dine_in; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.dine_in (id_pesanan, jumlah_tamu, id_cabang, no_meja, id_reservasi) FROM stdin;
PS0001	4	CB01	2	RS0001
PS0004	6	CB01	4	RS0002
PS0007	2	CB02	1	RS0003
PS0010	3	CB01	3	\N
PS0013	4	CB02	2	\N
\.


--
-- Data for Name: jadwal_shift; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.jadwal_shift (id_pegawai, tanggal, jam_mulai, jam_selesai, status_hadir) FROM stdin;
PG006	2026-11-03	10:00:00	18:00:00	Hadir
PG006	2026-11-04	10:00:00	18:00:00	Hadir
PG011	2026-11-03	09:00:00	17:00:00	Hadir
PG011	2026-11-04	09:00:00	17:00:00	Izin
PG016	2026-11-03	11:00:00	19:00:00	Hadir
PG016	2026-11-05	11:00:00	19:00:00	Terjadwal
\.


--
-- Data for Name: kasir; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.kasir (id_pegawai, no_counter) FROM stdin;
PG006	1
PG007	1
PG008	2
PG009	1
PG010	2
\.


--
-- Data for Name: koki; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.koki (id_pegawai, spesialisasi, level) FROM stdin;
PG011	Pizza oven	Head
PG012	Pizza oven	Senior
PG013	Pasta dan appetizer	Senior
PG014	Dessert	Junior
PG015	Pizza oven	Junior
\.


--
-- Data for Name: kurir; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.kurir (id_pegawai, no_sim, plat_kendaraan) FROM stdin;
PG016	SIM1240000016	F 1234 AB
PG017	SIM1240000017	F 2345 CD
PG018	SIM1240000018	B 3456 EF
PG019	SIM1240000019	B 4567 GH
PG020	SIM1240000020	B 5678 IJ
\.


--
-- Data for Name: manajer; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.manajer (id_pegawai, tunjangan_jabatan) FROM stdin;
PG001	2500000.00
PG002	2400000.00
PG003	2450000.00
PG004	2300000.00
PG005	2400000.00
\.


--
-- Data for Name: meja; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.meja (id_cabang, no_meja, kapasitas, area, status) FROM stdin;
CB01	1	2	Indoor	Kosong
CB01	2	4	Indoor	Kosong
CB01	3	4	Outdoor	Kosong
CB01	4	6	Indoor	Kosong
CB01	5	8	Outdoor	Kosong
CB02	1	2	Indoor	Kosong
CB02	2	4	Indoor	Kosong
CB02	3	6	Outdoor	Kosong
CB03	1	4	Indoor	Kosong
CB03	2	6	Indoor	Kosong
\.


--
-- Data for Name: menu; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.menu (id_menu, nama_menu, deskripsi, kategori, status_aktif) FROM stdin;
MN001	Pizza Margherita	Saus tomat, keju mozzarella, daun basil	Pizza	t
MN002	Pizza Rendang	Topping rendang sapi khas Indonesia	Pizza	t
MN003	Pizza Tuna Melt	Tuna, bawang bombay, keju mozzarella	Pizza	t
MN004	Pizza Veggie Garden	Paprika, jamur, zaitun, tanpa daging	Pizza	t
MN005	Pizza Meat Lovers	Sapi asap, sosis, dan ayam panggang	Pizza	f
MN006	Es Teh Manis	Teh seduh dingin	Minuman	t
MN007	Lemon Squash	Perasan lemon dengan soda	Minuman	t
MN008	Hot Cappuccino	Espresso dengan susu steam	Minuman	t
MN009	Air Mineral	Air mineral kemasan	Minuman	t
MN010	Paket Hemat Berdua	Dua pizza ukuran M dan dua minuman	Paket	t
MN011	Paket Keluarga	Dua pizza ukuran L dan empat minuman	Paket	t
MN012	Paket Sahabat	Satu pizza ukuran L dan dua minuman	Paket	t
MN013	Teh Tarik	Teh susu panas khas Melayu	Minuman	t
MN014	Paket Pesta	Empat pizza ukuran L dan enam minuman	Paket	t
MN015	Paket Anak	Satu pizza ukuran S dan satu minuman	Paket	t
\.


--
-- Data for Name: minuman; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.minuman (id_menu, volume_ml, penyajian) FROM stdin;
MN006	350	Dingin
MN007	400	Dingin
MN008	250	Panas
MN009	600	Dingin
MN013	300	Panas
\.


--
-- Data for Name: paket; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.paket (id_menu, tgl_awal_promo, tgl_akhir_promo) FROM stdin;
MN010	2026-10-01	2026-12-31
MN011	2026-11-01	2026-12-31
MN012	2026-11-01	2027-01-31
MN014	2026-11-01	2026-12-31
MN015	2026-11-01	2027-01-31
\.


--
-- Data for Name: paket_item; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.paket_item (id_paket, id_menu, jumlah) FROM stdin;
MN010	MN001	2
MN010	MN006	2
MN011	MN002	2
MN011	MN006	4
MN012	MN003	1
MN012	MN007	2
MN014	MN002	4
MN014	MN006	6
MN015	MN001	1
MN015	MN009	1
\.


--
-- Data for Name: pegawai; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.pegawai (id_pegawai, nama, no_hp, tgl_masuk, gaji_pokok, jabatan, id_cabang, id_atasan) FROM stdin;
PG001	Rina Hapsari	081210000001	2023-02-01	9500000.00	Manajer	CB01	\N
PG002	Dimas Ardiansyah	081210000002	2023-03-15	9200000.00	Manajer	CB02	\N
PG003	Siti Nurhaliza	081210000003	2023-05-02	9300000.00	Manajer	CB03	\N
PG004	Bayu Pratama	081210000004	2024-01-08	9000000.00	Manajer	CB04	\N
PG005	Laras Wulandari	081210000005	2024-04-22	9400000.00	Manajer	CB05	\N
PG006	Andi Saputra	081220000006	2024-02-01	4500000.00	Kasir	CB01	PG001
PG007	Maya Kusuma	081220000007	2024-02-12	4500000.00	Kasir	CB02	PG002
PG008	Rizky Ramadhan	081220000008	2024-06-03	4600000.00	Kasir	CB03	PG003
PG009	Nadia Permata	081220000009	2025-01-20	4400000.00	Kasir	CB04	PG004
PG010	Fajar Nugroho	081220000010	2025-02-17	4700000.00	Kasir	CB05	PG005
PG011	Agus Firmansyah	081230000011	2023-04-10	6200000.00	Koki	CB01	PG001
PG012	Dewi Anggraini	081230000012	2023-07-19	5800000.00	Koki	CB02	PG002
PG013	Hendra Gunawan	081230000013	2024-03-05	6000000.00	Koki	CB03	PG003
PG014	Putri Maharani	081230000014	2024-09-11	5600000.00	Koki	CB04	PG004
PG015	Yoga Prasetyo	081230000015	2025-03-01	5700000.00	Koki	CB05	PG005
PG016	Budi Santoso	081240000016	2024-05-06	4200000.00	Kurir	CB01	PG001
PG017	Eka Wijaya	081240000017	2024-08-14	4200000.00	Kurir	CB02	PG002
PG018	Galih Pamungkas	081240000018	2025-01-09	4300000.00	Kurir	CB03	PG003
PG019	Intan Safitri	081240000019	2025-04-02	4100000.00	Kurir	CB04	PG004
PG020	Reza Mahendra	081240000020	2025-06-23	4300000.00	Kurir	CB05	PG005
\.


--
-- Data for Name: pelanggan; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.pelanggan (id_pelanggan, nama, no_hp, email, poin_loyalti, tgl_daftar) FROM stdin;
PL001	Rina Oktaviani	081311100001	rina.okta@example.com	120	2025-08-14
PL002	Dimas Kurniawan	081311100002	dimas.kurnia@example.com	80	2025-09-02
PL003	Salsabila Putri	081311100003	salsa.putri@example.com	45	2025-11-19
PL004	Arif Setiawan	081311100004	\N	230	2024-12-05
PL005	Tiara Mahendra	081311100005	tiara.m@example.com	15	2026-02-27
PL006	Bagas Nurrahman	081311100006	bagas.nur@example.com	0	2026-10-11
PL007	Citra Amelia	081311100007	citra.amelia@example.com	65	2026-01-30
PL008	Hafiz Maulana	081311100008	\N	10	2026-09-08
\.


--
-- Data for Name: pembayaran; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.pembayaran (id_pesanan, no_bayar, waktu_bayar, metode, nominal, status) FROM stdin;
PS0001	1	2026-11-03 20:05:00	QRIS	182000.00	Lunas
PS0001	2	2026-11-03 20:06:00	Tunai	100000.00	Lunas
PS0002	1	2026-11-03 19:25:00	Tunai	97000.00	Lunas
PS0003	1	2026-11-04 12:12:00	Transfer	143000.00	Lunas
PS0004	1	2026-11-05 21:00:00	Kartu	310000.00	Lunas
PS0005	1	2026-11-06 13:50:00	QRIS	146000.00	Lunas
PS0006	1	2026-11-07 18:20:00	Tunai	170000.00	Lunas
PS0008	1	2026-11-09 19:45:00	QRIS	198000.00	Lunas
PS0009	1	2026-11-10 11:55:00	Kartu	125000.00	Lunas
PS0011	1	2026-11-12 19:18:00	Transfer	123000.00	Pending
PS0013	1	2026-11-14 20:10:00	Kartu	560000.00	Lunas
PS0014	1	2026-11-15 12:08:00	QRIS	78000.00	Lunas
PS0015	1	2026-11-16 19:12:00	Transfer	119000.00	Lunas
\.


--
-- Data for Name: pembelian; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.pembelian (id_cabang, id_supplier, id_bahan, tgl_beli, jumlah, total_biaya) FROM stdin;
CB01	SP001	BH001	2026-11-02	200.00	1400000.00
CB01	SP002	BH002	2026-11-02	20.00	2700000.00
CB01	SP004	BH005	2026-11-04	10.00	1800000.00
CB02	SP001	BH001	2026-11-03	150.00	1050000.00
CB02	SP002	BH002	2026-11-03	15.00	2025000.00
CB03	SP003	BH007	2026-11-05	8.00	256000.00
\.


--
-- Data for Name: penawaran; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.penawaran (id_supplier, id_bahan, harga_penawaran) FROM stdin;
SP001	BH001	7000.00
SP001	BH003	28000.00
SP002	BH002	135000.00
SP002	BH009	22000.00
SP003	BH007	32000.00
SP003	BH008	45000.00
SP004	BH005	180000.00
SP004	BH006	95000.00
SP005	BH010	25000.00
\.


--
-- Data for Name: penyiapan; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.penyiapan (id_pesanan, id_pegawai, waktu_mulai, waktu_selesai) FROM stdin;
PS0001	PG011	2026-11-03 19:07:00	2026-11-03 19:28:00
PS0002	PG011	2026-11-03 19:22:00	2026-11-03 19:40:00
PS0003	PG011	2026-11-04 12:12:00	2026-11-04 12:24:00
PS0004	PG011	2026-11-05 19:32:00	2026-11-05 19:58:00
PS0005	PG011	2026-11-06 13:47:00	2026-11-06 13:56:00
PS0006	PG012	2026-11-07 18:17:00	2026-11-07 18:35:00
PS0008	PG013	2026-11-09 19:42:00	2026-11-09 19:53:00
PS0010	PG011	2026-11-11 18:07:00	2026-11-11 18:26:00
PS0011	PG014	2026-11-12 19:17:00	\N
PS0013	PG012	2026-11-14 18:22:00	2026-11-14 18:52:00
PS0014	PG011	2026-11-15 12:07:00	2026-11-15 12:21:00
PS0015	PG012	2026-11-16 19:12:00	2026-11-16 19:26:00
\.


--
-- Data for Name: pesanan; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.pesanan (id_pesanan, waktu_pesan, status, catatan, tipe_pesanan, id_cabang, id_pelanggan, id_kasir) FROM stdin;
PS0001	2026-11-03 19:05:00	Selesai	Tanpa basil	Dine-in	CB01	PL001	PG006
PS0002	2026-11-03 19:20:00	Selesai	\N	Takeaway	CB01	\N	PG006
PS0003	2026-11-04 12:10:00	Selesai	Jangan pedas	Delivery	CB01	PL002	PG006
PS0004	2026-11-05 19:30:00	Selesai	\N	Dine-in	CB01	PL004	PG006
PS0005	2026-11-06 13:45:00	Selesai	\N	Delivery	CB01	PL001	PG006
PS0006	2026-11-07 18:15:00	Selesai	Potong 8 bagian	Takeaway	CB02	\N	PG007
PS0007	2026-11-08 12:30:00	Dibatalkan	Pelanggan membatalkan	Dine-in	CB02	PL002	PG007
PS0008	2026-11-09 19:40:00	Selesai	\N	Delivery	CB03	PL003	PG008
PS0009	2026-11-10 11:50:00	Selesai	\N	Takeaway	CB03	\N	PG008
PS0010	2026-11-11 18:05:00	Siap	\N	Dine-in	CB01	PL007	PG006
PS0011	2026-11-12 19:15:00	Diproses	Pakai crust tipis	Delivery	CB04	PL007	PG009
PS0012	2026-11-13 20:00:00	Diterima	\N	Takeaway	CB05	\N	PG010
PS0013	2026-11-14 18:20:00	Selesai	\N	Dine-in	CB02	PL002	PG007
PS0014	2026-11-15 12:05:00	Selesai	Dibungkus terpisah	Takeaway	CB01	PL005	PG006
PS0015	2026-11-16 19:10:00	Selesai	\N	Delivery	CB02	PL002	PG007
\.


--
-- Data for Name: pizza; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.pizza (id_menu, jenis_crust, is_vegetarian) FROM stdin;
MN001	Thin	t
MN002	Pan	f
MN003	Thin	f
MN004	Thin	t
MN005	Stuffed	f
\.


--
-- Data for Name: resep; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.resep (id_menu, id_bahan, takaran) FROM stdin;
MN001	BH001	1.00
MN001	BH002	0.20
MN001	BH003	0.15
MN001	BH004	10.00
MN002	BH001	1.00
MN002	BH002	0.25
MN002	BH005	0.30
MN003	BH001	1.00
MN003	BH002	0.20
MN003	BH006	0.25
MN004	BH001	1.00
MN004	BH007	0.15
MN004	BH008	0.15
MN006	BH009	1.00
MN007	BH010	0.10
\.


--
-- Data for Name: reservasi; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.reservasi (id_reservasi, waktu_mulai, waktu_selesai, jumlah_tamu, status, id_pelanggan) FROM stdin;
RS0001	2026-11-03 18:00:00	2026-11-03 20:00:00	4	Hadir	PL001
RS0002	2026-11-05 19:00:00	2026-11-05 21:00:00	6	Hadir	PL004
RS0003	2026-11-08 12:00:00	2026-11-08 14:00:00	2	Batal	PL002
RS0004	2026-11-12 18:30:00	2026-11-12 20:30:00	8	Terjadwal	PL003
RS0005	2026-11-15 17:00:00	2026-11-15 19:00:00	4	Terjadwal	PL007
\.


--
-- Data for Name: reservasi_meja; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.reservasi_meja (id_reservasi, id_cabang, no_meja) FROM stdin;
RS0001	CB01	2
RS0002	CB01	4
RS0002	CB01	5
RS0003	CB02	1
RS0004	CB01	5
RS0005	CB03	2
\.


--
-- Data for Name: riwayat_harga; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.riwayat_harga (id_menu, tgl_mulai, ukuran, tgl_selesai, harga) FROM stdin;
MN001	2026-01-01	S	2026-06-30	55000.00
MN001	2026-07-01	S	\N	60000.00
MN001	2026-07-01	M	\N	85000.00
MN001	2026-07-01	L	\N	110000.00
MN002	2026-01-01	M	2026-06-30	90000.00
MN002	2026-07-01	M	\N	95000.00
MN002	2026-07-01	L	\N	125000.00
MN003	2026-07-01	M	\N	92000.00
MN003	2026-07-01	L	\N	120000.00
MN004	2026-07-01	M	\N	88000.00
MN005	2026-07-01	L	\N	135000.00
MN006	2026-01-01	STD	\N	8000.00
MN007	2026-01-01	STD	\N	18000.00
MN008	2026-01-01	STD	\N	25000.00
MN009	2026-01-01	STD	\N	6000.00
MN010	2026-10-01	STD	\N	165000.00
MN011	2026-11-01	STD	\N	260000.00
MN012	2026-11-01	STD	\N	150000.00
MN013	2026-01-01	STD	\N	20000.00
MN014	2026-11-01	STD	\N	520000.00
MN015	2026-11-01	STD	\N	78000.00
\.


--
-- Data for Name: stok; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.stok (id_cabang, id_bahan, jumlah_stok, stok_minimum) FROM stdin;
CB01	BH001	120.00	50.00
CB01	BH002	8.50	10.00
CB01	BH003	15.00	8.00
CB01	BH005	4.00	5.00
CB01	BH009	12.00	4.00
CB02	BH001	75.00	50.00
CB02	BH002	11.00	10.00
CB02	BH006	2.50	3.00
CB03	BH001	90.00	50.00
CB03	BH002	14.00	10.00
\.


--
-- Data for Name: supplier; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.supplier (id_supplier, nama_supplier, no_telp, alamat) FROM stdin;
SP001	CV Boga Sejahtera	02518111201	Jl. Sholeh Iskandar No. 5, Bogor
SP002	PT Dairy Nusantara	02177551202	Jl. Raya Bogor KM 32, Depok
SP003	UD Tani Makmur	02518111203	Jl. Raya Ciapus No. 17, Bogor
SP004	PT Protein Prima	02129881204	Jl. TB Simatupang No. 9, Jakarta Selatan
SP005	CV Segar Alami	02518111205	Jl. Baranangsiang No. 22, Bogor
\.


--
-- Data for Name: takeaway; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.takeaway (id_pesanan, waktu_ambil) FROM stdin;
PS0002	2026-11-03 19:45:00
PS0006	2026-11-07 18:40:00
PS0009	2026-11-10 12:15:00
PS0012	2026-11-13 20:30:00
PS0014	2026-11-15 12:35:00
\.


--
-- Name: alamat alamat_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alamat
    ADD CONSTRAINT alamat_pkey PRIMARY KEY (id_pelanggan, label);


--
-- Name: bahan bahan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bahan
    ADD CONSTRAINT bahan_pkey PRIMARY KEY (id_bahan);


--
-- Name: cabang cabang_id_manajer_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cabang
    ADD CONSTRAINT cabang_id_manajer_key UNIQUE (id_manajer);


--
-- Name: cabang cabang_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cabang
    ADD CONSTRAINT cabang_pkey PRIMARY KEY (id_cabang);


--
-- Name: delivery delivery_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery
    ADD CONSTRAINT delivery_pkey PRIMARY KEY (id_pesanan);


--
-- Name: detail_pesanan detail_pesanan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_pesanan
    ADD CONSTRAINT detail_pesanan_pkey PRIMARY KEY (id_pesanan, no_item);


--
-- Name: dine_in dine_in_id_reservasi_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dine_in
    ADD CONSTRAINT dine_in_id_reservasi_key UNIQUE (id_reservasi);


--
-- Name: dine_in dine_in_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dine_in
    ADD CONSTRAINT dine_in_pkey PRIMARY KEY (id_pesanan);


--
-- Name: jadwal_shift jadwal_shift_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jadwal_shift
    ADD CONSTRAINT jadwal_shift_pkey PRIMARY KEY (id_pegawai, tanggal, jam_mulai);


--
-- Name: kasir kasir_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kasir
    ADD CONSTRAINT kasir_pkey PRIMARY KEY (id_pegawai);


--
-- Name: koki koki_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.koki
    ADD CONSTRAINT koki_pkey PRIMARY KEY (id_pegawai);


--
-- Name: kurir kurir_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kurir
    ADD CONSTRAINT kurir_pkey PRIMARY KEY (id_pegawai);


--
-- Name: manajer manajer_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.manajer
    ADD CONSTRAINT manajer_pkey PRIMARY KEY (id_pegawai);


--
-- Name: meja meja_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.meja
    ADD CONSTRAINT meja_pkey PRIMARY KEY (id_cabang, no_meja);


--
-- Name: menu menu_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu
    ADD CONSTRAINT menu_pkey PRIMARY KEY (id_menu);


--
-- Name: minuman minuman_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.minuman
    ADD CONSTRAINT minuman_pkey PRIMARY KEY (id_menu);


--
-- Name: paket_item paket_item_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.paket_item
    ADD CONSTRAINT paket_item_pkey PRIMARY KEY (id_paket, id_menu);


--
-- Name: paket paket_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.paket
    ADD CONSTRAINT paket_pkey PRIMARY KEY (id_menu);


--
-- Name: pegawai pegawai_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pegawai
    ADD CONSTRAINT pegawai_pkey PRIMARY KEY (id_pegawai);


--
-- Name: pelanggan pelanggan_no_hp_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pelanggan
    ADD CONSTRAINT pelanggan_no_hp_key UNIQUE (no_hp);


--
-- Name: pelanggan pelanggan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pelanggan
    ADD CONSTRAINT pelanggan_pkey PRIMARY KEY (id_pelanggan);


--
-- Name: pembayaran pembayaran_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_pkey PRIMARY KEY (id_pesanan, no_bayar);


--
-- Name: pembelian pembelian_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembelian
    ADD CONSTRAINT pembelian_pkey PRIMARY KEY (id_cabang, id_supplier, id_bahan, tgl_beli);


--
-- Name: penawaran penawaran_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penawaran
    ADD CONSTRAINT penawaran_pkey PRIMARY KEY (id_supplier, id_bahan);


--
-- Name: penyiapan penyiapan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penyiapan
    ADD CONSTRAINT penyiapan_pkey PRIMARY KEY (id_pesanan, id_pegawai);


--
-- Name: pesanan pesanan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT pesanan_pkey PRIMARY KEY (id_pesanan);


--
-- Name: pizza pizza_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pizza
    ADD CONSTRAINT pizza_pkey PRIMARY KEY (id_menu);


--
-- Name: resep resep_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.resep
    ADD CONSTRAINT resep_pkey PRIMARY KEY (id_menu, id_bahan);


--
-- Name: reservasi_meja reservasi_meja_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservasi_meja
    ADD CONSTRAINT reservasi_meja_pkey PRIMARY KEY (id_reservasi, id_cabang, no_meja);


--
-- Name: reservasi reservasi_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservasi
    ADD CONSTRAINT reservasi_pkey PRIMARY KEY (id_reservasi);


--
-- Name: riwayat_harga riwayat_harga_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_harga
    ADD CONSTRAINT riwayat_harga_pkey PRIMARY KEY (id_menu, tgl_mulai, ukuran);


--
-- Name: stok stok_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stok
    ADD CONSTRAINT stok_pkey PRIMARY KEY (id_cabang, id_bahan);


--
-- Name: supplier supplier_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier
    ADD CONSTRAINT supplier_pkey PRIMARY KEY (id_supplier);


--
-- Name: takeaway takeaway_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.takeaway
    ADD CONSTRAINT takeaway_pkey PRIMARY KEY (id_pesanan);


--
-- Name: idx_delivery_kurir; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_delivery_kurir ON public.delivery USING btree (id_kurir);


--
-- Name: idx_detail_menu; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_detail_menu ON public.detail_pesanan USING btree (id_menu);


--
-- Name: idx_harga_periode; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_harga_periode ON public.riwayat_harga USING btree (tgl_mulai, tgl_selesai);


--
-- Name: idx_pegawai_cabang; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pegawai_cabang ON public.pegawai USING btree (id_cabang);


--
-- Name: idx_pesanan_cabang; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pesanan_cabang ON public.pesanan USING btree (id_cabang);


--
-- Name: idx_pesanan_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pesanan_status ON public.pesanan USING btree (status);


--
-- Name: idx_pesanan_waktu; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pesanan_waktu ON public.pesanan USING btree (waktu_pesan);


--
-- Name: idx_stok_bahan; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_stok_bahan ON public.stok USING btree (id_bahan);


--
-- Name: alamat alamat_id_pelanggan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alamat
    ADD CONSTRAINT alamat_id_pelanggan_fkey FOREIGN KEY (id_pelanggan) REFERENCES public.pelanggan(id_pelanggan) ON DELETE CASCADE;


--
-- Name: delivery delivery_id_kurir_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery
    ADD CONSTRAINT delivery_id_kurir_fkey FOREIGN KEY (id_kurir) REFERENCES public.kurir(id_pegawai) ON DELETE RESTRICT;


--
-- Name: delivery delivery_id_pelanggan_label_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery
    ADD CONSTRAINT delivery_id_pelanggan_label_fkey FOREIGN KEY (id_pelanggan, label) REFERENCES public.alamat(id_pelanggan, label) ON DELETE RESTRICT;


--
-- Name: delivery delivery_id_pesanan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery
    ADD CONSTRAINT delivery_id_pesanan_fkey FOREIGN KEY (id_pesanan) REFERENCES public.pesanan(id_pesanan) ON DELETE CASCADE;


--
-- Name: detail_pesanan detail_pesanan_id_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_pesanan
    ADD CONSTRAINT detail_pesanan_id_menu_fkey FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE RESTRICT;


--
-- Name: detail_pesanan detail_pesanan_id_pesanan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_pesanan
    ADD CONSTRAINT detail_pesanan_id_pesanan_fkey FOREIGN KEY (id_pesanan) REFERENCES public.pesanan(id_pesanan) ON DELETE CASCADE;


--
-- Name: dine_in dine_in_id_cabang_no_meja_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dine_in
    ADD CONSTRAINT dine_in_id_cabang_no_meja_fkey FOREIGN KEY (id_cabang, no_meja) REFERENCES public.meja(id_cabang, no_meja) ON DELETE RESTRICT;


--
-- Name: dine_in dine_in_id_pesanan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dine_in
    ADD CONSTRAINT dine_in_id_pesanan_fkey FOREIGN KEY (id_pesanan) REFERENCES public.pesanan(id_pesanan) ON DELETE CASCADE;


--
-- Name: dine_in dine_in_id_reservasi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dine_in
    ADD CONSTRAINT dine_in_id_reservasi_fkey FOREIGN KEY (id_reservasi) REFERENCES public.reservasi(id_reservasi) ON DELETE SET NULL;


--
-- Name: cabang fk_cabang_manajer; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cabang
    ADD CONSTRAINT fk_cabang_manajer FOREIGN KEY (id_manajer) REFERENCES public.manajer(id_pegawai) ON DELETE SET NULL;


--
-- Name: jadwal_shift jadwal_shift_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jadwal_shift
    ADD CONSTRAINT jadwal_shift_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.pegawai(id_pegawai) ON DELETE CASCADE;


--
-- Name: kasir kasir_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kasir
    ADD CONSTRAINT kasir_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.pegawai(id_pegawai) ON DELETE CASCADE;


--
-- Name: koki koki_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.koki
    ADD CONSTRAINT koki_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.pegawai(id_pegawai) ON DELETE CASCADE;


--
-- Name: kurir kurir_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kurir
    ADD CONSTRAINT kurir_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.pegawai(id_pegawai) ON DELETE CASCADE;


--
-- Name: manajer manajer_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.manajer
    ADD CONSTRAINT manajer_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.pegawai(id_pegawai) ON DELETE CASCADE;


--
-- Name: meja meja_id_cabang_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.meja
    ADD CONSTRAINT meja_id_cabang_fkey FOREIGN KEY (id_cabang) REFERENCES public.cabang(id_cabang) ON DELETE CASCADE;


--
-- Name: minuman minuman_id_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.minuman
    ADD CONSTRAINT minuman_id_menu_fkey FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE CASCADE;


--
-- Name: paket paket_id_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.paket
    ADD CONSTRAINT paket_id_menu_fkey FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE CASCADE;


--
-- Name: paket_item paket_item_id_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.paket_item
    ADD CONSTRAINT paket_item_id_menu_fkey FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE RESTRICT;


--
-- Name: paket_item paket_item_id_paket_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.paket_item
    ADD CONSTRAINT paket_item_id_paket_fkey FOREIGN KEY (id_paket) REFERENCES public.paket(id_menu) ON DELETE CASCADE;


--
-- Name: pegawai pegawai_id_atasan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pegawai
    ADD CONSTRAINT pegawai_id_atasan_fkey FOREIGN KEY (id_atasan) REFERENCES public.pegawai(id_pegawai) ON DELETE SET NULL;


--
-- Name: pegawai pegawai_id_cabang_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pegawai
    ADD CONSTRAINT pegawai_id_cabang_fkey FOREIGN KEY (id_cabang) REFERENCES public.cabang(id_cabang) ON DELETE RESTRICT;


--
-- Name: pembayaran pembayaran_id_pesanan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_id_pesanan_fkey FOREIGN KEY (id_pesanan) REFERENCES public.pesanan(id_pesanan) ON DELETE CASCADE;


--
-- Name: pembelian pembelian_id_cabang_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembelian
    ADD CONSTRAINT pembelian_id_cabang_fkey FOREIGN KEY (id_cabang) REFERENCES public.cabang(id_cabang) ON DELETE RESTRICT;


--
-- Name: pembelian pembelian_id_supplier_id_bahan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembelian
    ADD CONSTRAINT pembelian_id_supplier_id_bahan_fkey FOREIGN KEY (id_supplier, id_bahan) REFERENCES public.penawaran(id_supplier, id_bahan) ON DELETE RESTRICT;


--
-- Name: penawaran penawaran_id_bahan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penawaran
    ADD CONSTRAINT penawaran_id_bahan_fkey FOREIGN KEY (id_bahan) REFERENCES public.bahan(id_bahan) ON DELETE RESTRICT;


--
-- Name: penawaran penawaran_id_supplier_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penawaran
    ADD CONSTRAINT penawaran_id_supplier_fkey FOREIGN KEY (id_supplier) REFERENCES public.supplier(id_supplier) ON DELETE CASCADE;


--
-- Name: penyiapan penyiapan_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penyiapan
    ADD CONSTRAINT penyiapan_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.koki(id_pegawai) ON DELETE RESTRICT;


--
-- Name: penyiapan penyiapan_id_pesanan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penyiapan
    ADD CONSTRAINT penyiapan_id_pesanan_fkey FOREIGN KEY (id_pesanan) REFERENCES public.pesanan(id_pesanan) ON DELETE CASCADE;


--
-- Name: pesanan pesanan_id_cabang_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT pesanan_id_cabang_fkey FOREIGN KEY (id_cabang) REFERENCES public.cabang(id_cabang) ON DELETE RESTRICT;


--
-- Name: pesanan pesanan_id_kasir_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT pesanan_id_kasir_fkey FOREIGN KEY (id_kasir) REFERENCES public.kasir(id_pegawai) ON DELETE RESTRICT;


--
-- Name: pesanan pesanan_id_pelanggan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT pesanan_id_pelanggan_fkey FOREIGN KEY (id_pelanggan) REFERENCES public.pelanggan(id_pelanggan) ON DELETE SET NULL;


--
-- Name: pizza pizza_id_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pizza
    ADD CONSTRAINT pizza_id_menu_fkey FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE CASCADE;


--
-- Name: resep resep_id_bahan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.resep
    ADD CONSTRAINT resep_id_bahan_fkey FOREIGN KEY (id_bahan) REFERENCES public.bahan(id_bahan) ON DELETE RESTRICT;


--
-- Name: resep resep_id_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.resep
    ADD CONSTRAINT resep_id_menu_fkey FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE CASCADE;


--
-- Name: reservasi reservasi_id_pelanggan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservasi
    ADD CONSTRAINT reservasi_id_pelanggan_fkey FOREIGN KEY (id_pelanggan) REFERENCES public.pelanggan(id_pelanggan) ON DELETE RESTRICT;


--
-- Name: reservasi_meja reservasi_meja_id_cabang_no_meja_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservasi_meja
    ADD CONSTRAINT reservasi_meja_id_cabang_no_meja_fkey FOREIGN KEY (id_cabang, no_meja) REFERENCES public.meja(id_cabang, no_meja) ON DELETE RESTRICT;


--
-- Name: reservasi_meja reservasi_meja_id_reservasi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservasi_meja
    ADD CONSTRAINT reservasi_meja_id_reservasi_fkey FOREIGN KEY (id_reservasi) REFERENCES public.reservasi(id_reservasi) ON DELETE CASCADE;


--
-- Name: riwayat_harga riwayat_harga_id_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_harga
    ADD CONSTRAINT riwayat_harga_id_menu_fkey FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE CASCADE;


--
-- Name: stok stok_id_bahan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stok
    ADD CONSTRAINT stok_id_bahan_fkey FOREIGN KEY (id_bahan) REFERENCES public.bahan(id_bahan) ON DELETE RESTRICT;


--
-- Name: stok stok_id_cabang_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stok
    ADD CONSTRAINT stok_id_cabang_fkey FOREIGN KEY (id_cabang) REFERENCES public.cabang(id_cabang) ON DELETE CASCADE;


--
-- Name: takeaway takeaway_id_pesanan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.takeaway
    ADD CONSTRAINT takeaway_id_pesanan_fkey FOREIGN KEY (id_pesanan) REFERENCES public.pesanan(id_pesanan) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict Yaz8WZraWeQFq6XCvh3WvpuNqA0OBc1jkU8gsskw4A2faFwRsryG62caJ9AKq5K

