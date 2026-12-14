<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('username')->unique();
            $table->enum('role', [
                'owner', 'kasir', 'bukti', 'barista', 'kitchen',
                'pramusaji', 'pegawai', 'ob', 'villa',
            ]);
            $table->text('pin_terenkripsi');
            $table->boolean('is_owner_utama')->default(false);
            $table->boolean('akses_villa')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengguna');
    }
};
