# Plan & status

_Bijgewerkt: 29 november 2026_

## Doel

De huidige WordPress-site van Brasserie Hafenstube vervangen door een snellere, beter vindbare site die goedkoper is in beheer en die de zaak zelf bijhoudt. De huisstijl (antraciet + goud, logo) blijft.

**Wat het oplost ten opzichte van de huidige site**

| Huidige site | Nieuwe site |
|---|---|
| WordPress met betaalde thema's en plugins (Elementor Pro, Astra Pro, reserveerplugin) | Eén Laravel-app zonder licentiekosten |
| Menukaart als PDF in een flipbook, niet leesbaar voor Google | Menukaart als HTML met prijzen in schema.org |
| Kerstmenu als PDF, en de Google-data noemt de pagina "Werken bij…" | Eigen pagina `/kerstmenu` met correcte SEO |
| Cookiebanner met kapotte teksten (`{title}`) | Geen trackingcookies, dus geen banner nodig |
| Reserveren via een plugin: dinsdag kon je kiezen, pas daarna kwam de foutmelding | Eigen systeem dat gesloten dagen vooraf blokkeert |
| Geen foodfoto's | Favorieten met foto's, in het beheer te vervangen |

## Status

### Klaar ✅
- [x] Publieke site: home, menukaart, kerstmenu, privacy (responsive, animaties, toegankelijk)
- [x] SEO: server-rendered, sitemap, robots, schema.org Restaurant en Menu, Open Graph, 301-redirects van de oude URL's
- [x] Reserveersysteem met eigen datumkiezer, beschikbaarheid, capaciteit, mails en AVG-opschoning
- [x] Beheer (Filament): dashboard, reserveringen, menukaart, snel prijzen aanpassen, openingstijden en sluitingsdagen, teksten en foto's, kerstmenu, instellingen
- [x] Content overgenomen: volledige menukaart 2026 (182 regels), kerstmenu 2026, openingstijden, contact
- [x] Houdbaarheid:
  - [x] 20 automatische tests met CI op GitHub
  - [x] Dependabot voor updates
  - [x] Dagelijkse back-ups
  - [x] Deployscript
  - [x] Seeder die bestaande content nooit overschrijft

### Nodig van de klant ⏳
- [ ] **Akkoord op de opzet.** Een demo met de eigenaar laten doen: tien minuten zelf in het beheer werken, zonder uitleg
- [ ] **Mailbox-gegevens (SMTP)** voor de reserveringsmails
- [ ] **Teksten controleren.** "Over ons" en de privacyverklaring zijn concepten die wij hebben geschreven
- [ ] **Prijs van de Shiraz.** Die ontbreekt op hun eigen kaart
- [ ] **Eigen foodfoto's.** Nu staan er tijdelijke stockfoto's (Unsplash-licentie, zie `public/img/food/CREDITS.md`)
- [ ] **Google-reviewlink** uit het Google Bedrijfsprofiel
- [ ] **Toegang tot het domein en de DNS** (nu via Videntia), en een beslissing over de hosting
- [ ] **Google Maps.** De kaart staat direct op de pagina en Google kan cookies plaatsen. Volgens een strikte lezing van de AVG is daar toestemming voor nodig. Alternatief: eerst klikken, of OpenStreetMap

### Nog te bouwen of te beslissen 🔜
- [ ] Hosting kiezen en inrichten (zie [DEPLOY.md](DEPLOY.md))
- [ ] Off-site back-up instellen (kopie van `storage/app/backups` buiten de server)
- [ ] Uptime-monitoring op `/up`
- [ ] Optioneel: privacyvriendelijke statistieken (Plausible of Umami, zonder cookiebanner)
- [ ] Optioneel: vacaturepagina (de oude site had "Werken bij")

## Route naar live

1. **Demo en akkoord** met de klant, feedback verwerken
2. **Content compleet**: teksten, foto's en de ontbrekende prijs
3. **Hosting inrichten** en de site daar installeren op een tijdelijk adres (bijv. `nieuw.brasseriehafenstube.nl`)
4. **Acceptatie**: de klant test reserveren, ontvangt mails en past iets aan in het beheer
5. **Overstap**: DNS omzetten en SSL controleren. De oude URL's sturen automatisch door
6. **Na livegang**:
   - Google Search Console: sitemap indienen en controleren of alles geïndexeerd wordt
   - Google Bedrijfsprofiel: website-link en openingstijden controleren
   - Oude hosting en de WordPress-licenties opzeggen
7. **Onderhoud**: maandelijks de Dependabot-updates mergen als CI groen is, en een keer per kwartaal een back-up terugzetten als test

Zie [DEPLOY.md](DEPLOY.md) voor de technische stappen en [ADVIES.md](ADVIES.md) voor het adviesgesprek.
