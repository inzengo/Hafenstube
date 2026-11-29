<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ChristmasMenu extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Kerstmenu';

    protected static ?string $title = 'Kerstmenu';

    protected static ?string $slug = 'kerstmenu';

    protected static ?int $navigationSort = 5;

    protected string $previewUrl = '/kerstmenu';

    protected function fields(): array
    {
        return [
            Section::make('Kerstmenu op de website')
                ->description('Aan = de pagina /kerstmenu, een blok op de homepage en een link in het menu. Zet hem na de feestdagen uit; de inhoud blijft bewaard voor volgend jaar.')
                ->icon(Heroicon::OutlinedSparkles)
                ->columns(3)
                ->schema([
                    Toggle::make('christmas.active')->label('Kerstmenu tonen')->columnSpan(3),
                    TextInput::make('christmas.title')->label('Titel op de homepage')->maxLength(60)->columnSpan(2),
                    TextInput::make('christmas.price')->label('Prijs per persoon')->prefix('€')->placeholder('74,50')->maxLength(10),
                    Textarea::make('christmas.text')->label('Introtekst')->rows(3)->columnSpan(3),
                    Repeater::make('christmas.details')->label('Praktische info (lijstje)')
                        ->simple(TextInput::make('item')->maxLength(120))->addActionLabel('+ Regel toevoegen')->columnSpan(2),
                    FileUpload::make('christmas.image')->label('Sfeerfoto')->image()->disk('uploads')->directory('site')
                        ->imageResizeMode('contain')->imageResizeTargetWidth('2000')->maxSize(8192),
                ]),

            Section::make('Gangen')
                ->description('Per gang de gerechten waaruit gasten kunnen kiezen. Sleep om de volgorde te wijzigen.')
                ->icon(Heroicon::OutlinedListBullet)
                ->schema([
                    Repeater::make('christmas.courses')
                        ->hiddenLabel()
                        ->addActionLabel('+ Gang toevoegen')
                        ->itemLabel(fn (array $state) => ($state['title'] ?? '') ?: 'Nieuwe gang')
                        ->collapsible()
                        ->schema([
                            TextInput::make('title')->label('Naam van de gang')->required()->placeholder('Voorgerechten'),
                            Repeater::make('dishes')->label('Gerechten')
                                ->addActionLabel('+ Gerecht toevoegen')
                                ->table([TableColumn::make('Gerecht')->markAsRequired(), TableColumn::make('Omschrijving')])
                                ->schema([
                                    TextInput::make('name')->required()->maxLength(80),
                                    TextInput::make('description')->maxLength(200),
                                ]),
                        ]),
                ]),
        ];
    }
}
