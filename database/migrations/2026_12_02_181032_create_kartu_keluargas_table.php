<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kartu_keluargas', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kk')->unique();
            $table->string('kepala_keluarga');
            $table->text('alamat')->nullable();
            $table->foreignId('kopdes_id')->constrained('kopdes')->cascadeOnDelete();
            $table->string('photo_path')->nullable(); // stored structured by nomor_kk
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kartu_keluargas');
    }
};
