<?php

namespace App\Filament\Resources\Reservations\Schemas;

use App\Enums\ReservationStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReservationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Reservering')
                    ->columnSpan(2)
                    ->columns(3)
                    ->schema([
                        DatePicker::make('date')->label('Datum')->required()->native(false)->displayFormat('D d-m-Y')->default(today()),
                        TimePicker::make('time')->label('Tijd')->required()->native(false)->seconds(false)->format('H:i')->default('18:00'),
                        TextInput::make('party')->label('Personen')->numeric()->minValue(1)->maxValue(200)->required()->default(2),
                        TextInput::make('name')->label('Naam')->required()->maxLength(100)->columnSpan(3),
                        TextInput::make('phone')->label('Telefoon')->tel()->required()->maxLength(30),
                        TextInput::make('email')->label('E-mail')->email()->maxLength(150)->columnSpan(2)->helperText('Optioneel. Zonder e-mail krijgt de gast geen mails.'),
                        Textarea::make('message')->label('Opmerking van de gast')->rows(3)->columnSpan(3),
                    ]),
                Section::make('Intern')
                    ->columnSpan(1)
                    ->schema([
                        Select::make('status')->label('Status')->options(ReservationStatus::class)->required()->default(ReservationStatus::Confirmed),
                        Select::make('source')->label('Via')->options(['website' => 'Website', 'telefoon' => 'Telefoon', 'balie' => 'Aan de balie'])->default('telefoon')->required(),
                        Textarea::make('staff_note')->label('Notitie voor het team')->rows(4)->helperText('Niet zichtbaar voor de gast.'),
                    ]),
            ]);
    }
}
