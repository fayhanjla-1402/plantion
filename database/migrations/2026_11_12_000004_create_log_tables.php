<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kesesuaian_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lokasi_lahan_id')->nullable()->constrained('lokasi_lahan')->nullOnDelete();
            $table->foreignId('jenis_tanaman_id')->nullable()->constrained('jenis_tanaman')->nullOnDelete();
            $table->string('nama_lahan', 100);
            $table->string('nama_tanaman', 60);
            $table->string('slug_tanaman', 50);
            $table->decimal('suhu_rata', 5, 2);
            $table->decimal('hujan_tahunan', 8, 2);
            $table->decimal('elevasi', 8, 2);
            $table->decimal('ph_tanah', 3, 1)->nullable();
            $table->unsignedTinyInteger('persen');
            $table->string('kategori', 2);
            $table->json('hasil');
            $table->text('ai_penjelasan')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('rekomendasi_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lokasi_lahan_id')->nullable()->constrained('lokasi_lahan')->nullOnDelete();
            $table->foreignId('jenis_tanaman_id')->nullable()->constrained('jenis_tanaman')->nullOnDelete();
            $table->string('nama_lahan', 100);
            $table->string('nama_tanaman', 60);
            $table->tinyInteger('skor');
            $table->string('status', 10);
            $table->json('ringkasan');
            $table->text('ai_penjelasan')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('riwayat_cuaca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekomendasi_log_id')->constrained('rekomendasi_log')->cascadeOnDelete();
            $table->date('tanggal');
            $table->decimal('suhu_min', 5, 2);
            $table->decimal('suhu_max', 5, 2);
            $table->decimal('hujan', 6, 2);
            $table->unsignedTinyInteger('peluang_hujan');
            $table->string('cuaca', 60);
            $table->unsignedSmallInteger('kode_cuaca')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_cuaca');
        Schema::dropIfExists('rekomendasi_log');
        Schema::dropIfExists('kesesuaian_log');
    }
};
