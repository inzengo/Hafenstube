<?php

namespace App\Support;

use App\Models\Reservation;
use App\Models\Setting;
use Carbon\CarbonImmutable;

/**
 * Eén plek voor de regels rond online reserveren, zodat het formulier
 * (tijden ophalen) en de validatie (opslaan) altijd hetzelfde zeggen.
 */
class ReservationRules
{
    public const DEFAULTS = [
        'enabled' => true,
        'max_party' => 6,
        'slot_minutes' => 30,
        'kitchen_close' => '21:00',
        'last_seating_minutes' => 30,
        'capacity_per_slot' => 0, // 0 = onbeperkt
        'same_day_by_phone' => true,
        'max_days_ahead' => 90,
        'auto_confirm' => false,
        'notify_email' => null,
    ];

    public function config(): array
    {
        return array_merge(self::DEFAULTS, array_filter(Setting::get('reservations', []), fn ($v) => $v !== null));
    }

    public function firstBookableDate(): CarbonImmutable
    {
        $today = CarbonImmutable::today();

        return $this->config()['same_day_by_phone'] ? $today->addDay() : $today;
    }

    public function lastBookableDate(): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays((int) $this->config()['max_days_ahead']);
    }

    /** Opening van die dag uit de openingstijden (ma = 1 … zo = 7), of null als dicht. */
    public function hoursFor(CarbonImmutable $date): ?array
    {
        $hours = collect(Setting::get('hours', []))->firstWhere('weekday', $date->isoWeekday());

        if (! $hours || ! empty($hours['closed']) || empty($hours['open']) || empty($hours['close'])) {
            return null;
        }

        return $hours;
    }

    /** Een uitzonderingsdatum (vakantie, besloten feest, kerst) met reden, of null. */
    public function closedReason(CarbonImmutable $date): ?string
    {
        foreach (Setting::get('closed_dates', []) as $row) {
            $from = CarbonImmutable::parse($row['from']);
            $until = CarbonImmutable::parse($row['until'] ?? $row['from']);
            if ($date->betweenIncluded($from, $until)) {
                return $row['note'] ?: 'Op deze datum is online reserveren niet mogelijk.';
            }
        }

        return null;
    }

    /**
     * Beschikbare tijden voor een datum en groepsgrootte.
     *
     * @return array{available: bool, reason: ?string, times: list<string>}
     */
    public function availability(CarbonImmutable $date, int $party): array
    {
        $cfg = $this->config();

        if (! $cfg['enabled']) {
            return $this->unavailable('Online reserveren is op dit moment niet mogelijk. Bel ons gerust.');
        }
        if ($date->lt($this->firstBookableDate())) {
            return $this->unavailable('Voor vandaag reserveer je telefonisch.');
        }
        if ($date->gt($this->lastBookableDate())) {
            return $this->unavailable('Zo ver vooruit kun je nog niet online reserveren.');
        }
        if ($reason = $this->closedReason($date)) {
            return $this->unavailable($reason);
        }
        $hours = $this->hoursFor($date);
        if (! $hours) {
            return $this->unavailable('Op '.$date->locale('nl')->dayName.' zijn we gesloten.');
        }

        $start = $this->toMinutes($hours['open']);
        $last = min(
            $this->toMinutes($cfg['kitchen_close']) - (int) $cfg['last_seating_minutes'],
            $this->toMinutes($hours['close']) - (int) $cfg['last_seating_minutes'],
        );

        $booked = [];
        if ((int) $cfg['capacity_per_slot'] > 0) {
            $booked = Reservation::query()->occupying()->whereDate('date', $date)
                ->selectRaw('time, SUM(party) as guests')->groupBy('time')
                ->pluck('guests', 'time')->all();
        }

        $times = [];
        for ($m = $start; $m <= $last; $m += max(15, (int) $cfg['slot_minutes'])) {
            $time = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
            if ((int) $cfg['capacity_per_slot'] > 0 && ($booked[$time] ?? 0) + $party > (int) $cfg['capacity_per_slot']) {
                continue;
            }
            $times[] = $time;
        }

        return $times
            ? ['available' => true, 'reason' => null, 'times' => $times]
            : $this->unavailable('Deze dag is online volgeboekt. Bel ons, misschien kunnen we nog iets regelen.');
    }

    private function unavailable(string $reason): array
    {
        return ['available' => false, 'reason' => $reason, 'times' => []];
    }

    private function toMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($time, 0, 5)));

        return $h * 60 + $m;
    }
}
