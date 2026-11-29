<?php

namespace App\Filament\Resources\Reservations\Tables;

use App\Enums\ReservationStatus;
use App\Mail\ReservationGuestMail;
use App\Models\Reservation;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ReservationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query) => $query->orderBy('date')->orderBy('time'))
            ->defaultGroup(Group::make('date')->label('Datum')->getTitleFromRecordUsing(fn (Reservation $r) => ucfirst($r->formattedDate())))
            ->columns([
                TextColumn::make('time')->label('Tijd')->sortable()->weight('bold'),
                TextColumn::make('party')->label('Pers.')->alignCenter()->sortable(),
                TextColumn::make('name')->label('Naam')->searchable()
                    ->description(fn (Reservation $r) => $r->message ? '💬 '.str($r->message)->limit(60) : null),
                TextColumn::make('phone')->label('Telefoon')->searchable()->url(fn (Reservation $r) => 'tel:'.$r->phone),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('source')->label('Via')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')->label('E-mail')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Aangevraagd')->since()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(ReservationStatus::class)->multiple(),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->label('Bevestig')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->button()
                    ->visible(fn (Reservation $r) => $r->status === ReservationStatus::Pending)
                    ->action(fn (Reservation $r) => self::setStatus($r, ReservationStatus::Confirmed)),
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('decline')
                        ->label('Afwijzen')
                        ->icon(Heroicon::OutlinedXMark)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('De gast krijgt een mail dat de reservering niet doorgaat.')
                        ->visible(fn (Reservation $r) => $r->status === ReservationStatus::Pending)
                        ->action(fn (Reservation $r) => self::setStatus($r, ReservationStatus::Declined)),
                    Action::make('cancel')
                        ->label('Annuleren')
                        ->icon(Heroicon::OutlinedMinusCircle)
                        ->requiresConfirmation()
                        ->modalDescription('De gast krijgt een mail dat de reservering is geannuleerd.')
                        ->visible(fn (Reservation $r) => $r->status === ReservationStatus::Confirmed)
                        ->action(fn (Reservation $r) => self::setStatus($r, ReservationStatus::Cancelled)),
                    Action::make('no_show')
                        ->label('Niet gekomen')
                        ->icon(Heroicon::OutlinedExclamationTriangle)
                        ->visible(fn (Reservation $r) => $r->status === ReservationStatus::Confirmed && $r->date->lte(today()))
                        ->action(fn (Reservation $r) => self::setStatus($r, ReservationStatus::NoShow, notify: false)),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Geen reserveringen')
            ->emptyStateDescription('Nieuwe online reserveringen verschijnen hier vanzelf.')
            ->poll('60s');
    }

    public static function setStatus(Reservation $reservation, ReservationStatus $status, bool $notify = true): void
    {
        $reservation->update(['status' => $status]);

        if (! $notify || blank($reservation->email)) {
            Notification::make()->title("Status: {$status->getLabel()}")
                ->body($notify ? 'Geen e-mailadres bekend, dus de gast is niet gemaild.' : null)->success()->send();

            return;
        }

        try {
            Mail::to($reservation->email)->send(new ReservationGuestMail($reservation));
            Notification::make()->title("{$status->getLabel()}: {$reservation->name} is gemaild")->success()->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('Status opgeslagen, maar de mail kon niet worden verstuurd')
                ->body('Bel de gast even op '.$reservation->phone.'.')->warning()->persistent()->send();
        }
    }
}
