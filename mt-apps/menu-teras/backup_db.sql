--
-- PostgreSQL database dump
--

\restrict zyyKcDXtg2MOgCV7hgfvgbsKhymSJPZUq5Fh35MMgQMyGx0yE7BWStM6RbQtMVb

-- Dumped from database version 18.7
-- Dumped by pg_dump version 18.7

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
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
-- Name: bahan; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.bahan (
    id bigint NOT NULL,
    nama character varying(255) NOT NULL,
    satuan character varying(255) NOT NULL,
    stok numeric(12,3) DEFAULT '0'::numeric NOT NULL,
    stok_minimum numeric(12,3) DEFAULT '0'::numeric NOT NULL,
    harga_satuan bigint DEFAULT '0'::bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.bahan OWNER TO sail;

--
-- Name: bahan_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.bahan_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.bahan_id_seq OWNER TO sail;

--
-- Name: bahan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.bahan_id_seq OWNED BY public.bahan.id;


--
-- Name: bukti_transfer; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.bukti_transfer (
    id bigint NOT NULL,
    pesanan_id bigint NOT NULL,
    path_file character varying(255) NOT NULL,
    diunggah_oleh bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.bukti_transfer OWNER TO sail;

--
-- Name: bukti_transfer_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.bukti_transfer_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.bukti_transfer_id_seq OWNER TO sail;

--
-- Name: bukti_transfer_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.bukti_transfer_id_seq OWNED BY public.bukti_transfer.id;


--
-- Name: cache; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration bigint NOT NULL
);


ALTER TABLE public.cache OWNER TO sail;

--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration bigint NOT NULL
);


ALTER TABLE public.cache_locks OWNER TO sail;

--
-- Name: failed_jobs; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection character varying(255) NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.failed_jobs OWNER TO sail;

--
-- Name: failed_jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.failed_jobs_id_seq OWNER TO sail;

--
-- Name: failed_jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;


--
-- Name: isian_tugas; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.isian_tugas (
    id bigint NOT NULL,
    tugas_id bigint NOT NULL,
    pegawai_id bigint NOT NULL,
    tanggal date NOT NULL,
    selesai boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.isian_tugas OWNER TO sail;

--
-- Name: isian_tugas_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.isian_tugas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.isian_tugas_id_seq OWNER TO sail;

--
-- Name: isian_tugas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.isian_tugas_id_seq OWNED BY public.isian_tugas.id;


--
-- Name: item_pesanan; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.item_pesanan (
    id bigint NOT NULL,
    pesanan_id bigint NOT NULL,
    tiket_id bigint,
    menu_item_id bigint NOT NULL,
    varian_id bigint,
    nama_item character varying(255) NOT NULL,
    nama_varian character varying(255),
    jumlah integer NOT NULL,
    harga_satuan bigint NOT NULL,
    catatan text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.item_pesanan OWNER TO sail;

--
-- Name: item_pesanan_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.item_pesanan_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.item_pesanan_id_seq OWNER TO sail;

--
-- Name: item_pesanan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.item_pesanan_id_seq OWNED BY public.item_pesanan.id;


--
-- Name: job_batches; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);


ALTER TABLE public.job_batches OWNER TO sail;

--
-- Name: jobs; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);


ALTER TABLE public.jobs OWNER TO sail;

--
-- Name: jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.jobs_id_seq OWNER TO sail;

--
-- Name: jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;


--
-- Name: kategori_menu; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.kategori_menu (
    id bigint NOT NULL,
    nama character varying(255) NOT NULL,
    urutan integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.kategori_menu OWNER TO sail;

--
-- Name: kategori_menu_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.kategori_menu_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.kategori_menu_id_seq OWNER TO sail;

--
-- Name: kategori_menu_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.kategori_menu_id_seq OWNED BY public.kategori_menu.id;


--
-- Name: laporan_kerusakan; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.laporan_kerusakan (
    id bigint NOT NULL,
    pelapor_id bigint NOT NULL,
    fasilitas character varying(255) NOT NULL,
    deskripsi text NOT NULL,
    status character varying(255) DEFAULT 'baru'::character varying NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT laporan_kerusakan_status_check CHECK (((status)::text = ANY ((ARRAY['baru'::character varying, 'diproses'::character varying, 'selesai'::character varying])::text[])))
);


ALTER TABLE public.laporan_kerusakan OWNER TO sail;

--
-- Name: laporan_kerusakan_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.laporan_kerusakan_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.laporan_kerusakan_id_seq OWNER TO sail;

--
-- Name: laporan_kerusakan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.laporan_kerusakan_id_seq OWNED BY public.laporan_kerusakan.id;


--
-- Name: log_aktivitas; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.log_aktivitas (
    id bigint NOT NULL,
    pengguna_id bigint,
    aksi character varying(255) NOT NULL,
    entitas character varying(255) NOT NULL,
    entitas_id bigint,
    detail json,
    waktu timestamp(0) without time zone NOT NULL
);


ALTER TABLE public.log_aktivitas OWNER TO sail;

--
-- Name: log_aktivitas_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.log_aktivitas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.log_aktivitas_id_seq OWNER TO sail;

--
-- Name: log_aktivitas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.log_aktivitas_id_seq OWNED BY public.log_aktivitas.id;


--
-- Name: meja; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.meja (
    id bigint NOT NULL,
    nomor character varying(255) NOT NULL,
    kode_qr character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.meja OWNER TO sail;

--
-- Name: meja_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.meja_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.meja_id_seq OWNER TO sail;

--
-- Name: meja_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.meja_id_seq OWNED BY public.meja.id;


--
-- Name: menu_item; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.menu_item (
    id bigint NOT NULL,
    kategori_id bigint NOT NULL,
    nama character varying(255) NOT NULL,
    harga bigint NOT NULL,
    stasiun character varying(255) NOT NULL,
    sold_out boolean DEFAULT false NOT NULL,
    aktif boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT menu_item_stasiun_check CHECK (((stasiun)::text = ANY ((ARRAY['barista'::character varying, 'kitchen'::character varying])::text[])))
);


ALTER TABLE public.menu_item OWNER TO sail;

--
-- Name: menu_item_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.menu_item_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.menu_item_id_seq OWNER TO sail;

--
-- Name: menu_item_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.menu_item_id_seq OWNED BY public.menu_item.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


ALTER TABLE public.migrations OWNER TO sail;

--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.migrations_id_seq OWNER TO sail;

--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: mutasi_stok; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.mutasi_stok (
    id bigint NOT NULL,
    bahan_id bigint NOT NULL,
    jenis character varying(255) NOT NULL,
    jumlah numeric(12,3) NOT NULL,
    pesanan_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT mutasi_stok_jenis_check CHECK (((jenis)::text = ANY ((ARRAY['masuk'::character varying, 'keluar_pesanan'::character varying, 'kembali_batal'::character varying, 'koreksi'::character varying])::text[])))
);


ALTER TABLE public.mutasi_stok OWNER TO sail;

--
-- Name: mutasi_stok_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.mutasi_stok_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.mutasi_stok_id_seq OWNER TO sail;

--
-- Name: mutasi_stok_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.mutasi_stok_id_seq OWNED BY public.mutasi_stok.id;


--
-- Name: notifikasi_telegram; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.notifikasi_telegram (
    id bigint NOT NULL,
    grup character varying(255) NOT NULL,
    tiket_id bigint,
    pesan text NOT NULL,
    status_kirim character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    percobaan integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT notifikasi_telegram_grup_check CHECK (((grup)::text = ANY ((ARRAY['barista'::character varying, 'kitchen'::character varying, 'pramusaji'::character varying, 'pengingat'::character varying])::text[]))),
    CONSTRAINT notifikasi_telegram_status_kirim_check CHECK (((status_kirim)::text = ANY ((ARRAY['pending'::character varying, 'terkirim'::character varying, 'gagal'::character varying])::text[])))
);


ALTER TABLE public.notifikasi_telegram OWNER TO sail;

--
-- Name: notifikasi_telegram_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.notifikasi_telegram_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.notifikasi_telegram_id_seq OWNER TO sail;

--
-- Name: notifikasi_telegram_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.notifikasi_telegram_id_seq OWNED BY public.notifikasi_telegram.id;


--
-- Name: pengaturan; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.pengaturan (
    id bigint NOT NULL,
    kunci character varying(255) NOT NULL,
    nilai text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.pengaturan OWNER TO sail;

--
-- Name: pengaturan_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.pengaturan_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pengaturan_id_seq OWNER TO sail;

--
-- Name: pengaturan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.pengaturan_id_seq OWNED BY public.pengaturan.id;


--
-- Name: pengguna; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.pengguna (
    id bigint NOT NULL,
    nama character varying(255) NOT NULL,
    username character varying(255) NOT NULL,
    role character varying(255) NOT NULL,
    pin_terenkripsi text NOT NULL,
    is_owner_utama boolean DEFAULT false NOT NULL,
    akses_villa boolean DEFAULT false NOT NULL,
    aktif boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT pengguna_role_check CHECK (((role)::text = ANY ((ARRAY['owner'::character varying, 'kasir'::character varying, 'bukti'::character varying, 'barista'::character varying, 'kitchen'::character varying, 'pramusaji'::character varying, 'pegawai'::character varying, 'ob'::character varying, 'villa'::character varying])::text[])))
);


ALTER TABLE public.pengguna OWNER TO sail;

--
-- Name: pengguna_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.pengguna_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pengguna_id_seq OWNER TO sail;

--
-- Name: pengguna_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.pengguna_id_seq OWNED BY public.pengguna.id;


--
-- Name: pesanan; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.pesanan (
    id bigint NOT NULL,
    nomor_pesanan character varying(255) NOT NULL,
    meja_id bigint NOT NULL,
    nama_pemesan character varying(255) NOT NULL,
    sumber character varying(255) NOT NULL,
    status character varying(255) NOT NULL,
    status_bayar character varying(255) NOT NULL,
    metode_bayar character varying(255),
    total bigint NOT NULL,
    sesi_kas_id bigint,
    dibuat_oleh bigint,
    alasan_batal text,
    is_uji boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT pesanan_metode_bayar_check CHECK (((metode_bayar)::text = ANY ((ARRAY['tunai'::character varying, 'transfer'::character varying])::text[]))),
    CONSTRAINT pesanan_status_bayar_check CHECK (((status_bayar)::text = ANY ((ARRAY['belum_bayar'::character varying, 'lunas'::character varying])::text[]))),
    CONSTRAINT pesanan_status_check CHECK (((status)::text = ANY ((ARRAY['menunggu_konfirmasi'::character varying, 'dikonfirmasi'::character varying, 'selesai'::character varying, 'dibatalkan'::character varying])::text[]))),
    CONSTRAINT pesanan_sumber_check CHECK (((sumber)::text = ANY ((ARRAY['qr'::character varying, 'kasir'::character varying])::text[])))
);


ALTER TABLE public.pesanan OWNER TO sail;

--
-- Name: pesanan_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.pesanan_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pesanan_id_seq OWNER TO sail;

--
-- Name: pesanan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.pesanan_id_seq OWNED BY public.pesanan.id;


--
-- Name: resep; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.resep (
    menu_item_id bigint NOT NULL,
    bahan_id bigint NOT NULL,
    jumlah_pakai numeric(12,3) NOT NULL
);


ALTER TABLE public.resep OWNER TO sail;

--
-- Name: sesi_kas; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.sesi_kas (
    id bigint NOT NULL,
    kasir_id bigint NOT NULL,
    modal_awal bigint NOT NULL,
    uang_fisik bigint,
    selisih bigint,
    waktu_buka timestamp(0) without time zone NOT NULL,
    waktu_tutup timestamp(0) without time zone,
    is_uji boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.sesi_kas OWNER TO sail;

--
-- Name: sesi_kas_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.sesi_kas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.sesi_kas_id_seq OWNER TO sail;

--
-- Name: sesi_kas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.sesi_kas_id_seq OWNED BY public.sesi_kas.id;


--
-- Name: sessions; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


ALTER TABLE public.sessions OWNER TO sail;

--
-- Name: sewa_tempat; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.sewa_tempat (
    id bigint NOT NULL,
    penyewa character varying(255) NOT NULL,
    unit character varying(255) NOT NULL,
    tanggal_mulai date NOT NULL,
    tanggal_selesai date NOT NULL,
    tarif bigint NOT NULL,
    dicatat_oleh bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.sewa_tempat OWNER TO sail;

--
-- Name: sewa_tempat_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.sewa_tempat_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.sewa_tempat_id_seq OWNER TO sail;

--
-- Name: sewa_tempat_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.sewa_tempat_id_seq OWNED BY public.sewa_tempat.id;


--
-- Name: tiket; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.tiket (
    id bigint NOT NULL,
    pesanan_id bigint NOT NULL,
    stasiun character varying(255) NOT NULL,
    status character varying(255) NOT NULL,
    waktu_baru timestamp(0) without time zone,
    waktu_diterima timestamp(0) without time zone,
    waktu_diproses timestamp(0) without time zone,
    waktu_siap timestamp(0) without time zone,
    waktu_diantar timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT tiket_stasiun_check CHECK (((stasiun)::text = ANY ((ARRAY['barista'::character varying, 'kitchen'::character varying])::text[]))),
    CONSTRAINT tiket_status_check CHECK (((status)::text = ANY ((ARRAY['baru'::character varying, 'diterima'::character varying, 'diproses'::character varying, 'siap'::character varying, 'diantar'::character varying])::text[])))
);


ALTER TABLE public.tiket OWNER TO sail;

--
-- Name: tiket_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.tiket_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.tiket_id_seq OWNER TO sail;

--
-- Name: tiket_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.tiket_id_seq OWNED BY public.tiket.id;


--
-- Name: transaksi_keuangan; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.transaksi_keuangan (
    id bigint NOT NULL,
    jenis character varying(255) NOT NULL,
    sumber_dana character varying(255) NOT NULL,
    jumlah bigint NOT NULL,
    keterangan text NOT NULL,
    sesi_kas_id bigint,
    dicatat_oleh bigint NOT NULL,
    is_uji boolean DEFAULT false NOT NULL,
    dibatalkan_pada timestamp(0) without time zone,
    alasan_void text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT transaksi_keuangan_jenis_check CHECK (((jenis)::text = ANY ((ARRAY['pengeluaran'::character varying, 'hpp'::character varying, 'modal'::character varying, 'prive'::character varying])::text[]))),
    CONSTRAINT transaksi_keuangan_sumber_dana_check CHECK (((sumber_dana)::text = ANY ((ARRAY['laci_kasir'::character varying, 'rekening_bank'::character varying])::text[])))
);


ALTER TABLE public.transaksi_keuangan OWNER TO sail;

--
-- Name: transaksi_keuangan_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.transaksi_keuangan_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.transaksi_keuangan_id_seq OWNER TO sail;

--
-- Name: transaksi_keuangan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.transaksi_keuangan_id_seq OWNED BY public.transaksi_keuangan.id;


--
-- Name: tugas; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.tugas (
    id bigint NOT NULL,
    judul character varying(255) NOT NULL,
    frekuensi character varying(255) NOT NULL,
    role_target character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT tugas_frekuensi_check CHECK (((frekuensi)::text = ANY ((ARRAY['harian'::character varying, 'pekanan'::character varying, 'bulanan'::character varying, 'per_sewa'::character varying, 'adhoc'::character varying])::text[])))
);


ALTER TABLE public.tugas OWNER TO sail;

--
-- Name: tugas_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.tugas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.tugas_id_seq OWNER TO sail;

--
-- Name: tugas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.tugas_id_seq OWNED BY public.tugas.id;


--
-- Name: ulasan; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.ulasan (
    id bigint NOT NULL,
    item_pesanan_id bigint NOT NULL,
    rating smallint NOT NULL,
    komentar text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.ulasan OWNER TO sail;

--
-- Name: ulasan_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.ulasan_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.ulasan_id_seq OWNER TO sail;

--
-- Name: ulasan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.ulasan_id_seq OWNED BY public.ulasan.id;


--
-- Name: varian_menu; Type: TABLE; Schema: public; Owner: sail
--

CREATE TABLE public.varian_menu (
    id bigint NOT NULL,
    menu_item_id bigint NOT NULL,
    nama character varying(255) NOT NULL,
    tambahan_harga bigint DEFAULT '0'::bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.varian_menu OWNER TO sail;

--
-- Name: varian_menu_id_seq; Type: SEQUENCE; Schema: public; Owner: sail
--

CREATE SEQUENCE public.varian_menu_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.varian_menu_id_seq OWNER TO sail;

--
-- Name: varian_menu_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: sail
--

ALTER SEQUENCE public.varian_menu_id_seq OWNED BY public.varian_menu.id;


--
-- Name: bahan id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.bahan ALTER COLUMN id SET DEFAULT nextval('public.bahan_id_seq'::regclass);


--
-- Name: bukti_transfer id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.bukti_transfer ALTER COLUMN id SET DEFAULT nextval('public.bukti_transfer_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: isian_tugas id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.isian_tugas ALTER COLUMN id SET DEFAULT nextval('public.isian_tugas_id_seq'::regclass);


--
-- Name: item_pesanan id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.item_pesanan ALTER COLUMN id SET DEFAULT nextval('public.item_pesanan_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: kategori_menu id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.kategori_menu ALTER COLUMN id SET DEFAULT nextval('public.kategori_menu_id_seq'::regclass);


--
-- Name: laporan_kerusakan id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.laporan_kerusakan ALTER COLUMN id SET DEFAULT nextval('public.laporan_kerusakan_id_seq'::regclass);


--
-- Name: log_aktivitas id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.log_aktivitas ALTER COLUMN id SET DEFAULT nextval('public.log_aktivitas_id_seq'::regclass);


--
-- Name: meja id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.meja ALTER COLUMN id SET DEFAULT nextval('public.meja_id_seq'::regclass);


--
-- Name: menu_item id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.menu_item ALTER COLUMN id SET DEFAULT nextval('public.menu_item_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: mutasi_stok id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.mutasi_stok ALTER COLUMN id SET DEFAULT nextval('public.mutasi_stok_id_seq'::regclass);


--
-- Name: notifikasi_telegram id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.notifikasi_telegram ALTER COLUMN id SET DEFAULT nextval('public.notifikasi_telegram_id_seq'::regclass);


--
-- Name: pengaturan id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pengaturan ALTER COLUMN id SET DEFAULT nextval('public.pengaturan_id_seq'::regclass);


--
-- Name: pengguna id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pengguna ALTER COLUMN id SET DEFAULT nextval('public.pengguna_id_seq'::regclass);


--
-- Name: pesanan id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pesanan ALTER COLUMN id SET DEFAULT nextval('public.pesanan_id_seq'::regclass);


--
-- Name: sesi_kas id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.sesi_kas ALTER COLUMN id SET DEFAULT nextval('public.sesi_kas_id_seq'::regclass);


--
-- Name: sewa_tempat id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.sewa_tempat ALTER COLUMN id SET DEFAULT nextval('public.sewa_tempat_id_seq'::regclass);


--
-- Name: tiket id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.tiket ALTER COLUMN id SET DEFAULT nextval('public.tiket_id_seq'::regclass);


--
-- Name: transaksi_keuangan id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.transaksi_keuangan ALTER COLUMN id SET DEFAULT nextval('public.transaksi_keuangan_id_seq'::regclass);


--
-- Name: tugas id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.tugas ALTER COLUMN id SET DEFAULT nextval('public.tugas_id_seq'::regclass);


--
-- Name: ulasan id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.ulasan ALTER COLUMN id SET DEFAULT nextval('public.ulasan_id_seq'::regclass);


--
-- Name: varian_menu id; Type: DEFAULT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.varian_menu ALTER COLUMN id SET DEFAULT nextval('public.varian_menu_id_seq'::regclass);


--
-- Data for Name: bahan; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.bahan (id, nama, satuan, stok, stok_minimum, harga_satuan, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: bukti_transfer; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.bukti_transfer (id, pesanan_id, path_file, diunggah_oleh, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: cache; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.cache (key, value, expiration) FROM stdin;
menu-teras-cache-b7ad7f2b04bd98f199a2b8c016e37e66c831b866:timer	i:1797014377;	1797014377
menu-teras-cache-b7ad7f2b04bd98f199a2b8c016e37e66c831b866	i:2;	1797014377
\.


--
-- Data for Name: cache_locks; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.cache_locks (key, owner, expiration) FROM stdin;
\.


--
-- Data for Name: failed_jobs; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.failed_jobs (id, uuid, connection, queue, payload, exception, failed_at) FROM stdin;
\.


--
-- Data for Name: isian_tugas; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.isian_tugas (id, tugas_id, pegawai_id, tanggal, selesai, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: item_pesanan; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.item_pesanan (id, pesanan_id, tiket_id, menu_item_id, varian_id, nama_item, nama_varian, jumlah, harga_satuan, catatan, created_at, updated_at) FROM stdin;
1	1	\N	3	7	Matcha Latte	Iced	1	27000	\N	2026-12-12 01:27:31	2026-12-12 01:27:31
2	1	\N	4	8	Lychee Tea	Iced	1	20000	\N	2026-12-12 01:27:31	2026-12-12 01:27:31
3	1	\N	10	20	Pisang Bakar Cokelat Keju	Original	1	22000	jangan pakai pisang	2026-12-12 01:27:31	2026-12-12 01:27:31
\.


--
-- Data for Name: job_batches; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.job_batches (id, name, total_jobs, pending_jobs, failed_jobs, failed_job_ids, options, cancelled_at, created_at, finished_at) FROM stdin;
\.


--
-- Data for Name: jobs; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.jobs (id, queue, payload, attempts, reserved_at, available_at, created_at) FROM stdin;
\.


--
-- Data for Name: kategori_menu; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.kategori_menu (id, nama, urutan, created_at, updated_at) FROM stdin;
1	Kopi & Minuman	1	2026-12-12 01:20:06	2026-12-12 01:20:06
2	Makanan Utama	2	2026-12-12 01:20:06	2026-12-12 01:20:06
3	Camilan	3	2026-12-12 01:20:06	2026-12-12 01:20:06
\.


--
-- Data for Name: laporan_kerusakan; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.laporan_kerusakan (id, pelapor_id, fasilitas, deskripsi, status, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: log_aktivitas; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.log_aktivitas (id, pengguna_id, aksi, entitas, entitas_id, detail, waktu) FROM stdin;
1	\N	buat_pesanan	pesanan	1	{"nomor_pesanan":"ORD-0101","meja_id":1,"sumber":"qr","total":69000}	2026-12-12 01:27:31
\.


--
-- Data for Name: meja; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.meja (id, nomor, kode_qr, created_at, updated_at) FROM stdin;
1	1	sstUQX4dft3X6x4r	2026-12-12 01:20:06	2026-12-12 01:20:06
2	2	OdEg62V8EuA94cIh	2026-12-12 01:20:06	2026-12-12 01:20:06
3	3	vAjhpUpc5uahUFvp	2026-12-12 01:20:06	2026-12-12 01:20:06
4	4	D603YYxJNpV1QF5Q	2026-12-12 01:20:06	2026-12-12 01:20:06
5	5	lcD7cNz8tgA1vVUu	2026-12-12 01:20:06	2026-12-12 01:20:06
6	6	Lfzo71dEzFDwo7rC	2026-12-12 01:20:06	2026-12-12 01:20:06
7	7	Y4KyamMXHYzltUun	2026-12-12 01:20:06	2026-12-12 01:20:06
8	8	EyBkYkxvYPc2N7Al	2026-12-12 01:20:06	2026-12-12 01:20:06
9	9	UZf0bi8b115glcFe	2026-12-12 01:20:06	2026-12-12 01:20:06
10	10	lAsjZSYCd4oUXD0Q	2026-12-12 01:20:06	2026-12-12 01:20:06
\.


--
-- Data for Name: menu_item; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.menu_item (id, kategori_id, nama, harga, stasiun, sold_out, aktif, created_at, updated_at) FROM stdin;
1	1	Es Kopi Susu Teras	22000	barista	f	t	2026-12-12 01:20:06	2026-12-12 01:20:06
2	1	Americano	18000	barista	f	t	2026-12-12 01:20:06	2026-12-12 01:20:06
3	1	Matcha Latte	25000	barista	f	t	2026-12-12 01:20:06	2026-12-12 01:20:06
4	1	Lychee Tea	20000	barista	f	t	2026-12-12 01:20:06	2026-12-12 01:20:06
5	2	Nasi Goreng Teras	32000	kitchen	f	t	2026-12-12 01:20:06	2026-12-12 01:20:06
6	2	Mie Goreng Jawa	28000	kitchen	f	t	2026-12-12 01:20:06	2026-12-12 01:20:06
7	2	Chicken Katsu Bowl	35000	kitchen	f	t	2026-12-12 01:20:06	2026-12-12 01:20:06
8	2	Ayam Geprek Sambal Bawang	30000	kitchen	f	t	2026-12-12 01:20:06	2026-12-12 01:20:06
9	3	Kentang Goreng	18000	kitchen	f	t	2026-12-12 01:20:06	2026-12-12 01:20:06
10	3	Pisang Bakar Cokelat Keju	22000	kitchen	f	t	2026-12-12 01:20:06	2026-12-12 01:20:06
\.


--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.migrations (id, migration, batch) FROM stdin;
1	0001_01_01_000000_create_sessions_table	1
2	0001_01_01_000001_create_cache_table	1
3	0001_01_01_000002_create_jobs_table	1
4	2026_11_30_000001_create_pengguna_table	1
5	2026_11_30_000002_create_pengaturan_table	1
6	2026_11_30_000003_create_kategori_menu_table	1
7	2026_11_30_000004_create_menu_item_table	1
8	2026_11_30_000005_create_varian_menu_table	1
9	2026_11_30_000006_create_meja_table	1
10	2026_11_30_000007_create_sesi_kas_table	1
11	2026_11_30_000008_create_pesanan_table	1
12	2026_11_30_000009_create_tiket_table	1
13	2026_11_30_000010_create_item_pesanan_table	1
14	2026_11_30_000011_create_bukti_transfer_table	1
15	2026_11_30_000012_create_ulasan_table	1
16	2026_11_30_000013_create_transaksi_keuangan_table	1
17	2026_11_30_000014_create_bahan_table	1
18	2026_11_30_000015_create_resep_table	1
19	2026_11_30_000016_create_mutasi_stok_table	1
20	2026_11_30_000017_create_tugas_table	1
21	2026_11_30_000018_create_isian_tugas_table	1
22	2026_11_30_000019_create_laporan_kerusakan_table	1
23	2026_11_30_000020_create_sewa_tempat_table	1
24	2026_11_30_000021_create_log_aktivitas_table	1
25	2026_11_30_000022_create_notifikasi_telegram_table	1
\.


--
-- Data for Name: mutasi_stok; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.mutasi_stok (id, bahan_id, jenis, jumlah, pesanan_id, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: notifikasi_telegram; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.notifikasi_telegram (id, grup, tiket_id, pesan, status_kirim, percobaan, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: pengaturan; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.pengaturan (id, kunci, nilai, created_at, updated_at) FROM stdin;
1	jam_buka	08:00	2026-12-12 01:20:05	2026-12-12 01:20:05
2	ambang_timer_kuning	5	2026-12-12 01:20:05	2026-12-12 01:20:05
3	ambang_timer_merah	10	2026-12-12 01:20:05	2026-12-12 01:20:05
4	ambang_pesanan_nyangkut	15	2026-12-12 01:20:05	2026-12-12 01:20:05
5	token_telegram		2026-12-12 01:20:05	2026-12-12 01:20:05
6	telegram_chat_id_barista		2026-12-12 01:20:05	2026-12-12 01:20:05
7	telegram_chat_id_kitchen		2026-12-12 01:20:05	2026-12-12 01:20:05
8	telegram_chat_id_pramusaji		2026-12-12 01:20:05	2026-12-12 01:20:05
9	telegram_chat_id_pengingat		2026-12-12 01:20:05	2026-12-12 01:20:05
10	nomor_pesanan_terakhir	101	2026-12-12 01:20:05	2026-12-12 01:27:31
\.


--
-- Data for Name: pengguna; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.pengguna (id, nama, username, role, pin_terenkripsi, is_owner_utama, akses_villa, aktif, created_at, updated_at) FROM stdin;
1	Owner Utama	owner	owner	eyJpdiI6Im9seWZoWkhpNWxnL1kyanJ6L0FNa3c9PSIsInZhbHVlIjoiVTJ2Z1k3bU93N24wMVRYZTdhSVZ3UT09IiwibWFjIjoiYjZhMzM2MDI3MzdkOTYzYzAxYzNlYjRiYWQxOGJjZTk2NWUyNTE4YzQ5ZjE2ZjUzOTg0NzY3OTRkODJmZGMwMCIsInRhZyI6IiJ9	t	t	t	2026-12-12 01:20:05	2026-12-12 01:20:05
2	Kasir Teras	kasir	kasir	eyJpdiI6Im8zOGdsU0JvWlhUdm5CcUkxK1h6VGc9PSIsInZhbHVlIjoiT1o0UGE3dFBjY3M2emxOSGpoajZLZz09IiwibWFjIjoiOGYzZWY3MmM3NTI5NDZkNzU1OWZhNDY5Y2M5NGUzOWI2YjgzNTYxNGQ4YmM2Nzc4YzU5ZDg1NjE0NGU4YzJhZiIsInRhZyI6IiJ9	f	f	t	2026-12-12 01:20:05	2026-12-12 01:20:05
3	HP Kasir	bukti	bukti	eyJpdiI6Ild1S1lSSStqMTdCNFMzOVlLeHBMNmc9PSIsInZhbHVlIjoiUDZVN3F1TzFhaklKUXpReWVub3grZz09IiwibWFjIjoiM2NjYzJhMjZjOWYwM2M3ZjBiOTJkZjE5ZTgwZjAyMTRiNzViYzFhNDgxNjhhYWE5MzFhY2MxZGY3ODdmNWM2YiIsInRhZyI6IiJ9	f	f	t	2026-12-12 01:20:05	2026-12-12 01:20:05
4	Barista Teras	barista	barista	eyJpdiI6InVDbEZUVGd6TmlNemRMRWZEdDlaU3c9PSIsInZhbHVlIjoiMXdQZEtQYWVNcmlXZjZEaGZyOThsUT09IiwibWFjIjoiN2E5MTQ4NmQ5ODYyNWFmZDU3OWRiZDk0ODkyYWI3ZDJjZDNjZmZmYzM1NDM0MmZiNzFkMGY5MDU2ZGYzNTA1ZiIsInRhZyI6IiJ9	f	f	t	2026-12-12 01:20:05	2026-12-12 01:20:05
5	Kitchen Teras	kitchen	kitchen	eyJpdiI6InZUTGFaWlc3bklPU2lPS2xONUJiNXc9PSIsInZhbHVlIjoicStkRytJeWMxT0RlakM0dS9NUVdWdz09IiwibWFjIjoiMjg0NmJhYWQ1YTliNDE4NGQ2OWMyYTQ3OGE1MjA2OTM2MDU0NmRhOGQ2NDMwNTE5ZjQ0NTI3Y2MzNWU3N2Q0NSIsInRhZyI6IiJ9	f	f	t	2026-12-12 01:20:05	2026-12-12 01:20:05
6	Pramusaji Teras	pramusaji	pramusaji	eyJpdiI6IkN6NnZkY2dqa2lWT3JldzlKMVh6RWc9PSIsInZhbHVlIjoiNnlxN3ZQdFRvbkJETUtSRGNFOHprUT09IiwibWFjIjoiNTViOGM5OGI0NTU5YjA3OTQwZDQ3YzNjM2FhOTQzZTFkOWI4NmI3M2M5NjYxYjM5Nzc0MzY0ZGQ0ZDU5NzhjNyIsInRhZyI6IiJ9	f	f	t	2026-12-12 01:20:05	2026-12-12 01:20:05
7	Pegawai Teras	pegawai	pegawai	eyJpdiI6InlxMGMvbXM0OWNwSW93Wk1XaXcrc1E9PSIsInZhbHVlIjoiZ2pncHNtL3U3NWwwdEhSNElOcW1tdz09IiwibWFjIjoiMzUzOGY5NDNiOGViZWQzOWVjNDQ2ZTdkODc2NGRiZWU2OWU0NWU5NGI3ZWFmOTM2ZWZjNWY2ZDM0NGQ3ODFhYiIsInRhZyI6IiJ9	f	f	t	2026-12-12 01:20:05	2026-12-12 01:20:05
8	OB Teras	ob	ob	eyJpdiI6IlZRUUdNUnhkUnpHZHhFTTVRU0FEZ2c9PSIsInZhbHVlIjoiancxd1NYaC9UemdIMUowSWlNaHNrZz09IiwibWFjIjoiZDEyNDgwMTk2ZWU5Nzc2NTM5ZDRlYWMwZWFlMjNkZWJkMGQ1YjY4NTIxNjhkNTFmMGRiNjE4MDc0YTg2YzAwMyIsInRhZyI6IiJ9	f	f	t	2026-12-12 01:20:05	2026-12-12 01:20:05
9	Staf Villa	villa	villa	eyJpdiI6IitMb25wRWZDYmROV3hySVV0SFJGNUE9PSIsInZhbHVlIjoiaGhRZDVIc2VJanhEeDRCa1ExRHhTZz09IiwibWFjIjoiYjM3NThmNTRhZDAyMDBmNGIxN2RlNTQ4ZTk1NWQxYTg4M2RkNjgwNjgzY2IxYTU4ZjJjY2Y2ZjFjNjQ5YTlkNSIsInRhZyI6IiJ9	f	t	t	2026-12-12 01:20:06	2026-12-12 01:20:06
\.


--
-- Data for Name: pesanan; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.pesanan (id, nomor_pesanan, meja_id, nama_pemesan, sumber, status, status_bayar, metode_bayar, total, sesi_kas_id, dibuat_oleh, alasan_batal, is_uji, created_at, updated_at) FROM stdin;
1	ORD-0101	1	immanoel	qr	menunggu_konfirmasi	belum_bayar	\N	69000	\N	\N	\N	f	2026-12-12 01:27:31	2026-12-12 01:27:31
\.


--
-- Data for Name: resep; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.resep (menu_item_id, bahan_id, jumlah_pakai) FROM stdin;
\.


--
-- Data for Name: sesi_kas; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.sesi_kas (id, kasir_id, modal_awal, uang_fisik, selisih, waktu_buka, waktu_tutup, is_uji, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: sessions; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.sessions (id, user_id, ip_address, user_agent, payload, last_activity) FROM stdin;
xmgBGTQH0Vh2FYHpOHxUmDBb3NtKJ1ciRPkH39mV	\N	172.18.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36	eyJfdG9rZW4iOiJyRXVMdGZUSlVWZ1daSDh2NXJPSlk0VFQ5a3F0RlZZQlRoRzNQVDh0IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdFwvP21lamE9MTEiLCJyb3V0ZSI6ImhvbWUifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJwZXNhbmFuX3FyX2lkcyI6WzFdfQ==	1797014322
\.


--
-- Data for Name: sewa_tempat; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.sewa_tempat (id, penyewa, unit, tanggal_mulai, tanggal_selesai, tarif, dicatat_oleh, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: tiket; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.tiket (id, pesanan_id, stasiun, status, waktu_baru, waktu_diterima, waktu_diproses, waktu_siap, waktu_diantar, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: transaksi_keuangan; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.transaksi_keuangan (id, jenis, sumber_dana, jumlah, keterangan, sesi_kas_id, dicatat_oleh, is_uji, dibatalkan_pada, alasan_void, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: tugas; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.tugas (id, judul, frekuensi, role_target, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: ulasan; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.ulasan (id, item_pesanan_id, rating, komentar, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: varian_menu; Type: TABLE DATA; Schema: public; Owner: sail
--

COPY public.varian_menu (id, menu_item_id, nama, tambahan_harga, created_at, updated_at) FROM stdin;
1	1	Reguler	0	2026-12-12 01:20:06	2026-12-12 01:20:06
2	1	Large	5000	2026-12-12 01:20:06	2026-12-12 01:20:06
3	1	Oat Milk	8000	2026-12-12 01:20:06	2026-12-12 01:20:06
4	2	Hot	0	2026-12-12 01:20:06	2026-12-12 01:20:06
5	2	Iced	2000	2026-12-12 01:20:06	2026-12-12 01:20:06
6	3	Hot	0	2026-12-12 01:20:06	2026-12-12 01:20:06
7	3	Iced	2000	2026-12-12 01:20:06	2026-12-12 01:20:06
8	4	Iced	0	2026-12-12 01:20:06	2026-12-12 01:20:06
9	5	Original	0	2026-12-12 01:20:06	2026-12-12 01:20:06
10	5	Pedas	0	2026-12-12 01:20:06	2026-12-12 01:20:06
11	5	Extra Telur	5000	2026-12-12 01:20:06	2026-12-12 01:20:06
12	6	Original	0	2026-12-12 01:20:06	2026-12-12 01:20:06
13	6	Pedas	0	2026-12-12 01:20:06	2026-12-12 01:20:06
14	7	Teriyaki	0	2026-12-12 01:20:06	2026-12-12 01:20:06
15	7	Sambal Matah	3000	2026-12-12 01:20:06	2026-12-12 01:20:06
16	8	Level 1	0	2026-12-12 01:20:06	2026-12-12 01:20:06
17	8	Level 3	0	2026-12-12 01:20:06	2026-12-12 01:20:06
18	9	Original	0	2026-12-12 01:20:06	2026-12-12 01:20:06
19	9	Keju	4000	2026-12-12 01:20:06	2026-12-12 01:20:06
20	10	Original	0	2026-12-12 01:20:06	2026-12-12 01:20:06
21	10	Tambah Es Krim	6000	2026-12-12 01:20:06	2026-12-12 01:20:06
\.


--
-- Name: bahan_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.bahan_id_seq', 1, false);


--
-- Name: bukti_transfer_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.bukti_transfer_id_seq', 1, false);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.failed_jobs_id_seq', 1, false);


--
-- Name: isian_tugas_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.isian_tugas_id_seq', 1, false);


--
-- Name: item_pesanan_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.item_pesanan_id_seq', 3, true);


--
-- Name: jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.jobs_id_seq', 1, false);


--
-- Name: kategori_menu_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.kategori_menu_id_seq', 3, true);


--
-- Name: laporan_kerusakan_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.laporan_kerusakan_id_seq', 1, false);


--
-- Name: log_aktivitas_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.log_aktivitas_id_seq', 1, true);


--
-- Name: meja_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.meja_id_seq', 10, true);


--
-- Name: menu_item_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.menu_item_id_seq', 10, true);


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.migrations_id_seq', 25, true);


--
-- Name: mutasi_stok_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.mutasi_stok_id_seq', 1, false);


--
-- Name: notifikasi_telegram_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.notifikasi_telegram_id_seq', 1, false);


--
-- Name: pengaturan_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.pengaturan_id_seq', 10, true);


--
-- Name: pengguna_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.pengguna_id_seq', 9, true);


--
-- Name: pesanan_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.pesanan_id_seq', 1, true);


--
-- Name: sesi_kas_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.sesi_kas_id_seq', 1, false);


--
-- Name: sewa_tempat_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.sewa_tempat_id_seq', 1, false);


--
-- Name: tiket_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.tiket_id_seq', 1, false);


--
-- Name: transaksi_keuangan_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.transaksi_keuangan_id_seq', 1, false);


--
-- Name: tugas_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.tugas_id_seq', 1, false);


--
-- Name: ulasan_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.ulasan_id_seq', 1, false);


--
-- Name: varian_menu_id_seq; Type: SEQUENCE SET; Schema: public; Owner: sail
--

SELECT pg_catalog.setval('public.varian_menu_id_seq', 21, true);


--
-- Name: bahan bahan_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.bahan
    ADD CONSTRAINT bahan_pkey PRIMARY KEY (id);


--
-- Name: bukti_transfer bukti_transfer_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.bukti_transfer
    ADD CONSTRAINT bukti_transfer_pkey PRIMARY KEY (id);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: failed_jobs failed_jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);


--
-- Name: isian_tugas isian_tugas_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.isian_tugas
    ADD CONSTRAINT isian_tugas_pkey PRIMARY KEY (id);


--
-- Name: item_pesanan item_pesanan_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.item_pesanan
    ADD CONSTRAINT item_pesanan_pkey PRIMARY KEY (id);


--
-- Name: job_batches job_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);


--
-- Name: jobs jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);


--
-- Name: kategori_menu kategori_menu_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.kategori_menu
    ADD CONSTRAINT kategori_menu_pkey PRIMARY KEY (id);


--
-- Name: laporan_kerusakan laporan_kerusakan_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.laporan_kerusakan
    ADD CONSTRAINT laporan_kerusakan_pkey PRIMARY KEY (id);


--
-- Name: log_aktivitas log_aktivitas_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.log_aktivitas
    ADD CONSTRAINT log_aktivitas_pkey PRIMARY KEY (id);


--
-- Name: meja meja_kode_qr_unique; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.meja
    ADD CONSTRAINT meja_kode_qr_unique UNIQUE (kode_qr);


--
-- Name: meja meja_nomor_unique; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.meja
    ADD CONSTRAINT meja_nomor_unique UNIQUE (nomor);


--
-- Name: meja meja_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.meja
    ADD CONSTRAINT meja_pkey PRIMARY KEY (id);


--
-- Name: menu_item menu_item_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.menu_item
    ADD CONSTRAINT menu_item_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: mutasi_stok mutasi_stok_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.mutasi_stok
    ADD CONSTRAINT mutasi_stok_pkey PRIMARY KEY (id);


--
-- Name: notifikasi_telegram notifikasi_telegram_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.notifikasi_telegram
    ADD CONSTRAINT notifikasi_telegram_pkey PRIMARY KEY (id);


--
-- Name: pengaturan pengaturan_kunci_unique; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pengaturan
    ADD CONSTRAINT pengaturan_kunci_unique UNIQUE (kunci);


--
-- Name: pengaturan pengaturan_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pengaturan
    ADD CONSTRAINT pengaturan_pkey PRIMARY KEY (id);


--
-- Name: pengguna pengguna_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pengguna
    ADD CONSTRAINT pengguna_pkey PRIMARY KEY (id);


--
-- Name: pengguna pengguna_username_unique; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pengguna
    ADD CONSTRAINT pengguna_username_unique UNIQUE (username);


--
-- Name: pesanan pesanan_nomor_pesanan_unique; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT pesanan_nomor_pesanan_unique UNIQUE (nomor_pesanan);


--
-- Name: pesanan pesanan_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT pesanan_pkey PRIMARY KEY (id);


--
-- Name: resep resep_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.resep
    ADD CONSTRAINT resep_pkey PRIMARY KEY (menu_item_id, bahan_id);


--
-- Name: sesi_kas sesi_kas_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.sesi_kas
    ADD CONSTRAINT sesi_kas_pkey PRIMARY KEY (id);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: sewa_tempat sewa_tempat_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.sewa_tempat
    ADD CONSTRAINT sewa_tempat_pkey PRIMARY KEY (id);


--
-- Name: tiket tiket_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.tiket
    ADD CONSTRAINT tiket_pkey PRIMARY KEY (id);


--
-- Name: transaksi_keuangan transaksi_keuangan_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.transaksi_keuangan
    ADD CONSTRAINT transaksi_keuangan_pkey PRIMARY KEY (id);


--
-- Name: tugas tugas_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.tugas
    ADD CONSTRAINT tugas_pkey PRIMARY KEY (id);


--
-- Name: ulasan ulasan_item_pesanan_id_unique; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.ulasan
    ADD CONSTRAINT ulasan_item_pesanan_id_unique UNIQUE (item_pesanan_id);


--
-- Name: ulasan ulasan_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.ulasan
    ADD CONSTRAINT ulasan_pkey PRIMARY KEY (id);


--
-- Name: varian_menu varian_menu_pkey; Type: CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.varian_menu
    ADD CONSTRAINT varian_menu_pkey PRIMARY KEY (id);


--
-- Name: cache_expiration_index; Type: INDEX; Schema: public; Owner: sail
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);


--
-- Name: cache_locks_expiration_index; Type: INDEX; Schema: public; Owner: sail
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);


--
-- Name: failed_jobs_connection_queue_failed_at_index; Type: INDEX; Schema: public; Owner: sail
--

CREATE INDEX failed_jobs_connection_queue_failed_at_index ON public.failed_jobs USING btree (connection, queue, failed_at);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: sail
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: log_aktivitas_entitas_entitas_id_index; Type: INDEX; Schema: public; Owner: sail
--

CREATE INDEX log_aktivitas_entitas_entitas_id_index ON public.log_aktivitas USING btree (entitas, entitas_id);


--
-- Name: pesanan_created_at_index; Type: INDEX; Schema: public; Owner: sail
--

CREATE INDEX pesanan_created_at_index ON public.pesanan USING btree (created_at);


--
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: sail
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: sail
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- Name: tiket_stasiun_status_index; Type: INDEX; Schema: public; Owner: sail
--

CREATE INDEX tiket_stasiun_status_index ON public.tiket USING btree (stasiun, status);


--
-- Name: bukti_transfer bukti_transfer_diunggah_oleh_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.bukti_transfer
    ADD CONSTRAINT bukti_transfer_diunggah_oleh_foreign FOREIGN KEY (diunggah_oleh) REFERENCES public.pengguna(id);


--
-- Name: bukti_transfer bukti_transfer_pesanan_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.bukti_transfer
    ADD CONSTRAINT bukti_transfer_pesanan_id_foreign FOREIGN KEY (pesanan_id) REFERENCES public.pesanan(id) ON DELETE CASCADE;


--
-- Name: isian_tugas isian_tugas_pegawai_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.isian_tugas
    ADD CONSTRAINT isian_tugas_pegawai_id_foreign FOREIGN KEY (pegawai_id) REFERENCES public.pengguna(id);


--
-- Name: isian_tugas isian_tugas_tugas_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.isian_tugas
    ADD CONSTRAINT isian_tugas_tugas_id_foreign FOREIGN KEY (tugas_id) REFERENCES public.tugas(id) ON DELETE CASCADE;


--
-- Name: item_pesanan item_pesanan_menu_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.item_pesanan
    ADD CONSTRAINT item_pesanan_menu_item_id_foreign FOREIGN KEY (menu_item_id) REFERENCES public.menu_item(id);


--
-- Name: item_pesanan item_pesanan_pesanan_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.item_pesanan
    ADD CONSTRAINT item_pesanan_pesanan_id_foreign FOREIGN KEY (pesanan_id) REFERENCES public.pesanan(id) ON DELETE CASCADE;


--
-- Name: item_pesanan item_pesanan_tiket_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.item_pesanan
    ADD CONSTRAINT item_pesanan_tiket_id_foreign FOREIGN KEY (tiket_id) REFERENCES public.tiket(id) ON DELETE SET NULL;


--
-- Name: item_pesanan item_pesanan_varian_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.item_pesanan
    ADD CONSTRAINT item_pesanan_varian_id_foreign FOREIGN KEY (varian_id) REFERENCES public.varian_menu(id) ON DELETE SET NULL;


--
-- Name: laporan_kerusakan laporan_kerusakan_pelapor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.laporan_kerusakan
    ADD CONSTRAINT laporan_kerusakan_pelapor_id_foreign FOREIGN KEY (pelapor_id) REFERENCES public.pengguna(id);


--
-- Name: log_aktivitas log_aktivitas_pengguna_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.log_aktivitas
    ADD CONSTRAINT log_aktivitas_pengguna_id_foreign FOREIGN KEY (pengguna_id) REFERENCES public.pengguna(id) ON DELETE SET NULL;


--
-- Name: menu_item menu_item_kategori_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.menu_item
    ADD CONSTRAINT menu_item_kategori_id_foreign FOREIGN KEY (kategori_id) REFERENCES public.kategori_menu(id) ON DELETE CASCADE;


--
-- Name: mutasi_stok mutasi_stok_bahan_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.mutasi_stok
    ADD CONSTRAINT mutasi_stok_bahan_id_foreign FOREIGN KEY (bahan_id) REFERENCES public.bahan(id) ON DELETE CASCADE;


--
-- Name: mutasi_stok mutasi_stok_pesanan_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.mutasi_stok
    ADD CONSTRAINT mutasi_stok_pesanan_id_foreign FOREIGN KEY (pesanan_id) REFERENCES public.pesanan(id) ON DELETE SET NULL;


--
-- Name: notifikasi_telegram notifikasi_telegram_tiket_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.notifikasi_telegram
    ADD CONSTRAINT notifikasi_telegram_tiket_id_foreign FOREIGN KEY (tiket_id) REFERENCES public.tiket(id) ON DELETE SET NULL;


--
-- Name: pesanan pesanan_dibuat_oleh_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT pesanan_dibuat_oleh_foreign FOREIGN KEY (dibuat_oleh) REFERENCES public.pengguna(id) ON DELETE SET NULL;


--
-- Name: pesanan pesanan_meja_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT pesanan_meja_id_foreign FOREIGN KEY (meja_id) REFERENCES public.meja(id);


--
-- Name: pesanan pesanan_sesi_kas_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT pesanan_sesi_kas_id_foreign FOREIGN KEY (sesi_kas_id) REFERENCES public.sesi_kas(id) ON DELETE SET NULL;


--
-- Name: resep resep_bahan_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.resep
    ADD CONSTRAINT resep_bahan_id_foreign FOREIGN KEY (bahan_id) REFERENCES public.bahan(id) ON DELETE CASCADE;


--
-- Name: resep resep_menu_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.resep
    ADD CONSTRAINT resep_menu_item_id_foreign FOREIGN KEY (menu_item_id) REFERENCES public.menu_item(id) ON DELETE CASCADE;


--
-- Name: sesi_kas sesi_kas_kasir_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.sesi_kas
    ADD CONSTRAINT sesi_kas_kasir_id_foreign FOREIGN KEY (kasir_id) REFERENCES public.pengguna(id);


--
-- Name: sewa_tempat sewa_tempat_dicatat_oleh_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.sewa_tempat
    ADD CONSTRAINT sewa_tempat_dicatat_oleh_foreign FOREIGN KEY (dicatat_oleh) REFERENCES public.pengguna(id);


--
-- Name: tiket tiket_pesanan_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.tiket
    ADD CONSTRAINT tiket_pesanan_id_foreign FOREIGN KEY (pesanan_id) REFERENCES public.pesanan(id) ON DELETE CASCADE;


--
-- Name: transaksi_keuangan transaksi_keuangan_dicatat_oleh_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.transaksi_keuangan
    ADD CONSTRAINT transaksi_keuangan_dicatat_oleh_foreign FOREIGN KEY (dicatat_oleh) REFERENCES public.pengguna(id);


--
-- Name: transaksi_keuangan transaksi_keuangan_sesi_kas_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.transaksi_keuangan
    ADD CONSTRAINT transaksi_keuangan_sesi_kas_id_foreign FOREIGN KEY (sesi_kas_id) REFERENCES public.sesi_kas(id) ON DELETE SET NULL;


--
-- Name: ulasan ulasan_item_pesanan_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.ulasan
    ADD CONSTRAINT ulasan_item_pesanan_id_foreign FOREIGN KEY (item_pesanan_id) REFERENCES public.item_pesanan(id) ON DELETE CASCADE;


--
-- Name: varian_menu varian_menu_menu_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: sail
--

ALTER TABLE ONLY public.varian_menu
    ADD CONSTRAINT varian_menu_menu_item_id_foreign FOREIGN KEY (menu_item_id) REFERENCES public.menu_item(id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict zyyKcDXtg2MOgCV7hgfvgbsKhymSJPZUq5Fh35MMgQMyGx0yE7BWStM6RbQtMVb

