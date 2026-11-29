<?php

namespace App\Filament\Widgets;

use App\Enums\ReservationStatus;
use App\Filament\Resources\Reservations\Tables\ReservationsTable;
use App\Models\Reservation;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingReservations extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Vandaag en morgen';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Reservation::query()->occupying()
                ->whereBetween('date', [today(), today()->addDay()->endOfDay()])
                ->orderBy('date')->orderBy('time'))
            ->defaultGroup(Group::make('date')->label('Datum')
                ->getTitleFromRecordUsing(fn (Reservation $r) => ucfirst($r->formattedDate())))
            ->paginated(false)
            ->poll('60s')
            ->columns([
                TextColumn::make('time')->label('Tijd')->weight('bold'),
                TextColumn::make('party')->label('Pers.')->alignCenter(),
                TextColumn::make('name')->label('Naam')->description(fn (Reservation $r) => $r->message),
                TextColumn::make('phone')->label('Telefoon')->url(fn (Reservation $r) => 'tel:'.$r->phone),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                Action::make('confirm')->label('Bevestig')->icon(Heroicon::OutlinedCheck)->color('success')->button()
                    ->visible(fn (Reservation $r) => $r->status === ReservationStatus::Pending)
                    ->action(fn (Reservation $r) => ReservationsTable::setStatus($r, ReservationStatus::Confirmed)),
            ])
            ->emptyStateHeading('Nog geen reserveringen voor vandaag en morgen');
    }
}
