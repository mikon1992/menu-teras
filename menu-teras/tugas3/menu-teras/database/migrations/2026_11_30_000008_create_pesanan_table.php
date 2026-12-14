<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pesanan')->unique();
            $table->foreignId('meja_id')->constrained('meja');
            $table->string('nama_pemesan');
            $table->enum('sumber', ['qr', 'kasir']);
            $table->enum('status', ['menunggu_konfirmasi', 'dikonfirmasi', 'selesai', 'dibatalkan']);
            $table->enum('status_bayar', ['belum_bayar', 'lunas']);
            $table->enum('metode_bayar', ['tunai', 'transfer'])->nullable();
            $table->unsignedBigInteger('total');
            $table->foreignId('sesi_kas_id')->nullable()->constrained('sesi_kas')->nullOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->text('alasan_batal')->nullable();
            $table->boolean('is_uji')->default(false);
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
