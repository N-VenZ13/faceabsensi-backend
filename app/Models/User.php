<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'photo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // =========================================================
    // MAGIC TRICK: Otomatis copy foto ke Python setiap kali User di-save
    // =========================================================
    protected static function booted()
    {
        static::saved(function ($user) {
            if ($user->photo) {
                // 1. Path sumber di Laravel
                $sourcePath = storage_path('app/public/' . $user->photo);
                
                // 2. Path folder Python (PASTIKAN PATH INI BENAR)
                $pythonDbFolder = 'C:/pyhton/face-recognition-service/database_wajah';
                
                // 3. Nama file tujuan
                $destinationPath = $pythonDbFolder . '/user_' . $user->id . '.jpg';

                try {
                    if (file_exists($sourcePath)) {
                        // Buat folder jika belum ada
                        if (!is_dir($pythonDbFolder)) {
                            mkdir($pythonDbFolder, 0777, true);
                        }
                        
                        // Hapus file lama jika update foto
                        if (file_exists($destinationPath)) {
                            unlink($destinationPath);
                        }
                        
                        // Copy file
                        copy($sourcePath, $destinationPath);
                        Log::info("SUKSES: Foto Wajah user_{$user->id} tercopy ke Python.");
                    }
                } catch (\Exception $e) {
                    Log::error("GAGAL copy foto AI: " . $e->getMessage());
                }
            }
        });
    }
}
