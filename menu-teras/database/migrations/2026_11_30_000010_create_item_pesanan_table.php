<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('tiket_id')->nullable()->constrained('tiket')->nullOnDelete();
            $table->foreignId('menu_item_id')->constrained('menu_item');
            $table->foreignId('varian_id')->nullable()->constrained('varian_menu')->nullOnDelete();
            $table->string('nama_item');
            $table->string('nama_varian')->nullable();
            $table->unsignedInteger('jumlah');
            $table->unsignedBigInteger('harga_satuan');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index('pesanan_id');
            $table->index('tiket_id');
            $table->index('menu_item_id');
            $table->index('varian_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_pesanan');
    }
};
