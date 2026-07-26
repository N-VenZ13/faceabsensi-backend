<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DailyReportResource\Pages;
use App\Filament\Resources\DailyReportResource\RelationManagers;
use App\Models\DailyReport;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DailyReportResource extends Resource
{
    protected static ?string $model = DailyReport::class;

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
                Forms\Components\Textarea::make('report_text')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
        ->columns([
            \Filament\Tables\Columns\TextColumn::make('date')
                ->label('Tanggal Laporan')
                ->date('d M Y')
                ->sortable()
                ->searchable(),

            \Filament\Tables\Columns\TextColumn::make('user.name')
                ->label('Nama Pegawai')
                ->weight('bold')
                ->sortable()
                ->searchable(),

            \Filament\Tables\Columns\TextColumn::make('report_text')
                ->label('Isi Pekerjaan Hari Ini')
                ->wrap() // <-- SANGAT PENTING: Agar teks panjang turun ke bawah (tidak kepotong)
                ->searchable(),

            \Filament\Tables\Columns\TextColumn::make('created_at')
                ->label('Dikirim Jam')
                ->time('H:i')
                ->sortable(),
        ])
        ->defaultSort('date', 'desc') // Otomatis urutkan dari yang terbaru
        ->filters([
            //
        ])
        ->actions([
            \Filament\Tables\Actions\ViewAction::make(), // Admin cuma butuh Lihat (View)
            \Filament\Tables\Actions\DeleteAction::make(),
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
            'index' => Pages\ListDailyReports::route('/'),
            'create' => Pages\CreateDailyReport::route('/create'),
            'edit' => Pages\EditDailyReport::route('/{record}/edit'),
        ];
    }
}
