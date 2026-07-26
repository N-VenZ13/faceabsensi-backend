<?php

namespace App\Filament\Resources\AttendanceResource\Pages;

use App\Filament\Resources\AttendanceResource;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListAttendances extends ListRecords
{
    protected static string $resource = AttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Kita hilangkan tombol "Create" karena absensi hanya dari Android
        ];
    }

    // MEMBUAT TABS DI ATAS TABEL
    public function getTabs(): array
    {
        return [
            'Perlu Validasi' => Tab::make()
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_valid', false))
                ->icon('heroicon-m-clock')
                ->badge(\App\Models\Attendance::where('is_valid', false)->count())
                ->badgeColor('warning'),
                
            'Selesai' => Tab::make()
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_valid', true))
                ->icon('heroicon-m-check-badge')
                ->badgeColor('success'),
                
            'Semua Data' => Tab::make(),
        ];
    }
}
