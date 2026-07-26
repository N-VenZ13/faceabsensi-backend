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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');

            // Data Absen Masuk
            $table->time('check_in_time')->nullable();
            $table->string('check_in_photo')->nullable();
            $table->decimal('check_in_lat', 10, 8)->nullable();
            $table->decimal('check_in_long', 11, 8)->nullable();

            // Data Absen Pulang
            $table->time('check_out_time')->nullable();
            $table->string('check_out_photo')->nullable();
            $table->decimal('check_out_lat', 10, 8)->nullable();
            $table->decimal('check_out_long', 11, 8)->nullable();

            // Kalkulasi Sistem
            $table->integer('late_minutes')->default(0); // Berapa menit terlambat
            $table->integer('overtime_minutes')->default(0); // Berapa menit lembur

            $table->string('status')->default('hadir'); // hadir, izin, sakit, alpha
            $table->boolean('is_valid')->default(true); // Admin bisa invalidate jika curiga

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
