<?php

namespace App\Filament\Pages;

use App\Models\OfficeSetting;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class SettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'Pengaturan Kantor';
    protected static ?string $title = 'Pengaturan Sistem Absensi';
    protected static string $view = 'filament.pages.settings-page';
    
    // HAPUS baris protected static string $view = ...

    public ?array $data = [];

    public function mount(): void
    {
        $setting = OfficeSetting::first();
        if ($setting) {
            $this->form->fill($setting->toArray());
        } else {
            $this->form->fill();
        }
    }

    public function form(Form $form): Form
{
    return $form
        ->schema([
            Section::make('Aturan Hari Kerja (Senin - Jumat)')
                ->schema([
                    TimePicker::make('weekday_in')->label('Jam Masuk')->required(),
                    TimePicker::make('weekday_out')->label('Jam Pulang Normal')->required(),
                    TimePicker::make('weekday_overtime_start')
                        ->label('Jam Mulai Lembur')
                        ->helperText('Lembur baru dihitung jika pulang setelah jam ini.')
                        ->required(),
                    TextInput::make('tolerance_minutes')
                        ->label('Toleransi Terlambat (Menit)')
                        ->numeric()->required(),
                ])->columns(2),

            Section::make('Aturan Akhir Pekan (Sabtu - Minggu)')
                ->description('Seluruh kehadiran di hari Sabtu & Minggu akan dihitung sebagai waktu Lembur.')
                ->schema([
                    TimePicker::make('weekend_in')->label('Jam Masuk')->required(),
                    TimePicker::make('weekend_out')->label('Jam Pulang')->required(),
                ])->columns(2),

            Section::make('Aturan Lokasi & GPS')
                ->schema([
                    TextInput::make('office_latitude')->label('Latitude Kantor')->numeric()->required(),
                    TextInput::make('office_longitude')->label('Longitude Kantor')->numeric()->required(),
                    TextInput::make('max_radius_meters')->label('Radius Diizinkan (Meter)')->numeric()->required()->suffix('m'),
                ])->columns(2),
        ])
        ->statePath('data');
}

    // Mendefinisikan tombol Simpan (Action) di bawah form
    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Pengaturan')
                ->submit('save')
                ->color('primary'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $setting = OfficeSetting::first();
        if ($setting) {
            $setting->update($data);
        } else {
            OfficeSetting::create($data);
        }

        Notification::make()
            ->success()
            ->title('Pengaturan berhasil disimpan')
            ->send();
    }
}