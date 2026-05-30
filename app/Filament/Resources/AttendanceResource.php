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

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('user_id')
                    ->required()
                    ->numeric(),
                Forms\Components\DatePicker::make('date')
                    ->required(),
                Forms\Components\TextInput::make('check_in'),
                Forms\Components\TextInput::make('check_out'),
                Forms\Components\TextInput::make('photo_path')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('status')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
        ->columns([
            // Menampilkan Nama Karyawan (mengambil dari tabel users)
            \Filament\Tables\Columns\TextColumn::make('user.name')
                ->label('Nama Pegawai')
                ->sortable()
                ->searchable(),

            // Tanggal Absen
            \Filament\Tables\Columns\TextColumn::make('date')
                ->label('Tanggal')
                ->date('d M Y')
                ->sortable(),

            // Jam Masuk
            \Filament\Tables\Columns\TextColumn::make('check_in')
                ->label('Jam Masuk')
                ->time('H:i'),

            // Jam Pulang
            \Filament\Tables\Columns\TextColumn::make('check_out')
                ->label('Jam Pulang')
                ->time('H:i'),

            // Status (Hadir/dll)
            \Filament\Tables\Columns\TextColumn::make('status')
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'hadir' => 'success',
                    default => 'warning',
                }),

            // Menampilkan FOTO SELFIE sebagai gambar sungguhan!
            \Filament\Tables\Columns\ImageColumn::make('photo_path')
                ->label('Foto Absen')
                ->disk('public') 
                ->circular(), // Membuat foto jadi bulat
        ])
        ->filters([
            // Nanti bisa tambah filter tanggal di sini
        ])
        ->actions([
            \Filament\Tables\Actions\EditAction::make(),
        ])
        ->bulkActions([
            \Filament\Tables\Actions\BulkActionGroup::make([
                \Filament\Tables\Actions\DeleteBulkAction::make(),
            ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAttendances::route('/'),
            'create' => Pages\CreateAttendance::route('/create'),
            'edit' => Pages\EditAttendance::route('/{record}/edit'),
        ];
    }
}
