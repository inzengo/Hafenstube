<?php

namespace Database\Seeders;

use App\Models\MenuCategory;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Startcontent, overgenomen van de huidige site en de menukaart-PDF (2026).
 * Daarna beheert de zaak alles zelf via /admin.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        // Veilig om vaker te draaien: bestaande content (door de zaak aangepast) nooit overschrijven.
        if (Setting::query()->exists() || MenuCategory::query()->exists()) {
            $this->command?->info('Content bestaat al; ContentSeeder overgeslagen.');

            return;
        }

        DB::transaction(function () {
            $this->settings();
            $this->menu();
        });
    }

    private function settings(): void
    {
        Setting::putMany([
            'general' => [
                'tagline' => 'Het adres voor befaamde schnitzels, spareribs en visgerechten in Grevenbicht/Papenhoven.',
                'hours_note' => 'De keuken sluit om 21:00.',
                'hero_image' => null,
            ],
            'seo' => [
                'title' => 'Brasserie Hafenstube · Schnitzels, spareribs & vis in Papenhoven',
                'description' => 'Brasserie Hafenstube in Papenhoven: befaamde schnitzels, spareribs en visgerechten, met een groot terras. Bekijk de menukaart en reserveer online.',
            ],
            'announcement' => [
                'active' => true,
                'text' => 'Kerstdiner op 1e & 2e Kerstdag · € 74,50 p.p. · alleen telefonisch',
                'link' => '/kerstmenu',
                'link_text' => 'Bekijk het kerstmenu',
            ],
            'about' => [
                'title' => 'Welkom bij Hafenstube',
                'body' => "Midden in het groen tussen Grevenbicht en Papenhoven vind je Brasserie Hafenstube. Een plek waar je aanschuift voor een eerlijke schnitzel, malse spareribs of verse vis, en blijft hangen voor nog een drankje.\n\nBinnen zit je warm en sfeervol, buiten wacht een ruim terras met uitzicht over de velden. Kinderen zijn welkom, en hondenpootjes op het terras ook.",
                'signature' => 'Kim, Danny, Yvon en Edo',
                'image' => null,
            ],
            'terrace' => [
                'title' => 'Ons terras',
                'text' => "Geniet van een moment van rust en verwennerij op het sfeervolle terras van Brasserie Hafenstube. Overdag in de zon, 's avonds onder de lampjes.",
                'note' => 'Honden zijn welkom op het terras 🐶',
                'images' => [],
            ],
            'christmas' => [
                'active' => true,
                'title' => 'Kerst bij Hafenstube',
                'text' => 'Echt lekkere feestdagen vier je bij Brasserie Hafenstube. Op 1e en 2e Kerstdag verwelkomen we je met een speciaal kerstmenu en een warme, feestelijke sfeer.',
                'price' => '74,50',
                'details' => [
                    'Geopend op 1e en 2e Kerstdag van 12:00 tot 16:00 en van 18:00 tot 22:00',
                    'Reserveren alleen telefonisch',
                    'Geef je menukeuze vooraf aan ons door',
                    'Bij de tournedos graag de gewenste garing (rare, medium of well done)',
                ],
                'note' => null,
                'image' => null,
                // Overgenomen uit Menu_Kerst_2026.pdf
                'courses' => [
                    ['title' => 'Voorgerechten', 'dishes' => [
                        ['name' => 'Carpaccio', 'description' => 'Ossenhaas, Parmezaanse kaas, rucola, zongedroogde tomaat, pijnboompitten en truffelmayonaise'],
                        ['name' => 'Kipcocktail', 'description' => 'Botersla, kipfilet, mandarijn en cocktailsaus'],
                        ['name' => 'Caprese', 'description' => 'Cherrytomaat, burrata en balsamico'],
                    ]],
                    ['title' => 'Soepen', 'dishes' => [
                        ['name' => 'Kippensoep', 'description' => null],
                        ['name' => 'Runderbouillon', 'description' => null],
                        ['name' => 'Tomatensoep', 'description' => null],
                    ]],
                    ['title' => 'Hoofdgerechten', 'dishes' => [
                        ['name' => 'Tournedos', 'description' => 'Ossenhaas, warme groentjes en saus naar keuze'],
                        ['name' => 'Kabeljauwhaas', 'description' => 'Kabeljauwhaas, aardappelpuree en bieslooksaus'],
                        ['name' => 'Konijn', 'description' => 'Konijn, aardappelpuree en warme groentjes'],
                        ['name' => 'Schnitzel', 'description' => 'Schnitzel, warme groentjes en saus naar keuze'],
                    ]],
                    ['title' => 'Nagerechten', 'dishes' => [
                        ['name' => 'We maken er een potje van', 'description' => 'Chocolademousse, Oreo-crumble en witte chocolade'],
                        ['name' => 'Bosbessendessert van de chef', 'description' => 'Bosbessenijs, bosbessen en coulis van bosbes'],
                    ]],
                ],
            ],
            'giftcard' => [
                'active' => true,
                'title' => 'Cadeaubon',
                'text' => 'Iemand echt in het zonnetje zetten? Geef een smaakvol moment cadeau met onze dinerbon, voor elk gewenst bedrag. Vraag ernaar bij ons personeel.',
            ],
            'contact' => [
                'street' => 'Meerveldweg 35',
                'postal' => '6124 AM',
                'city' => 'Papenhoven',
                'phone' => '06 516 992 98',
                'email' => 'info@brasseriehafenstube.nl',
                'instagram' => 'https://www.instagram.com/brasseriehafenstube/',
                'facebook' => 'https://www.facebook.com/Hafenstube/',
                'tripadvisor' => null,
                'google_review' => null, // link "Schrijf een review" uit Google Bedrijfsprofiel
            ],
            'hours' => [
                ['weekday' => 1, 'closed' => false, 'open' => '17:00', 'close' => '22:00'],
                ['weekday' => 2, 'closed' => true, 'open' => null, 'close' => null],
                ['weekday' => 3, 'closed' => false, 'open' => '17:00', 'close' => '22:00'],
                ['weekday' => 4, 'closed' => false, 'open' => '17:00', 'close' => '22:00'],
                ['weekday' => 5, 'closed' => false, 'open' => '17:00', 'close' => '22:00'],
                ['weekday' => 6, 'closed' => false, 'open' => '16:30', 'close' => '22:00'],
                ['weekday' => 7, 'closed' => false, 'open' => '13:00', 'close' => '22:00'],
            ],
            'closed_dates' => [
                ['from' => now()->year.'-12-25', 'until' => now()->year.'-12-26', 'note' => 'Op 1e en 2e Kerstdag reserveer je telefonisch voor ons kerstdiner.'],
            ],
            'reservations' => [
                'enabled' => true,
                'max_party' => 6,
                'slot_minutes' => 30,
                'kitchen_close' => '21:00',
                'last_seating_minutes' => 30,
                'capacity_per_slot' => 0,
                'same_day_by_phone' => true,
                'max_days_ahead' => 90,
                'auto_confirm' => false,
                'notify_email' => null,
            ],
            'reservation_text' => [
                'intro' => 'Online reserveren kan tot en met 6 personen. Voor vandaag, grotere groepen of het kerstdiner bel je ons even.',
            ],
            'menu' => [
                'notes' => ['Keuken geopend tot 21:00', 'Let op: 1 rekening per tafel', 'Allergieën? Meld het ons!'],
            ],
            'privacy' => [
                'body' => $this->privacyText(),
            ],
        ]);
    }

    /**
     * Tijdelijke sfeerfoto's (Unsplash-licentie, vrij te gebruiken) tot er eigen
     * foodfoto's zijn. Ze staan in de uploadmap zodat de zaak ze in het beheer kan vervangen.
     */
    private const CATEGORY_IMAGES = [
        'Hafenstube Classics' => 'schnitzel.jpg',
        'Vleesgerechten' => 'spareribs-2.jpg',
        'Visgerechten' => 'zalm.jpg',
        'Desserts' => 'dessert.jpg',
    ];

    private const FEATURED_DISHES = [
        'Hafenstube schnitzel' => 'schnitzel-2.jpg',
        'Spareribs' => 'spareribs.jpg',
        'Tournedos (250 gr)' => 'steak.jpg',
        'Zalmfilet' => 'zalm.jpg',
    ];

    private function menu(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/menu.json'), true);
        $sort = 0;

        foreach ($data['sections'] as $section) {
            foreach ($section['categories'] as $cat) {
                $category = MenuCategory::create([
                    'section' => $section['id'],
                    'title' => $cat['title'],
                    'note' => $cat['note'] ?? null,
                    'featured' => $cat['featured'] ?? false,
                    'compact' => $cat['compact'] ?? false,
                    'image' => $this->photo(self::CATEGORY_IMAGES[$cat['title']] ?? null),
                    'sort' => $sort++,
                ]);

                foreach ($cat['items'] as $i => $item) {
                    $numeric = is_numeric($item['price'] ?? null);
                    $featured = self::FEATURED_DISHES[$item['name']] ?? null;
                    $category->items()->create([
                        'name' => $item['name'],
                        'description' => $item['desc'] ?? null,
                        'price' => $numeric ? $item['price'] : null,
                        'price_label' => $numeric || blank($item['price'] ?? null) ? null : $item['price'],
                        'suffix' => $item['suffix'] ?? null,
                        'tag' => $item['tag'] ?? null,
                        'image' => $this->photo($featured),
                        'featured' => (bool) $featured,
                        'sort' => $i,
                    ]);
                }
            }
        }
    }

    /** Kopieert een startfoto naar public/uploads/menu en geeft het pad op de uploads-disk terug. */
    private function photo(?string $file): ?string
    {
        if (! $file || ! is_file($source = public_path('img/food/'.$file))) {
            return null;
        }
        Storage::disk('uploads')->put('menu/'.$file, file_get_contents($source));

        return 'menu/'.$file;
    }

    private function privacyText(): string
    {
        return <<<'HTML'
<p><em>Concepttekst: laat deze controleren voordat de site live gaat.</em></p>
<h2>Wie zijn wij</h2>
<p>Brasserie Hafenstube, Meerveldweg 35, 6124 AM Papenhoven. Vragen over je gegevens? Mail naar info@brasseriehafenstube.nl.</p>
<h2>Welke gegevens we verwerken</h2>
<p>Als je online reserveert, bewaren we je naam, e-mailadres, telefoonnummer, de datum, tijd en het aantal personen, en een eventuele opmerking. We gebruiken deze gegevens alleen om je reservering te verwerken en contact met je op te nemen over je bezoek.</p>
<h2>Hoe lang we ze bewaren</h2>
<p>Reserveringsgegevens verwijderen we uiterlijk 12 maanden na je bezoek.</p>
<h2>Cookies</h2>
<p>Deze website plaatst zelf geen tracking- of advertentiecookies. Alleen een technisch noodzakelijke sessiecookie wordt gebruikt om het reserveringsformulier te beveiligen.</p>
<h2>Google Maps</h2>
<p>Op de contactpagina tonen we een kaart van Google Maps. Google kan daarbij gegevens zoals je IP-adres verwerken en cookies plaatsen. Zie het <a href="https://policies.google.com/privacy?hl=nl" target="_blank" rel="noopener">privacybeleid van Google</a>.</p>
<h2>Je rechten</h2>
<p>Je kunt ons altijd vragen je gegevens in te zien, te corrigeren of te verwijderen. Neem daarvoor contact met ons op.</p>
HTML;
    }
}
