<?php

namespace App\Mail;

use App\Filament\Resources\Reservations\ReservationResource;
use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Melding aan de zaak bij een nieuwe online reservering. */
class ReservationStaffMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reservation $reservation) {}

    public function envelope(): Envelope
    {
        $r = $this->reservation;

        return new Envelope(
            subject: "Nieuwe reservering: {$r->party} pers. op {$r->date->format('d-m')} om {$r->time} ({$r->name})",
            replyTo: [new Address($r->email, $r->name)],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.reservation-staff', with: [
            'r' => $this->reservation,
            'url' => ReservationResource::getUrl('index'),
        ]);
    }
}
