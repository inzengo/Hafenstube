<?php

namespace App\Filament\Resources\MenuItems\Pages;

use App\Filament\Resources\MenuItems\MenuItemResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListMenuItems extends ListRecords
{
    protected static string $resource = MenuItemResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        return 'Pas prijzen direct in de tabel aan; ze worden meteen opgeslagen. "9,50" en "9.50" werken allebei.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')->label('Bekijk de menukaart')->color('gray')->url('/menukaart', shouldOpenInNewTab: true),
        ];
    }
}
