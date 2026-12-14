<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_kas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasir_id')->constrained('pengguna');
            $table->unsignedBigInteger('modal_awal');
            $table->unsignedBigInteger('uang_fisik')->nullable();
            $table->bigInteger('selisih')->nullable();
            $table->timestamp('waktu_buka');
            $table->timestamp('waktu_tutup')->nullable();
            $table->boolean('is_uji')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_kas');
    }
};
