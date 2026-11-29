<?php

namespace App\Filament\Widgets;

use App\Enums\ReservationStatus;
use App\Filament\Resources\Reservations\ReservationResource;
use App\Models\Reservation;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReservationStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $today = Reservation::query()->occupying()->whereDate('date', today());
        $week = Reservation::query()->occupying()->whereBetween('date', [today(), today()->addDays(6)->endOfDay()]);
        $pending = Reservation::query()->upcoming()->where('status', ReservationStatus::Pending)->count();

        return [
            Stat::make('Vandaag', (clone $today)->sum('party').' gasten')
                ->description((clone $today)->count().' reserveringen'),
            Stat::make('Komende 7 dagen', (clone $week)->sum('party').' gasten')
                ->description((clone $week)->count().' reserveringen'),
            Stat::make('Te bevestigen', $pending)
                ->description($pending ? 'Klik om te bekijken' : 'Alles bijgewerkt')
                ->color($pending ? 'warning' : 'success')
                ->url(ReservationResource::getUrl('index')),
        ];
    }
}
