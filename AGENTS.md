# Ontwikkelrichtlijnen (voor ontwikkelaars en AI-assistenten)

Laravel 13 + Filament 5 + Blade, met Vue 3 alleen voor het reserveerformulier. SQLite. De UI-teksten zijn Nederlands; code en identifiers zijn Engels, commentaar Nederlands.

## Opdrachten
- `composer run dev`: lokale server + Vite
- `php artisan test`: moet groen zijn vóór elke commit. CI draait dezelfde tests
- `npm run build`: productie-assets. CI controleert dat de build slaagt

## Architectuur in het kort
- **Content** staat in de database: `settings` (key/value-groepen) en `menu_categories`/`menu_items`. Niets aan content hardcoden in de templates; voeg een veld toe aan de juiste beheerpagina.
- **`App\Support\SitePayload`** levert alle data voor de publieke pagina's. **`App\Support\ReservationRules`** is de enige plek voor reserveerlogica (beschikbaarheid én validatie). Dupliceer die regels niet in JS. De datumkiezer krijgt `closedWeekdays`/`closedRanges` mee, maar de server beslist.
- **Publieke pagina's** worden server-side gerenderd (Blade, voor SEO). Vue alleen waar echt interactie nodig is (`resources/js/components`).
- **Beheerpagina's met instellingen** erven van `App\Filament\Pages\Settings\SettingsPage`. Elke pagina slaat alleen haar eigen velden op; groepen worden samengevoegd, niet overschreven.
- **Uploads** gaan naar de disk `uploads` (`public/uploads`, niet in git). Startfoto's staan in `public/img/food` en worden door de seeder gekopieerd.

## Valkuilen (echt tegengekomen)
- **Filament-closures krijgen parameters op naam.** Gebruik `fn (Builder $query) => ...` en **nooit** `$q`. Met een andere naam maakt Filament een lege Builder aan, en filters of tabbladen doen dan stil niets, of je krijgt "Call to a member function … on null".
- **Repeaters** in Filament gebruiken interne UUID-sleutels; ga niet uit van `0..n`. In tests eerst de sleutel opzoeken.
- **Prijzen:** gebruik `App\Filament\Support\Price` (`Price::input()`), zodat "9,50" en "9.50" allebei werken.
- **Uitgeschakelde of verborgen velden** worden niet meegestuurd bij opslaan. Vang dat op in `normalize()`.
- **De ContentSeeder** draait maar één keer. Pas productiecontent aan via het beheer, niet via de seeder.
- **Tijdzone** is `Europe/Amsterdam`; "vandaag" bij reserveren hangt daarvan af.

## Klaar betekent
Tests groen, `npm run build` slaagt, de wijziging in de browser bekeken (desktop en mobiel), en documentatie in `docs/` bijgewerkt als het gedrag voor de zaak verandert (`docs/BEHEER.md`).
