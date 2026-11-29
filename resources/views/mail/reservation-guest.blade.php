<x-mail::message>
@switch($r->status->value)
@case('confirmed')
# Tot snel, {{ $firstName }}!

Je reservering bij Brasserie Hafenstube is **bevestigd**.
@break
@case('declined')
# Beste {{ $firstName }},

Helaas kunnen we je reservering op het gevraagde moment niet waarmaken. Bel ons gerust op {{ $phone }}, dan zoeken we samen naar een ander moment.
@break
@case('cancelled')
# Beste {{ $firstName }},

Je reservering is geannuleerd. Hopelijk zien we je een andere keer!
@break
@default
# Bedankt, {{ $firstName }}!

We hebben je aanvraag ontvangen. Je krijgt nog een mail zodra we hem hebben bevestigd.
@endswitch

<x-mail::panel>
**{{ ucfirst($r->formattedDate()) }} om {{ $r->time }}**<br>
{{ $r->party }} {{ $r->party === 1 ? 'persoon' : 'personen' }}
@if($r->message)
<br>Opmerking: {{ $r->message }}
@endif
</x-mail::panel>

Wijzigen of annuleren? Bel ons op {{ $phone }} of beantwoord deze mail.

Hartelijke groet,<br>
Kim, Danny, Yvon en Edo<br>
Brasserie Hafenstube · {{ $address }}
</x-mail::message>
