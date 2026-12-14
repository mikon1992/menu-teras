<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiket', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->enum('stasiun', ['barista', 'kitchen']);
            $table->enum('status', ['baru', 'diterima', 'diproses', 'siap', 'diantar']);
            $table->timestamp('waktu_baru')->nullable();
            $table->timestamp('waktu_diterima')->nullable();
            $table->timestamp('waktu_diproses')->nullable();
            $table->timestamp('waktu_siap')->nullable();
            $table->timestamp('waktu_diantar')->nullable();
            $table->timestamps();

            $table->index('pesanan_id');
            $table->index(['stasiun', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiket');
    }
};
