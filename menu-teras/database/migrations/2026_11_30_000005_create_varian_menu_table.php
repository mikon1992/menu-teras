<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('varian_menu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('menu_item')->cascadeOnDelete();
            $table->string('nama');
            $table->unsignedBigInteger('tambahan_harga')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('varian_menu');
    }
};
