<x-mail::message>
# Nieuwe reservering

<x-mail::table>
| | |
|:--|:--|
| Datum | {{ ucfirst($r->formattedDate()) }} |
| Tijd | {{ $r->time }} |
| Personen | {{ $r->party }} |
| Naam | {{ $r->name }} |
| Telefoon | {{ $r->phone }} |
| E-mail | {{ $r->email }} |
| Status | {{ $r->status->getLabel() }} |
</x-mail::table>

@if($r->message)
**Opmerking:** {{ $r->message }}
@endif

<x-mail::button :url="$url">
Open in het beheer
</x-mail::button>
</x-mail::message>
