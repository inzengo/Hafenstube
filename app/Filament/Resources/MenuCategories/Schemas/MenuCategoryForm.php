<?php

namespace App\Filament\Resources\MenuCategories\Schemas;

use App\Filament\Support\Price;
use App\Models\MenuCategory;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MenuCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Gerechten & dranken')
                    ->description('Klik op een regel om hem te bewerken. Sleep met ⇅ om de volgorde te wijzigen.')
                    ->columnSpan(2)
                    ->schema([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->relationship()
                            ->orderColumn('sort')
                            ->collapsible()
                            ->collapsed()
                            ->cloneable()
                            ->addActionLabel('+ Gerecht of drankje toevoegen')
                            ->defaultItems(0)
                            ->itemLabel(fn (array $state) => self::itemLabel($state))
                            ->schema([
                                Grid::make(6)->schema([
                                    TextInput::make('name')->label('Naam')->required()->maxLength(80)->columnSpan(4)
                                        ->live(onBlur: true),
                                    Price::input()->label('Prijs')->columnSpan(2)->live(onBlur: true),
                                    Textarea::make('description')->label('Omschrijving')->rows(2)->maxLength(250)->columnSpan(6)
                                        ->placeholder('Bijv. Krokante schnitzel met citroen.'),
                                    Toggle::make('active')->label('Zichtbaar op de site')->default(true)->columnSpan(3)->live(),
                                    Toggle::make('featured')->label('Als favoriet op de homepage')->columnSpan(3)
                                        ->helperText('Alleen met een foto (zie Meer opties).'),
                                ]),
                                Section::make('Meer opties')
                                    ->description('Foto, badge, "Dagprijs" e.d.')
                                    ->collapsible()->collapsed()->compact()
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('price_label')->label('Tekst i.p.v. prijs')->placeholder('Dagprijs')->maxLength(30)
                                            ->helperText('Laat dan de prijs leeg.'),
                                        TextInput::make('suffix')->label('Achter de prijs')->placeholder('p.p.')->maxLength(20),
                                        TextInput::make('tag')->label('Badge')->placeholder('Vega, Nieuw, Favoriet')->maxLength(30),
                                        FileUpload::make('image')->label('Foto')->columnSpan(3)
                                            ->image()->disk('uploads')->directory('menu')->imageEditor()
                                            ->imageResizeMode('contain')->imageResizeTargetWidth('1400')->maxSize(8192),
                                    ]),
                            ]),
                    ]),

                Section::make('Categorie')
                    ->columnSpan(1)
                    ->schema([
                        TextInput::make('title')->label('Naam')->required()->maxLength(60)->placeholder('Bijv. Visgerechten'),
                        Select::make('section')->label('Staat onder')->options(MenuCategory::SECTIONS)->required()->default('eten')->native(false),
                        Textarea::make('note')->label('Toelichting onder de titel')->rows(3)->maxLength(200)
                            ->placeholder('Bijv. Geserveerd met garnituur & keuze uit krieltjes, frietjes of aardappelkroketjes.'),
                        Toggle::make('active')->label('Zichtbaar op de site')->default(true),
                        Toggle::make('featured')->label('Donker uitgelicht blok')
                            ->helperText('Voor de specialiteiten, zoals de Classics.'),
                        Toggle::make('compact')->label('Compacte lijst')
                            ->helperText('Voor dranken: korte regels zonder omschrijving.'),
                        FileUpload::make('image')->label('Sfeerfoto')
                            ->helperText('Optioneel. Staat naast de gerechten op de menukaart.')
                            ->image()->disk('uploads')->directory('menu')->imageEditor()
                            ->imageResizeMode('contain')->imageResizeTargetWidth('1600')->maxSize(8192),
                    ]),
            ]);
    }

    private static function itemLabel(array $state): string
    {
        $label = $state['name'] ?: 'Nieuw gerecht';
        if (! empty($state['price'])) {
            $label .= ' · € '.Price::format(Price::parse($state['price']));
        } elseif (! empty($state['price_label'])) {
            $label .= ' · '.$state['price_label'];
        }
        if (empty($state['active'])) {
            $label .= '  (verborgen)';
        }
        if (! empty($state['featured'])) {
            $label .= '  ★';
        }

        return $label;
    }
}
