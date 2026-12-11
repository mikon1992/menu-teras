# Menu Teras

Aplikasi menu online berbasis QR code untuk cafe dan villa menggunakan Laravel, Blade, Tailwind CSS, dan PostgreSQL (Laravel Sail).

## Menjalankan Proyek

1. Jalankan container Sail:
   ```bash
   sail up -d
   ```
2. Migrasi dan seed database awal:
   ```bash
   sail artisan migrate:fresh --seed
   ```
3. Build aset Tailwind CSS via Vite:
   ```bash
   sail npm run build
   ```
4. Menjalankan test (menggunakan database PostgreSQL `testing`):
   ```bash
   sail artisan test
   ```

## Queue & Scheduler (Notifikasi Telegram & Backup Harian)

Untuk development, jalankan `sail artisan queue:work` dan `sail artisan schedule:work` di dua terminal terpisah:

Terminal 1 (memproses antrean job notifikasi Telegram):
```bash
sail artisan queue:work
```

Terminal 2 (menjalankan scheduler tiap menit untuk pengingat tiket telat dan backup harian):
```bash
sail artisan schedule:work
```

Untuk produksi, jalankan cron tiap menit:
```cron
* * * * * cd /path/to/menu-teras && php artisan schedule:run >> /dev/null 2>&1
```
dan jalankan `php artisan queue:work --tries=3` menggunakan process manager (seperti Supervisor).

## Backup & Restore Database PostgreSQL

Konfigurasi penyimpanan backup diatur lewat `.env`:
- `BACKUP_DISK=backup` (nama disk pada `config/filesystems.php`)
- `BACKUP_DISK_ROOT=/var/backups/menu-teras` (lokasi di luar direktori aplikasi, atau arahkan ke disk eksternal/S3)

Backup berjalan otomatis setiap hari pukul `02:00` WIB melalui `teras:backup-database`, atau dapat dijalankan manual:
```bash
sail artisan teras:backup-database
```

Cara restore dari file backup `.sql`:
```bash
sail exec -T pgsql psql -U sail -d laravel < /var/backups/menu-teras/backup-laravel-YYYY-MM-DD_HH-ii-ss.sql
```
(Jika perlu reset penuh terlebih dahulu, jalankan `dropdb`/`createdb` atau kosongkan tabel target sebelum mengimpor file `.sql`).

## Keamanan Produksi

- Pastikan `APP_DEBUG=false` di file `.env` produksi (sudah disetel di `.env.example`).
- Jangan pernah menyimpan `.env` atau `APP_KEY` ke Git atau database.
