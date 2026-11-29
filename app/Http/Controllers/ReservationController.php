<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Http\Requests\StoreReservationRequest;
use App\Mail\ReservationGuestMail;
use App\Mail\ReservationStaffMail;
use App\Models\Reservation;
use App\Models\Setting;
use App\Support\ReservationRules;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ReservationController extends Controller
{
    public function availability(Request $request, ReservationRules $rules): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'party' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return response()->json($rules->availability(CarbonImmutable::parse($data['date']), (int) ($data['party'] ?? 2)));
    }

    public function store(StoreReservationRequest $request, ReservationRules $rules): JsonResponse
    {
        $reservation = Reservation::create([
            ...$request->safe()->only(['date', 'time', 'party', 'name', 'email', 'phone', 'message']),
            'status' => $rules->config()['auto_confirm'] ? ReservationStatus::Confirmed : ReservationStatus::Pending,
            'source' => 'website',
            'ip' => $request->ip(),
        ]);

        self::sendMails($reservation, $rules);

        return response()->json([
            'status' => $reservation->status->value,
            'date_label' => $reservation->formattedDate(),
        ], 201);
    }

    /** Een haperende mailserver mag de reservering zelf niet laten mislukken. */
    private static function sendMails(Reservation $reservation, ReservationRules $rules): void
    {
        try {
            Mail::to($reservation->email)->send(new ReservationGuestMail($reservation));
            $staff = $rules->config()['notify_email'] ?: Setting::get('contact.email');
            if ($staff) {
                Mail::to($staff)->send(new ReservationStaffMail($reservation));
            }
        } catch (Throwable $e) {
            Log::error('Reserveringsmail mislukt', ['id' => $reservation->id, 'error' => $e->getMessage()]);
        }
    }
}
