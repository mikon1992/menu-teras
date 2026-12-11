<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_keuangan', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['pengeluaran', 'hpp', 'modal', 'prive']);
            $table->enum('sumber_dana', ['laci_kasir', 'rekening_bank']);
            $table->unsignedBigInteger('jumlah');
            $table->text('keterangan');
            $table->foreignId('sesi_kas_id')->nullable()->constrained('sesi_kas')->nullOnDelete();
            $table->foreignId('dicatat_oleh')->constrained('pengguna');
            $table->boolean('is_uji')->default(false);
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->text('alasan_void')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_keuangan');
    }
};
