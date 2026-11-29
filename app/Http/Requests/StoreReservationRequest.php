<?php

namespace App\Http\Requests;

use App\Support\ReservationRules;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreReservationRequest extends FormRequest
{
    public function rules(): array
    {
        $max = app(ReservationRules::class)->config()['max_party'];

        return [
            'party' => ['required', 'integer', 'min:1', "max:{$max}"],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'min:8', 'max:30', 'regex:/^[0-9 +()\-]+$/'],
            'message' => ['nullable', 'string', 'max:500'],
            'consent' => ['accepted'],
            'website' => ['prohibited'], // honeypot
        ];
    }

    public function messages(): array
    {
        return [
            'party.max' => 'Voor meer dan :max personen reserveer je telefonisch.',
            'required' => 'Dit veld is verplicht.',
            'email' => 'Vul een geldig e-mailadres in.',
            'phone.regex' => 'Vul een geldig telefoonnummer in.',
            'phone.min' => 'Vul een geldig telefoonnummer in.',
            'consent.accepted' => 'Ga akkoord met het privacybeleid.',
            'website.prohibited' => 'Er ging iets mis.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $availability = app(ReservationRules::class)->availability(
                CarbonImmutable::parse($this->input('date')),
                (int) $this->input('party'),
            );
            if (! $availability['available']) {
                $validator->errors()->add('date', $availability['reason']);
            } elseif (! in_array($this->input('time'), $availability['times'], true)) {
                $validator->errors()->add('time', 'Deze tijd is niet (meer) beschikbaar. Kies een andere tijd.');
            }
        }];
    }
}
