<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Breakdown kegiatan per hari: jam, lokasi asal/tujuan, estimasi dana,
 * status selesai, dan pengingat.
 *
 * trip_id disimpan juga (denormalisasi) agar otorisasi, scoped route binding,
 * dan rekap budget per trip tidak perlu join lewat trip_days.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->foreignUlid('trip_day_id')->constrained('trip_days')->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('category', 20)->default('sightseeing');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            foreach (['from', 'to'] as $prefix) {
                $table->string("{$prefix}_name", 255)->nullable();
                $table->string("{$prefix}_address", 255)->nullable();
                $table->decimal("{$prefix}_lat", 10, 7)->nullable();
                $table->decimal("{$prefix}_lng", 10, 7)->nullable();
                $table->string("{$prefix}_place_id", 255)->nullable();
            }

            $table->unsignedBigInteger('estimated_cost')->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_done')->default(false);
            $table->timestamp('done_at')->nullable();
            $table->unsignedSmallInteger('reminder_minutes')->nullable();
            $table->timestamp('remind_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['trip_day_id', 'start_time']);
            $table->index('trip_id');
            // Dipindai scheduler setiap menit untuk mencari pengingat jatuh tempo.
            $table->index(['remind_at', 'reminded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
