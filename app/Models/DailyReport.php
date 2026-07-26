<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyReport extends Model
{
    use HasFactory;

    protected $guarded = []; // Izinkan semua kolom diisi (mass assignment)

    // Relasi: Laporan ini milik seorang User (Karyawan)
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
