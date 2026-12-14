<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_telegram', function (Blueprint $table) {
            $table->id();
            $table->enum('grup', ['barista', 'kitchen', 'pramusaji', 'pengingat']);
            $table->foreignId('tiket_id')->nullable()->constrained('tiket')->nullOnDelete();
            $table->text('pesan');
            $table->enum('status_kirim', ['pending', 'terkirim', 'gagal'])->default('pending');
            $table->unsignedInteger('percobaan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_telegram');
    }
};
