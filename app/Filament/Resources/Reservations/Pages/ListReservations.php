<?php

namespace App\Filament\Resources\Reservations\Pages;

use App\Enums\ReservationStatus;
use App\Filament\Resources\Reservations\ReservationResource;
use App\Models\Reservation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListReservations extends ListRecords
{
    protected static string $resource = ReservationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Telefonische reservering invoeren')->icon(Heroicon::OutlinedPhone),
        ];
    }

    public function getTabs(): array
    {
        $count = fn (callable $scope) => $scope(Reservation::query())->count() ?: null;

        return [
            'komend' => Tab::make('Komend')->icon(Heroicon::OutlinedCalendarDays)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('date', '>=', today())->whereIn('status', ReservationStatus::occupying())),
            'vandaag' => Tab::make('Vandaag')->icon(Heroicon::OutlinedSun)
                ->badge($count(fn ($query) => $query->whereDate('date', today())->whereIn('status', ReservationStatus::occupying())))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('date', today())),
            'nieuw' => Tab::make('Te bevestigen')->icon(Heroicon::OutlinedBellAlert)
                ->badge($count(fn ($query) => $query->whereDate('date', '>=', today())->where('status', ReservationStatus::Pending)))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('date', '>=', today())->where('status', ReservationStatus::Pending)),
            'afgelopen' => Tab::make('Afgelopen')->icon(Heroicon::OutlinedArchiveBox)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('date', '<', today())),
            'alles' => Tab::make('Alles'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'komend';
    }
}
