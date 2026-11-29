# Live zetten & onderhoud

## Hosting: wat er nodig is

- **PHP 8.3 of 8.4**, met de extensies `intl`, `pdo_sqlite`, `mbstring`, `fileinfo`, `zip`, `gd` en `openssl`
- **Composer 2**, en bij voorkeur Node 20+ op de server. Zonder Node: `npm run build` lokaal of in CI draaien en `public/build` meeleveren
- **SSH-toegang en een cronjob.** Elke minuut moet `schedule:run` draaien
- **Document root** wijst naar de map `public/`
- Geen aparte databaseserver nodig: SQLite staat in `database/database.sqlite`

**Aanbeveling:** een kleine VPS met een beheerpaneel voor Laravel, zoals Ploi of Laravel Forge. Dat regelt SSL, PHP, de cronjob en deploy-on-push. Een shared hosting-pakket met SSH en PHP 8.3+ werkt ook, maar daar moet je de cronjob en de deploy zelf instellen.

Een alternatief is managed hosting zoals Laravel Cloud. Daar heb je minder zelf in handen, maar het kost meer per maand.

## Eerste installatie

```bash
git clone https://github.com/inzengo/Hafenstube.git hafenstube && cd hafenstube
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.production.example .env          # waarden invullen: APP_URL, MAIL_*, ADMIN_*
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
php artisan db:seed --force              # startcontent + beheerder (draait maar één keer)
php artisan optimize && php artisan filament:optimize
```

**Schrijfrechten** voor de webserver-gebruiker: `storage/`, `bootstrap/cache/`, `database/` (de map zelf, voor de SQLite-journal) en `public/uploads/`.

**Cronjob** (verplicht, voor de back-ups en het AVG-opschonen):
```
* * * * * cd /pad/naar/hafenstube && php artisan schedule:run >> /dev/null 2>&1
```

## Overstap van de oude site

1. Installeer eerst op een tijdelijk adres, bijv. `nieuw.brasseriehafenstube.nl`, en laat de klant testen.
2. Controleer dat reserveringsmails aankomen en niet in de spam belanden. Stel SPF en DKIM van het domein goed in voor de mailserver.
3. Zet de DNS van `brasseriehafenstube.nl` en `www` om, wacht op het SSL-certificaat, en zet `APP_URL` op het definitieve adres.
4. Controleer de redirects: `/brasserie-hafenstube-kerstmenu/` moet naar `/kerstmenu` gaan, `/cookiebeleid-eu/` naar `/privacy`.
5. Google Search Console: dien `https://brasseriehafenstube.nl/sitemap.xml` in.
6. Zeg de oude hosting en de WordPress-licenties pas op **nadat** alles een week stabiel draait.

## Updates uitrollen

Elke wijziging gaat via GitHub. Zo werkt het:

1. Push naar `main`. CI draait dan alle tests en een productie-build. Is CI rood, dan niet deployen.
2. Draai op de server `bash deploy.sh`, of stel dat in als deploy-script in Ploi of Forge.
   Het script:
   - zet de site in onderhoudsmodus;
   - haalt de nieuwe code op;
   - installeert de pakketten en bouwt de frontend;
   - **maakt eerst een back-up**;
   - migreert de database en ververst de caches;
   - zet de site daarna altijd weer online, ook als er onderweg iets misgaat.

**Content zit in de database, niet in git.** Wat de zaak in het beheer aanpast, wordt nooit overschreven door een deploy. Ook de seeder slaat zichzelf over zodra er content is.

## Back-ups

- **Automatisch:** `site:backup` draait elke nacht om 04:00. Het zet de database en alle foto's in één zip in `storage/app/backups/`, en bewaart die 30 dagen.
- **Handmatig:** `php artisan site:backup`
- **Off-site (nog instellen):** een back-up op dezelfde server helpt niet als die server stuk gaat. Kopieer de map daarom dagelijks naar een externe plek. Bijvoorbeeld met de back-upfunctie van de hosting, of `rclone` naar S3, Backblaze B2 of een Nextcloud.
- **Terugzetten:**
  1. Pak de zip uit.
  2. Zet `database.sqlite` terug als `database/database.sqlite` en `uploads/` als `public/uploads/`.
  3. Draai `php artisan optimize:clear`.

Test het terugzetten één keer per kwartaal.

## Onderhoud (houdbaarheid)

| Wat | Hoe vaak | Hoe |
|---|---|---|
| Updates van Laravel, Filament en npm | Maandelijks | Dependabot opent pull requests. Merge ze als CI groen is, en deploy |
| Grote versies (Laravel 14, Filament 6) | Ongeveer jaarlijks | Op een aparte branch, met de upgradegids. De tests vangen regressies op |
| Back-up terugzetten als test | Elk kwartaal | Zie hierboven |
| PHP-versie | Volg de ondersteunde versies | Upgraden zodra de huidige versie geen security-updates meer krijgt |
| Logs bekijken | Bij problemen | `storage/logs/laravel-YYYY-MM-DD.log` (14 dagen bewaard) |
| Uptime | Doorlopend | Monitor op `https://brasseriehafenstube.nl/up`, bijv. UptimeRobot (gratis) |

## Beheerders

- Een eerste beheerder komt uit `ADMIN_EMAIL` en `ADMIN_PASSWORD` bij `db:seed`.
- Extra beheerder toevoegen: `php artisan make:filament-user`
- Wachtwoord vergeten: gebruik "Wachtwoord vergeten" op `/admin/login`. Daarvoor moet de mail werken.
