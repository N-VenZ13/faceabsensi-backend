<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin Filament
        User::updateOrCreate(
            [
                'email' => 'admin@notaris.com',
            ],
            [
                'name' => 'Admin Notaris',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]
        );


        // Staff Android
        User::updateOrCreate(
            [
                'email' => 'budi@notaris.com',
            ],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password123'),
                'role' => 'staff',
            ]
        );


        // Setting kantor
        DB::table('office_settings')->updateOrInsert(
            [
                'id' => 1
            ],
            [
                'weekday_in' => '08:20:00',
                'weekday_out' => '16:30:00',
                'weekday_overtime_start' => '19:00:00',
                'weekend_in' => '09:00:00',
                'weekend_out' => '15:00:00',
                'tolerance_minutes' => 15,
                'office_latitude' => -6.200000,
                'office_longitude' => 106.816666,
                'max_radius_meters' => 50,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
