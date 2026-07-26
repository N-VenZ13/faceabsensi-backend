<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceResource\Pages;
use App\Filament\Resources\AttendanceResource\RelationManagers;
use App\Models\Attendance;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AttendanceResource extends Resource
{
    protected static ?string $model = Attendance::class;

    protected static ?string $navigationIcon = 'heroicon-o-check-badge';
    protected static ?string $navigationLabel = 'Validasi Kehadiran';
    protected static ?string $modelLabel = 'Kehadiran';
    protected static ?string $pluralModelLabel = 'Kehadiran';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Kita tidak butuh form create/edit manual karena semua via HP, 
                // tapi biarkan kosong agar tidak error jika tak sengaja terbuka.
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Pegawai')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('check_in_time')
                    ->label('Masuk')
                    ->time('H:i')
                    ->description(fn ($record) => $record->late_minutes > 0 ? "Telat {$record->late_minutes} mnt" : 'Tepat Waktu')
                    ->color(fn ($record) => $record->late_minutes > 0 ? 'danger' : 'success'),

                Tables\Columns\ImageColumn::make('check_in_photo')
                    ->label('Foto Masuk')
                    ->disk('public')
                    ->circular(),

                Tables\Columns\TextColumn::make('check_out_time')
                    ->label('Pulang')
                    ->time('H:i')
                    ->description(fn ($record) => $record->overtime_minutes > 0 ? "Lembur {$record->overtime_minutes} mnt" : '')
                    ->color(fn ($record) => $record->overtime_minutes > 0 ? 'warning' : 'gray'),

                Tables\Columns\ImageColumn::make('check_out_photo')
                    ->label('Foto Pulang')
                    ->disk('public')
                    ->circular(),

                // Status Approval
                Tables\Columns\IconColumn::make('is_valid')
                    ->label('Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-clock')
                    ->trueColor('success')
                    ->falseColor('warning')
                    ->tooltip(fn ($state) => $state ? 'Sudah Divalidasi' : 'Menunggu Validasi Admin'),
            ])
            ->defaultSort('date', 'desc') // Urutkan dari terbaru
            ->filters([
                // Filter bawaan jika dibutuhkan
            ])
            ->actions([
                // 1. Aksi Lihat Peta (Google Maps)
                Tables\Actions\Action::make('Map')
                    ->icon('heroicon-o-map')
                    ->color('info')
                    ->url(fn ($record) => "https://www.google.com/maps/search/?api=1&query={$record->check_in_lat},{$record->check_in_long}")
                    ->openUrlInNewTab()
                    ->tooltip('Lihat Lokasi GPS Masuk'),

                // 2. Aksi "Approve" (Tandai Valid)
                Tables\Actions\Action::make('Approve')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi Kehadiran')
                    ->modalDescription('Apakah Anda yakin ingin memvalidasi kehadiran pegawai ini? Data akan tercatat resmi di laporan.')
                    ->modalSubmitActionLabel('Ya, Validasi')
                    ->action(function (Attendance $record) {
                        $record->update(['is_valid' => true]);
                    })
                    // Sembunyikan tombol ini jika sudah divalidasi
                    ->hidden(fn (Attendance $record) => $record->is_valid),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // 3. Aksi "Approve All" (Validasi Banyak Sekaligus)
                    Tables\Actions\BulkAction::make('Approve Selected')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $records->each->update(['is_valid' => true]);
                        })
                        ->deselectRecordsAfterCompletion(),
                        
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAttendances::route('/'),
        ];
    }
}
