<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan pengeluaran yang sudah dibayar.
 *
 * activity_id boleh kosong untuk pengeluaran umum trip (tiket pesawat,
 * hotel, oleh-oleh) yang tidak melekat ke satu kegiatan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->foreignUlid('activity_id')->nullable()->constrained('activities')->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('category', 20)->default('other');
            $table->unsignedBigInteger('amount');
            $table->timestamps();

            $table->index(['trip_id', 'activity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
