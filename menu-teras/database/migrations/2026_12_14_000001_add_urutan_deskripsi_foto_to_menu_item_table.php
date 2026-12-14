<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_item', function (Blueprint $table) {
            $table->text('deskripsi')->nullable();
            $table->string('foto_path')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->index(['kategori_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::table('menu_item', function (Blueprint $table) {
            $table->dropIndex(['kategori_id', 'urutan']);
            $table->dropColumn(['urutan', 'foto_path', 'deskripsi']);
        });
    }
};
