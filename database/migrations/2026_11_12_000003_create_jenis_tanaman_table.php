<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_tanaman', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60)->unique();
            $table->string('slug', 50)->unique();
            $table->text('deskripsi');
            $table->decimal('suhu_min', 5, 2);
            $table->decimal('suhu_max', 5, 2);
            $table->decimal('hujan_min', 8, 2);
            $table->decimal('hujan_max', 8, 2);
            $table->decimal('elevasi_min', 8, 2);
            $table->decimal('elevasi_max', 8, 2);
            $table->decimal('ph_min', 3, 1);
            $table->decimal('ph_max', 3, 1);
            $table->decimal('elevasi_mutlak_maks', 8, 2)->nullable();
            $table->decimal('hujan_harian_ideal', 6, 2);
            $table->decimal('hujan_harian_maks', 6, 2);
            $table->text('sumber')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_tanaman');
    }
};
