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
            $table->foreignId('meja_id')->nullable()->constrained('meja')->nullOnDelete();
            $table->string('nama_pemesan');
            $table->enum('sumber', ['qr', 'kasir']);
            $table->enum('status', ['menunggu_bayar', 'dikonfirmasi', 'selesai', 'dibatalkan']);
            $table->enum('status_bayar', ['belum_bayar', 'lunas']);
            $table->enum('metode_bayar', ['tunai', 'transfer', 'qris'])->nullable();
            $table->unsignedBigInteger('total');
            $table->unsignedBigInteger('uang_diterima')->nullable();
            $table->unsignedBigInteger('kembalian')->nullable();
            $table->unsignedInteger('versi')->default(1);
            $table->string('token_publik', 32)->unique();
            $table->string('kode_pendek', 6)->unique();
            $table->timestamp('dibayar_pada')->nullable();
            $table->foreignId('dibayar_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->text('alasan_batal')->nullable();
            $table->boolean('is_uji')->default(false);
            $table->timestamps();

            $table->index('meja_id');
            $table->index('dibayar_oleh');
            $table->index('dibuat_oleh');
            $table->index('dibayar_pada');
            $table->index(['status', 'status_bayar', 'created_at'], 'pesanan_status_bayar_created_idx');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
