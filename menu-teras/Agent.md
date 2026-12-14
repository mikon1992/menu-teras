# Menu Teras: aturan untuk semua agen

Aplikasi menu online berbasis QR code untuk cafe (versi ringkas). Alur: PESAN, BAYAR, BARU MASUK DAPUR.
Stack: Laravel, PHP, Blade + Tailwind CSS, PostgreSQL via Laravel Sail. Semua perintah diawali sail
(sail artisan, sail composer, sail npm, sail artisan test). Zona waktu Asia/Jakarta, UI bahasa Indonesia,
tanpa WebSocket (polling). Role: owner, kasir, barista, kitchen, pramusaji. Pelanggan tanpa login.

## Aturan kode
- Nama tabel, kolom, dan status memakai bahasa Indonesia. Setiap model wajib punya protected $table eksplisit
  dan setiap foreign key eksplisit (constrained('nama_tabel')).
- Uang integer rupiah. Logika bisnis di app/Services, controller tipis, validasi lewat Form Request,
  hak akses lewat Middleware/Policy/Gate. Proses multi-tabel dalam DB::transaction dengan lockForUpdate bila
  ada risiko balapan.
- Jangan pakai SQL khusus satu DBMS. PostgreSQL membedakan huruf besar/kecil (pakai whereLike). Jangan isi id
  manual di seeder. Jangan menangkap exception database di dalam transaksi.
- Data transaksi tidak dihapus, hanya dibatalkan dengan alasan (kecuali data uji). log_aktivitas hanya bisa ditambah.
- Aplikasi belum produksi: boleh edit/hapus file migrasi lalu sail artisan migrate:fresh --seed.
- Library baru (QR, scanner kamera, resize gambar): cek kompatibilitas dengan PHP/Node di container dan TANYA
  saya sebelum menambah paket.
- Tulis atau perbarui test untuk setiap perubahan. Jangan melemahkan atau menghapus test agar lolos.
- Bila ada yang tidak jelas, TANYA dulu, jangan berasumsi.

## Aturan kerja paralel
- Kamu mengerjakan SATU tugas di cabang git sendiri. Hanya ubah file milik tugasmu (tabel di bawah).
- Butuh perubahan di file milik tugas lain: JANGAN ubah. Catat di laporan akhir, bagian
  "Butuh perubahan di tugas lain".
- Route baru hanya di file route milik tugasmu. Navigasi baru hanya di partial nav milik tugasmu.
- Jangan push ke lean-menu atau main. Commit kecil dengan pesan jelas.
- Test hijau (sail artisan test) sebelum menyatakan selesai.
- Laporan akhir: apa yang dibuat, file yang diubah, test yang ditambah, hal yang belum selesai.

## Kontrak antar-tugas (jangan diubah tanpa izin)
1. App\Services\QrService::svg(string $teks): string, mengembalikan string SVG QR.
   Dimiliki Tugas 3. Stub dibuat di Tahap A.
2. App\Services\SinkronAppsScript::catat(string $event, \App\Models\Pesanan $pesanan): void dan
   ::hapusUntukPesanan(array $idPesanan): void. Dimiliki Tugas 4. Stub no-op dibuat di Tahap A.
   Event: pesanan_dibayar, pesanan_dibatalkan, status_pesanan_berubah.
3. Form pesanan publik, POST /pesan: kode_meja, nama_pemesan, website (honeypot, harus kosong),
   items[n][menu_item_id], items[n][varian_id] (opsional), items[n][jumlah], items[n][catatan] (opsional).
   Validasi dimiliki Tugas 2, tampilan form dan keranjang dimiliki Tugas 3.
   localStorage key "mt_pesanan_token" menyimpan token_publik pesanan terakhir: Tugas 2 menulisnya di halaman
   pesanan pelanggan, Tugas 3 membacanya untuk tombol "Pesanan saya" di menu publik.
4. Tabel pesanan punya kolom is_uji, tabel lain tidak. Kunci pengaturan: wajib_bayar_dulu,
   batas_menunggu_bayar_menit, jam_buka, ambang_timer_kuning, ambang_timer_merah, nomor_pesanan_terakhir.
5. File route per modul: routes/pesanan.php, routes/menu.php, routes/sinkron.php, routes/admin.php,
   dimuat dari routes/web.php. Navigasi per modul: resources/views/partials/nav/{pesanan,menu,sinkron,admin}.blade.php.

## Kepemilikan file
- Tahap A: penghapusan modul, compose.yaml, .env.example, bootstrap/app.php, stub kontrak, file route dan nav kosong.
- Tugas 2 (alur): migrasi pesanan/item_pesanan/tiket, seeder pengaturan, model Pesanan/ItemPesanan/Tiket,
  OrderService, CashierService, request/controller/view pesanan pelanggan, POS, dapur, antar, routes/pesanan.php,
  nav pesanan, scheduler kedaluwarsa di routes/console.php, test terkait.
- Tugas 3 (menu): migrasi menu_item/kategori_menu/meja, model terkait, controller/view menu publik (daftar
  menu dan keranjang), kelola menu, kelola meja, QrService, routes/menu.php, nav menu, test terkait.
- Tugas 4 (Apps Script): migrasi sinkron_apps_script, SinkronAppsScript, job, command, config/services.php,
  controller/view /owner/sinkron, routes/sinkron.php, nav sinkron, test terkait.
- Tugas 5 (keamanan): seeder pengguna, login/AuthController, kelola akun dan request, command
  teras:buat-owner, halaman data uji, routes/admin.php, nav admin, test terkait.
- Tahap C: README, docs/, perbaikan integrasi.