<?php

namespace App\Filament\Support;

use Filament\Forms\Components\TextInput;

/**
 * Prijzen zoals een Nederlander ze typt: "9,50" én "9.50" werken allebei.
 * Opgeslagen als decimaal (9.50), getoond met komma (9,50).
 */
class Price
{
    public const RULE = 'regex:/^\d{1,4}([.,]\d{1,2})?$/';

    public static function input(string $name = 'price'): TextInput
    {
        return TextInput::make($name)
            ->prefix('€')
            ->inputMode('decimal')
            ->placeholder('0,00')
            ->maxLength(8)
            ->rule(self::RULE)
            ->validationMessages(['regex' => 'Vul een prijs in zoals 9,50.'])
            ->formatStateUsing(fn ($state) => self::format($state))
            ->dehydrateStateUsing(fn ($state) => self::parse($state));
    }

    public static function parse(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return number_format((float) str_replace(',', '.', trim((string) $value)), 2, '.', '');
    }

    public static function format(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : number_format((float) $value, 2, ',', '');
    }
}
