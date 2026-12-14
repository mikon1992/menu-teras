# Daftar Uji Acceptance Criteria (AC-01 s.d. AC-37) — Menu Teras

Seluruh pengujian otomatis dijalankan menggunakan database PostgreSQL `testing` melalui perintah `sail artisan test`.

| ID | Skenario | Nama Test | Status |
|---|---|---|---|
| AC-01 | Pelanggan membuka `GET /?meja=X` tanpa login, tampil menu mobile-first dengan kategori, varian, dan jam buka | `PesananDanMenuTest::test_ac01_pelanggan_scan_qr_meja_tampil_menu_mobile_first_tanpa_login` | Lulus |
| AC-02 | Meja tidak terdaftar menampilkan "Meja tidak dikenal" tanpa form; item `sold_out` tampil "Habis" nonaktif | `PesananDanMenuTest::test_ac02_halaman_publik_meja_tidak_dikenal_dan_tampilan_menu_sold_out` | Lulus |
| AC-03 | Validasi BR-01: pesanan ditolak jika 0 item atau nama pemesan kosong | `PesananDanMenuTest::test_ac03_br01_pesanan_wajib_minimal_satu_item_dan_nama_pemesan` | Lulus |
| AC-04 | Validasi BR-02: pesanan ditolak jika mengandung item `sold_out` saat dikirim | `PesananDanMenuTest::test_ac04_br02_menolak_item_sold_out_saat_dikirim` | Lulus |
| AC-05 | `OrderService::buat()` membuat nomor berurutan unik dan membekukan harga/nama; pesanan belum lunas tidak membuat tiket | `PesananDanMenuTest::test_ac05_order_service_buat_nomor_berurutan_bekukan_harga_dan_status_sesuai_sumber` | Lulus |
| AC-06 | `CashierService::terimaPembayaran()` membuat tiket per stasiun dan mengisi `item_pesanan.tiket_id` setelah pembayaran diterima | `PesananDanMenuTest::test_ac06_pembayaran_membuat_tiket_per_stasiun_dan_isi_tiket_id` | Lulus |
| AC-07 | Pelanggan dapat ubah/batal sebelum dibayar dan ditolak setelah pembayaran; pesanan yang sedang diproses juga tidak dapat dibatalkan pelanggan | `PesananDanMenuTest::test_ac07_pelanggan_bisa_ubah_dan_batal_selama_pesanan_belum_dibayar` & `test_ac07_pelanggan_ditolak_jika_tiket_sudah_diterima_meski_kurang_dari_1_menit` | Lulus |
| AC-08 | Kasir menerima pembayaran tunai/transfer/QRIS dengan versi pesanan; pemindaian dan pencarian kode pendek hanya tersedia setelah login | `PesananDanMenuTest::test_ac08_kasir_menerima_pembayaran_transfer_dan_tunai` & `PesananPembayaranTest` | Lulus |
| AC-09 | Barista membuka halaman Kasir ditolak (`403`) dan tercatat ke `log_aktivitas` | `AutentikasiDanAksesTest::test_ac09_barista_buka_halaman_kasir_ditolak_403_dan_tercatat` | Lulus |
| AC-10 | Role `bukti` dan `kasir` berhasil mengunggah foto bukti transfer (jpg/png/webp <= 5 MB) ke storage server | `KasDanBuktiTransferTest::test_ac10_unggah_bukti_transfer_berhasil_role_bukti_dan_kasir` | Lulus |
| AC-11 | BR-07: tutup kas ditolak bila masih ada pesanan transfer lunas tanpa bukti transfer, dan berhasil setelah bukti diunggah | `KasDanBuktiTransferTest::test_ac11_br07_tutup_kas_ditolak_jika_ada_transfer_lunas_tanpa_bukti` | Lulus |
| AC-12 | Unggah bukti transfer ditolak bila nomor pesanan tidak valid, bukan transfer, format salah, atau > 5 MB | `KasDanBuktiTransferTest::test_ac12_tolak_unggah_bukti_jika_pesanan_tidak_valid_bukan_transfer_atau_file_tidak_sesuai` | Lulus |
| AC-13 | Perubahan `sold_out` oleh Kasir langsung tampil di halaman pelanggan pada pemuatan berikutnya | `PesananDanMenuTest::test_ac13_perubahan_sold_out_oleh_kasir_tampil_di_halaman_pelanggan` | Lulus |
| AC-14 | Perhitungan `saldoSeharusnya`, `selisih`, dan sesi tutup kas tidak dapat diubah kembali (BR-08) | `KasDanBuktiTransferTest::test_ac14_perhitungan_saldo_seharusnya_selisih_dan_sesi_tertutup_terkunci` | Lulus |
| AC-15 | BR-08: hanya boleh ada satu sesi kas terbuka pada satu waktu | `KasDanBuktiTransferTest::test_ac15_br08_hanya_satu_sesi_kas_terbuka` | Lulus |
| AC-16 | BR-05: transisi status tiket berurutan `baru -> diterima -> diproses -> siap`, tolak lompat/mundur | `DapurDanPramusajiTest::test_ac16_transisi_berurutan_br05_dan_tolak_lompat_atau_mundur` | Lulus |
| AC-17 | Policy Tiket: hanya role sesuai stasiun yang boleh ubah status, dan layar dapur hanya menampilkan tiket stasiun sendiri | `DapurDanPramusajiTest::test_ac17_policy_tiket_dan_filter_stasiun_layar_dapur` | Lulus |
| AC-18 | BR-14 & UI-08: timer tiket `baru` berubah kuning/merah sesuai ambang, tombol aktifkan suara, dan tab Masukan tersedia | `DapurDanPramusajiTest::test_ac18_timer_ambang_kuning_merah_br14_suara_dan_tab_masukan` | Lulus |
| AC-19 | BR-06: antrean Pramusaji hanya menampilkan tiket `siap`, tombol "Tandai diantar" mengisi `diantar` dan `waktu_diantar` | `DapurDanPramusajiTest::test_ac19_antrean_pramusaji_hanya_tiket_siap_br06_dan_tandai_diantar` | Lulus |
| AC-20 | Observer Tiket mencatat log tiap perubahan status; pesanan lunas selesai otomatis saat semua tiket diantar | `DapurDanPramusajiTest::test_ac20_observer_tiket_dan_cek_selesai_pesanan` | Lulus |
| AC-21 | UI-03 & BR-10: halaman ulasan `?masukan=ID` hanya tampil untuk item `diantar`, dan tab Masukan dapur terfilter per stasiun | `UlasanTest::test_ac21_halaman_masukan_hanya_item_diantar_br10_dan_filter_tab_masukan_dapur` | Lulus |
| AC-22 | Validasi rating 1–5 dan penolakan ulasan duplikat per `item_pesanan` | `UlasanTest::test_ac22_validasi_rating_1_sampai_5_dan_tolak_ulasan_duplikat` | Lulus |
| AC-23 | Perubahan harga menu oleh Owner tidak mengubah harga dan total pada pesanan lama | `PesananDanMenuTest::test_ac23_harga_baru_tidak_mengubah_pesanan_lama` | Lulus |
| AC-24 | Owner biasa membuka kelola akun / lihat PIN ditolak (`403`) dan tercatat | `AutentikasiDanAksesTest::test_ac24_owner_biasa_buka_lihat_pin_ditolak_403_dan_tercatat` | Lulus |
| AC-25 | Owner Utama dapat kelola akun (tambah, ubah, lihat PIN terdekripsi, atur `akses_villa`, nonaktifkan pengguna) | `AutentikasiDanAksesTest::test_ac25_owner_utama_dapat_kelola_akun_lihat_pin_dan_nonaktifkan_pengguna` | Lulus |
| AC-26 | Checklist tugas, tugas ad-hoc Kasir, laporan kerusakan, dan pencatatan sewa tempat | `ChecklistDanVillaTest::test_ac26_checklist_tugas_adhoc_kerusakan_dan_sewa_tempat` | Lulus |
| AC-27 | BR-11: Owner tanpa flag `akses_villa` ditolak (`403`) membuka modul Villa; Owner dengan flag & role `villa` diizinkan | `AutentikasiDanAksesTest::test_ac27_owner_tanpa_flag_villa_buka_modul_villa_ditolak_403_dan_tercatat` & `ChecklistDanVillaTest::test_ac27_br11_operasional_villa_gate_akses_villa_dan_peran_role_villa` | Lulus |
| AC-28 | Pengeluaran dan prive dari `laci_kasir` melebihi `CashService::saldoSeharusnya()` ditolak dengan menampilkan saldo laci | `KeuanganTest::test_ac28_pengeluaran_dan_prive_laci_tidak_boleh_melebihi_saldo_laci` | Lulus |
| AC-29 | CRUD bahan, resep, HPP menu, mutasi masuk/koreksi, dan peringatan stok menipis di halaman stok & dashboard | `StokDanResepTest::test_ac29_crud_bahan_resep_hpp_mutasi_dan_peringatan_stok_menipis` | Lulus |
| AC-30 | BR-09: potong stok saat pembayaran membuat tiket dan kembalikan stok saat pembatalan sebelum tiket diproses | `StokDanResepTest::test_ac30_br09_potong_stok_saat_konfirmasi_dan_kembalikan_saat_batal_sebelum_tiket_diterima` | Lulus |
| AC-31 | BR-15: halaman laporan hanya dapat diakses Owner; role lain ditolak (`403`) dan tercatat | `LaporanTest::test_ac31_hanya_owner_dapat_akses_laporan_dan_role_lain_403_tercatat` | Lulus |
| AC-32 | Uji angka Laba-Rugi, perbandingan periode proporsional, Arus Kas, Analitik, Selisih Kas, Stok/HPP, serta ekspor PDF & Excel | `LaporanTest::test_ac32_angka_laba_rugi_perbandingan_proporsional_dan_ekspor_pdf_excel` | Lulus |
| AC-33 | Pengaturan Telegram (token tersamar), Observer tiket -> grup stasiun/Pramusaji, scheduler pengingat 1x, dan status di UI-17 | `TelegramTest::test_ac33_pengaturan_token_tersamar_observer_tiket_dan_scheduler_pengingat` | Lulus |
| AC-34 | C-05: kegagalan kirim Telegram tidak menggagalkan pesanan, kegagalan tercatat, dan retry job berhasil saat pulih | `TelegramTest::test_ac34_c05_telegram_gagal_pesanan_tetap_berhasil_kegagalan_tercatat_dan_diulang` | Lulus |
| AC-35 | Filter log aktivitas dan timeline lengkap per pesanan dengan pelaku dan waktu WIB | `LogDanTroubleshootingTest::test_ac35_filter_log_dan_timeline_pesanan_dengan_pelaku_dan_waktu_wib` | Lulus |
| AC-36 | Log aktivitas bersifat append-only: route `PUT`/`PATCH`/`DELETE` ditolak dan model menolak update/delete | `LogDanTroubleshootingTest::test_ac36_log_tidak_bisa_diubah_atau_dihapus_lewat_http_maupun_model` | Lulus |
| AC-37 | Ketahanan aplikasi setelah restart server (container/DB restart, sesi & transaksi tetap utuh, queue/scheduler pulih) | Uji Manual (lihat panduan di bawah) | Manual |

---

## Alur Pesan dan Pembayaran (Tugas 2)

Pesanan pelanggan dikirim ke `POST /pesan` dengan `kode_meja` yang harus sama dengan `meja.kode_qr` dan honeypot `website` kosong. Pesanan menunggu bayar tidak memiliki tiket; pembayaran kasir yang lolos pemeriksaan versi membuat tiket per stasiun. QR pemindaian kasir memerlukan login, dan kode pendek enam karakter dapat dicari manual. Pesanan belum dibayar dibatalkan setelah batas waktu yang diatur; `wajib_bayar_dulu=0` menjadi pengecualian yang langsung membuat tiket.

`PesananPembayaranTest` mencakup pembayaran ganda/versi/kekurangan tunai, kedaluwarsa, akses ubah/batal, login pindai, kode pendek, mode tanpa pembayaran di awal, batas pesanan per sesi, honeypot, pembatasan request, dan penyaringan tiket batal.

## Panduan Uji Manual AC-37 (Restart Server)

1. Masuk sebagai `kasir` di browser, buka sesi kas (`UI-07`), lalu buka menu menggunakan kode `kode_qr` meja dan buat pesanan QR. Pindai QR pesanan atau masukkan kode pendek di halaman kasir untuk menerima pembayaran.
2. Restart seluruh container Sail:
   ```bash
   sail restart
   ```
3. Setelah seluruh container kembali berstatus `healthy`/`Up`:
   - Muat ulang browser pada halaman POS Kasir dan Layar Dapur: pastikan sesi login staf tetap valid (driver session `database`), pesanan `ORD-XXXX`, tiket stasiun, serta `sesi_kas` terbuka tetap ada dan tidak hilang.
   - Jalankan kembali `sail artisan queue:work` dan `sail artisan schedule:work` di dua terminal terpisah, lalu ubah status tiket ke `siap` untuk memastikan job notifikasi Telegram tetap berjalan normal setelah restart.
   - Uji backup manual dengan `sail artisan teras:backup-database` dan pastikan file `.sql` terbentuk pada disk backup.
