# Brasserie Hafenstube

Nieuwe website met beheer voor [brasseriehafenstube.nl](https://brasseriehafenstube.nl): menukaart, kerstmenu, eigen reserveersysteem en een beheeromgeving waarin de zaak alles zelf aanpast.

**Laravel 13 · Filament 5 (beheer op `/admin`) · Blade + Vue 3 (reserveerformulier) · SQLite**

| Document | Voor wie | Inhoud |
|---|---|---|
| [docs/STATUS.md](docs/STATUS.md) | Team | Plan, wat af is, wat nog open staat, route naar live |
| [docs/DEPLOY.md](docs/DEPLOY.md) | Ontwikkelaar | Live zetten, updates, back-ups, onderhoud |
| [docs/BEHEER.md](docs/BEHEER.md) | De zaak | Handleiding van het beheer, in gewone taal |
| [docs/ADVIES.md](docs/ADVIES.md) | Klantgesprek | Advies over hun online zichtbaarheid |
| [AGENTS.md](AGENTS.md) | Ontwikkelaar / AI-assistent | Codeconventies en valkuilen |

## Lokaal draaien

Vereist: PHP 8.3+ (extensies `intl`, `pdo_sqlite`, `mbstring`, `fileinfo`, `zip`, `gd`), Composer 2, Node 20+.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite         # Windows: type nul > database\database.sqlite
php artisan migrate --seed             # vult menu/teksten + maakt beheerder (wachtwoord staat in de output)
composer run dev                       # site op http://localhost:8000, beheer op /admin
```

- `composer run dev` start de server, Vite (live-reload) en de queue tegelijk.
- Tests: `php artisan test`. Ze draaien ook automatisch op GitHub bij elke push (zie `.github/workflows/ci.yml`).
- Windows/PowerShell meldt "running scripts is disabled"? Draai dan eenmalig `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned`.

## Wat zit erin

**Publieke site** (op de server gerenderd, goed voor Google)
- `/`: hero met naam en socials, favoriete gerechten, over ons, kerstblok, terras met openingstijden, reserveren, cadeaubon, volg ons en de kaart
- `/menukaart`: de hele kaart (eten, drinken, wijn) met zoekfunctie en sfeerfoto's
- `/kerstmenu`: per gang, aan en uit te zetten in het beheer
- `/sitemap.xml`, `/robots.txt`, schema.org (`Restaurant`, `Menu` met prijzen), Open Graph
- 301-redirects van de oude WordPress-URL's

**Reserveren** (vervangt de WordPress-plugin "Five Star Restaurant Reservations")
- Eigen datumkiezer: gesloten dagen en vakanties zijn niet te kiezen
- Tijden volgen de openingstijden en de keuken. Optioneel een maximum aantal gasten per tijdslot
- Handmatig of automatisch bevestigen, met mails naar gast en zaak
- Spam wordt tegengehouden zonder cookies of reCAPTCHA. Na 12 maanden automatisch verwijderd (AVG)

**Beheer** (`/admin`): zie [docs/BEHEER.md](docs/BEHEER.md).

## Projectstructuur

```
app/
  Filament/            beheer: Resources (reserveringen, menukaart, prijzen), Pages/Settings, Widgets
  Support/             ReservationRules (alle reserveerregels), SitePayload (content voor de pagina's)
  Http/Controllers/    SiteController (pagina's, sitemap), ReservationController
  Console/Commands/    site:backup
resources/views/       Blade: layouts/, pages/, partials/, mail/
resources/js/          app.js (kleine interacties + animaties), style.css, components/ (Vue-formulier)
database/seeders/      startcontent (menu uit de PDF van 2026), draait maar één keer
deploy.sh              update-script voor de server
```
