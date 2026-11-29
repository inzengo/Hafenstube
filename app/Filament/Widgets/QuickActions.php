<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Settings\ChristmasMenu;
use App\Filament\Pages\Settings\OpeningHours;
use App\Filament\Pages\Settings\SiteTexts;
use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Filament\Resources\Reservations\ReservationResource;
use Filament\Widgets\Widget;

/** Snelkoppelingen naar wat de zaak het vaakst doet. */
class QuickActions extends Widget
{
    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.quick-actions';

    protected function getViewData(): array
    {
        return [
            'actions' => [
                ['label' => 'Telefonische reservering invoeren', 'hint' => 'Iemand belt voor een tafel', 'icon' => 'heroicon-o-phone', 'url' => ReservationResource::getUrl('create')],
                ['label' => 'Dag of vakantie sluiten', 'hint' => 'Online reserveren gaat dan dicht', 'icon' => 'heroicon-o-calendar-days', 'url' => OpeningHours::getUrl()],
                ['label' => 'Prijzen aanpassen', 'hint' => 'Alle gerechten in één lijst', 'icon' => 'heroicon-o-currency-euro', 'url' => MenuItemResource::getUrl('index')],
                ['label' => 'Aankondiging plaatsen', 'hint' => 'De gouden balk bovenaan de site', 'icon' => 'heroicon-o-megaphone', 'url' => SiteTexts::getUrl()],
                ['label' => 'Kerstmenu', 'hint' => 'Aan/uit en gerechten', 'icon' => 'heroicon-o-sparkles', 'url' => ChristmasMenu::getUrl()],
                ['label' => 'Bekijk de website', 'hint' => 'Opent in een nieuw tabblad', 'icon' => 'heroicon-o-arrow-top-right-on-square', 'url' => url('/'), 'external' => true],
            ],
        ];
    }
}
