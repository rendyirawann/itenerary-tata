<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hari di dalam trip (Day 1, Day 2, ...).
 *
 * Tanggal tidak disimpan: dihitung dari trips.start_date + (position - 1)
 * sehingga menggeser tanggal mulai trip otomatis menggeser semua hari.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_days', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('title', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['trip_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_days');
    }
};
