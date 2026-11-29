<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SiteTexts extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Teksten & foto\'s';

    protected static ?string $title = 'Teksten & foto\'s';

    protected static ?string $slug = 'teksten';

    protected static ?int $navigationSort = 4;

    private static function photo(string $name, string $label, string $width = '1600'): FileUpload
    {
        return FileUpload::make($name)->label($label)->image()->disk('uploads')->directory('site')
            ->imageEditor()->imageResizeMode('contain')->imageResizeTargetWidth($width)->maxSize(8192);
    }

    protected function fields(): array
    {
        return [
            Section::make('Aankondigingsbalk')
                ->description('De gouden balk bovenaan de website. Voor kerst, vakantie, een nieuw seizoensmenu…')
                ->icon(Heroicon::OutlinedMegaphone)
                ->columns(4)
                ->schema([
                    Toggle::make('announcement.active')->label('Balk tonen')->live()->columnSpan(4),
                    TextInput::make('announcement.text')->label('Tekst')->maxLength(120)->columnSpan(4)
                        ->placeholder('Vanaf 1 maart weer elke dinsdag geopend!')
                        ->required(fn (Get $get) => $get('announcement.active'))
                        ->visible(fn (Get $get) => $get('announcement.active')),
                    Select::make('announcement.link')->label('Klikken gaat naar')->native(false)->columnSpan(2)
                        ->visible(fn (Get $get) => $get('announcement.active'))
                        ->options([
                            '#reserveren' => 'Reserveren', '/menukaart' => 'Menukaart', '/kerstmenu' => 'Kerstmenu',
                            '#cadeaubon' => 'Cadeaubon', '#openingstijden' => 'Openingstijden', '#contact' => 'Contact',
                        ]),
                    TextInput::make('announcement.link_text')->label('Linktekst')->maxLength(30)->placeholder('Meer info')->columnSpan(2)
                        ->visible(fn (Get $get) => $get('announcement.active')),
                ]),

            Section::make('Bovenaan de homepage')->icon(Heroicon::OutlinedHome)->columns(2)->schema([
                Textarea::make('general.tagline')->label('Introtekst onder de naam')->rows(3)->maxLength(200)->required(),
                self::photo('general.hero_image', 'Grote achtergrondfoto', '2400')
                    ->helperText('Liggend, minstens 1600 px breed. Leeg = de foto van de bar.'),
            ]),

            Section::make('Over ons')->icon(Heroicon::OutlinedUserGroup)->columns(2)->schema([
                Grid::make(1)->schema([
                    TextInput::make('about.title')->label('Titel')->required()->maxLength(60),
                    Textarea::make('about.body')->label('Tekst')->rows(8)->required()
                        ->helperText('Een witregel = nieuwe alinea.'),
                    TextInput::make('about.signature')->label('Ondertekening')->maxLength(80)->placeholder('Kim, Danny, Yvon en Edo'),
                ]),
                self::photo('about.image', 'Foto (staand formaat)', '1400'),
            ]),

            Section::make('Terras')->icon(Heroicon::OutlinedSun)->columns(2)->collapsible()->schema([
                Grid::make(1)->schema([
                    TextInput::make('terrace.title')->label('Titel')->required()->maxLength(60),
                    Textarea::make('terrace.text')->label('Tekst')->rows(3),
                    TextInput::make('terrace.note')->label('Extra regel')->maxLength(100),
                ]),
                self::photo('terrace.images', 'Foto\'s (2 liggende)')->multiple()->maxFiles(2)->reorderable(),
            ]),

            Section::make('Cadeaubon')->icon(Heroicon::OutlinedGift)->columns(2)->collapsible()->schema([
                Toggle::make('giftcard.active')->label('Blok tonen op de homepage')->columnSpan(2),
                TextInput::make('giftcard.title')->label('Titel')->maxLength(60),
                Textarea::make('giftcard.text')->label('Tekst')->rows(3),
            ]),

            Section::make('Meldingen boven de menukaart')->icon(Heroicon::OutlinedInformationCircle)->collapsible()->schema([
                Repeater::make('menu.notes')->hiddenLabel()
                    ->simple(TextInput::make('note')->maxLength(60)->placeholder('Allergieën? Meld het ons!'))
                    ->addActionLabel('+ Melding toevoegen')->maxItems(5),
            ]),
        ];
    }
}
