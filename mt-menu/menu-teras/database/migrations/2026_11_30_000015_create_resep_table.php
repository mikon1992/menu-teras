<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resep', function (Blueprint $table) {
            $table->foreignId('menu_item_id')->constrained('menu_item')->cascadeOnDelete();
            $table->foreignId('bahan_id')->constrained('bahan')->cascadeOnDelete();
            $table->decimal('jumlah_pakai', 12, 3);

            $table->primary(['menu_item_id', 'bahan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resep');
    }
};
