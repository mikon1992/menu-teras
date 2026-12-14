<?php

namespace App\Console\Commands;

use App\Services\LogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'teras:backup-database';

    protected $description = 'Backup database PostgreSQL harian memakai pg_dump ke disk eksternal.';

    public function handle(): int
    {
        $disk = (string) config('filesystems.backup_disk', 'backup');
        $host = (string) config('database.connections.pgsql.host', 'pgsql');
        $port = (string) config('database.connections.pgsql.port', '5432');
        $database = (string) config('database.connections.pgsql.database', 'laravel');
        $username = (string) config('database.connections.pgsql.username', 'sail');
        $password = (string) config('database.connections.pgsql.password', '');

        $namaFile = 'backup-'.$database.'-'.now()->timezone('Asia/Jakarta')->format('Y-m-d_H-i-s').'.sql';
        $tempPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.$namaFile;

        $hasil = Process::env(['PGPASSWORD' => $password])
            ->run([
                'pg_dump',
                '-h',
                $host,
                '-p',
                $port,
                '-U',
                $username,
                '--no-owner',
                '--no-acl',
                '-f',
                $tempPath,
                $database,
            ]);

        if (! $hasil->successful()) {
            if (file_exists($tempPath)) {
                @unlink($tempPath);
            }

            LogService::catat('backup_database_gagal', 'sistem', null, [
                'database' => $database,
                'error' => $hasil->errorOutput(),
            ]);

            $this->error('Backup database gagal: '.$hasil->errorOutput());

            return self::FAILURE;
        }

        $isi = file_exists($tempPath) ? file_get_contents($tempPath) : '';
        if ($isi === false) {
            $isi = '';
        }

        Storage::disk($disk)->put($namaFile, $isi);

        if (file_exists($tempPath)) {
            @unlink($tempPath);
        }

        LogService::catat('backup_database', 'sistem', null, [
            'disk' => $disk,
            'file' => $namaFile,
        ]);

        $this->info("Backup berhasil disimpan ke disk [{$disk}]: {$namaFile}");

        return self::SUCCESS;
    }
}
