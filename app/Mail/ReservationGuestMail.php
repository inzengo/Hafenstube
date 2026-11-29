<?php

namespace App\Mail;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Mail aan de gast: aanvraag ontvangen, bevestigd, afgewezen of geannuleerd. */
class ReservationGuestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reservation $reservation) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->reservation->status) {
            ReservationStatus::Confirmed => 'Je reservering is bevestigd',
            ReservationStatus::Declined => 'Over je reserveringsaanvraag',
            ReservationStatus::Cancelled => 'Je reservering is geannuleerd',
            default => 'We hebben je reserveringsaanvraag ontvangen',
        };

        $replyTo = Setting::get('contact.email');

        return new Envelope(
            subject: $subject.' · Brasserie Hafenstube',
            replyTo: $replyTo ? [new Address($replyTo, 'Brasserie Hafenstube')] : [],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.reservation-guest', with: [
            'r' => $this->reservation,
            'firstName' => strtok($this->reservation->name, ' '),
            'phone' => Setting::get('contact.phone'),
            'address' => trim(Setting::get('contact.street').', '.Setting::get('contact.postal').' '.Setting::get('contact.city'), ', '),
        ]);
    }
}
