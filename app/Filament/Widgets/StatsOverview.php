<?php

namespace App\Filament\Widgets;


use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    // Mengatur widget agar selalu update setiap 10 detik tanpa refresh halaman!
    protected static ?string $pollingInterval = '10s';

    protected function getStats(): array
    {
        $today = Carbon::today()->toDateString();

        // 1. Total Karyawan (Staff)
        $totalStaff = User::where('role', 'staff')->count();

        // 2. Karyawan Hadir Hari Ini
        $hadirToday = Attendance::where('date', $today)->count();

        // 3. Karyawan Terlambat Hari Ini
        $telatToday = Attendance::where('date', $today)
            ->where('late_minutes', '>', 0)
            ->count();

        // 4. Karyawan Lembur Hari Ini
        $lemburToday = Attendance::where('date', $today)
            ->where('overtime_minutes', '>', 0)
            ->count();

        // 5. Belum Absen (Total Staff - Yang Hadir)
        $belumAbsen = $totalStaff - $hadirToday;
        // Pastikan tidak minus jika ada error data
        $belumAbsen = $belumAbsen < 0 ? 0 : $belumAbsen; 

        return [
            Stat::make('Karyawan Hadir', $hadirToday . ' Orang')
                ->description('Dari total ' . $totalStaff . ' staff')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success')
                ->chart([7, 3, 4, 5, 6, 3, 5, 3]), // Grafik dummy agar cantik

            Stat::make('Terlambat Hari Ini', $telatToday . ' Orang')
                ->description($telatToday > 0 ? 'Perlu perhatian' : 'Semua tepat waktu')
                ->descriptionIcon('heroicon-m-clock')
                ->color($telatToday > 0 ? 'danger' : 'success'),

            Stat::make('Sedang Lembur', $lemburToday . ' Orang')
                ->description('Pulang melewati batas jam normal')
                ->descriptionIcon('heroicon-m-moon')
                ->color('warning'),

            Stat::make('Belum Hadir / Alpha', $belumAbsen . ' Orang')
                ->description('Belum melakukan absen masuk')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('gray'),
        ];
    }
}
