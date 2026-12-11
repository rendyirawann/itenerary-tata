<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trip (mis. "Trip ke Bajo") beserta anggota yang ikut mengelolanya.
 *
 * Nominal uang disimpan sebagai bilangan bulat rupiah: rupiah tidak memakai
 * sen, dan integer menghindari pembulatan desimal saat dijumlahkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('destination', 160)->nullable();
            $table->string('cover_emoji', 16)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            // Zona waktu lokasi trip (Bajo/Bali/Lombok = WITA) agar jam
            // kegiatan dan pengingat sesuai jam setempat.
            $table->string('timezone', 40)->default('Asia/Jakarta');
            $table->unsignedBigInteger('budget')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'start_date']);
        });

        Schema::create('trip_user', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['trip_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_user');
        Schema::dropIfExists('trips');
    }
};
