<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum ReservationStatus: string implements HasColor, HasIcon, HasLabel
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Nieuw',
            self::Confirmed => 'Bevestigd',
            self::Declined => 'Afgewezen',
            self::Cancelled => 'Geannuleerd',
            self::NoShow => 'Niet gekomen',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'success',
            self::Declined, self::NoShow => 'danger',
            self::Cancelled => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Pending => Heroicon::OutlinedClock,
            self::Confirmed => Heroicon::OutlinedCheckCircle,
            self::Declined => Heroicon::OutlinedXCircle,
            self::Cancelled => Heroicon::OutlinedMinusCircle,
            self::NoShow => Heroicon::OutlinedExclamationTriangle,
        };
    }

    /** Statussen die een plek bezet houden (tellen mee voor de capaciteit). */
    public static function occupying(): array
    {
        return [self::Pending, self::Confirmed];
    }
}
