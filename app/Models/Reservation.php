<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

class Reservation extends Model
{
    use Prunable;

    /** AVG: reserveringen ouder dan 12 maanden automatisch verwijderen (zie privacyverklaring). */
    public function prunable(): Builder
    {
        return static::query()->whereDate('date', '<', now()->subYear());
    }

    protected $fillable = ['date', 'time', 'party', 'name', 'email', 'phone', 'message', 'status', 'staff_note', 'source', 'ip'];

    protected $casts = [
        'date' => 'date',
        'party' => 'integer',
        'status' => ReservationStatus::class,
    ];

    public function scopeOccupying(Builder $query): Builder
    {
        return $query->whereIn('status', ReservationStatus::occupying());
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereDate('date', '>=', today());
    }

    public function formattedDate(): string
    {
        return $this->date->locale('nl')->translatedFormat('l j F Y');
    }
}
