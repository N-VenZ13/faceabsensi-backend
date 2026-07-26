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
        Schema::create('office_settings', function (Blueprint $table) {
            $table->id();

            // Aturan Hari Kerja (Senin - Jumat)
            $table->time('weekday_in')->default('08:20:00');
            $table->time('weekday_out')->default('16:30:00');
            $table->time('weekday_overtime_start')->default('19:00:00'); // Batas mulai dihitung lembur

            // Aturan Akhir Pekan (Sabtu - Minggu)
            $table->time('weekend_in')->default('09:00:00');
            $table->time('weekend_out')->default('15:00:00');

            // Pengaturan Umum
            $table->integer('tolerance_minutes')->default(15);
            $table->decimal('office_latitude', 10, 8)->nullable();
            $table->decimal('office_longitude', 11, 8)->nullable();
            $table->integer('max_radius_meters')->default(50);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('office_settings');
    }
};
