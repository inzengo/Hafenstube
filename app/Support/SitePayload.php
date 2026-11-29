<?php

namespace App\Support;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Alle content voor de publieke pagina's, in één array.
 * De pagina's worden op de server gerenderd (goed voor Google); alleen het
 * reserveerformulier is een Vue-component.
 */
class SitePayload
{
    public const DAYS = [1 => 'Maandag', 2 => 'Dinsdag', 3 => 'Woensdag', 4 => 'Donderdag', 5 => 'Vrijdag', 6 => 'Zaterdag', 7 => 'Zondag'];

    public const NAME = 'Brasserie Hafenstube';

    public function __construct(private ReservationRules $rules) {}

    public function site(): array
    {
        $s = Setting::allValues();

        return [
            'name' => self::NAME,
            'tagline' => $s['general']['tagline'] ?? '',
            'heroImage' => self::image($s['general']['hero_image'] ?? null, '/img/brasserie-4.jpg'),
            'hoursNote' => $s['general']['hours_note'] ?? null,
            'announcement' => $this->announcement($s),
            'about' => [
                'title' => $s['about']['title'] ?? '',
                'paragraphs' => $this->paragraphs($s['about']['body'] ?? ''),
                'signature' => $s['about']['signature'] ?? '',
                'image' => self::image($s['about']['image'] ?? null, '/img/terras-avond.jpg'),
            ],
            'terrace' => [
                'title' => $s['terrace']['title'] ?? '',
                'text' => $s['terrace']['text'] ?? '',
                'note' => $s['terrace']['note'] ?? '',
                'images' => collect($s['terrace']['images'] ?? [])->map(fn ($p) => self::image($p))->filter()->values()->all()
                    ?: ['/img/brasserie-2.jpg', '/img/terras-zon.jpg'],
            ],
            'christmas' => $this->christmas($s['christmas'] ?? []),
            'giftcard' => $s['giftcard'] ?? ['active' => false],
            'contact' => $this->contact($s['contact'] ?? []),
            'hours' => collect($s['hours'] ?? [])->sortBy('weekday')->map(fn ($h) => [
                'weekday' => (int) $h['weekday'],
                'day' => self::DAYS[(int) $h['weekday']] ?? '',
                'closed' => (bool) ($h['closed'] ?? false),
                'open' => ! empty($h['open']) ? substr($h['open'], 0, 5) : null,
                'close' => ! empty($h['close']) ? substr($h['close'], 0, 5) : null,
            ])->values()->all(),
            'menuNotes' => array_values(array_filter($s['menu']['notes'] ?? [])),
        ];
    }

    public function reservationConfig(): array
    {
        $cfg = $this->rules->config();

        return [
            'enabled' => (bool) $cfg['enabled'],
            'intro' => Setting::get('reservation_text.intro'),
            'maxParty' => (int) $cfg['max_party'],
            'firstDate' => $this->rules->firstBookableDate()->toDateString(),
            'lastDate' => $this->rules->lastBookableDate()->toDateString(),
            'autoConfirm' => (bool) $cfg['auto_confirm'],
            // Zodat de datumkiezer gesloten dagen al uitgrijst (de server controleert ook)
            'closedWeekdays' => collect(Setting::get('hours', []))
                ->filter(fn ($h) => ! empty($h['closed']) || empty($h['open']) || empty($h['close']))
                ->pluck('weekday')->map(fn ($d) => (int) $d)->values()->all(),
            'closedRanges' => collect(Setting::get('closed_dates', []))->map(fn ($r) => [
                'from' => $r['from'],
                'until' => $r['until'] ?: $r['from'],
                'note' => $r['note'] ?? null,
            ])->values()->all(),
        ];
    }

    /** @return list<array> secties (eten/drinken/wijn) met categorieën en regels */
    public function menu(): array
    {
        $categories = MenuCategory::query()->where('active', true)->orderBy('sort')
            ->with(['items' => fn ($q) => $q->where('active', true)])
            ->get()->groupBy('section');

        return collect(MenuCategory::SECTIONS)
            ->map(fn ($title, $id) => [
                'id' => $id,
                'title' => $title,
                'categories' => ($categories[$id] ?? collect())->map(fn (MenuCategory $cat) => [
                    'id' => 'menu-'.str($cat->title)->slug(),
                    'title' => $cat->title,
                    'note' => $cat->note,
                    'featured' => $cat->featured,
                    'compact' => $cat->compact,
                    'image' => self::image($cat->image),
                    'items' => $cat->items->map(fn (MenuItem $i) => $this->item($i))->values()->all(),
                ])->values()->all(),
            ])
            ->filter(fn ($section) => count($section['categories']))
            ->values()->all();
    }

    /** Gerechten met foto die "uitgelicht" staan: de blokjes op de homepage. */
    public function featuredDishes(int $limit = 6): array
    {
        return MenuItem::query()->where('featured', true)->where('active', true)->whereNotNull('image')
            ->whereHas('category', fn ($q) => $q->where('active', true))
            ->with('category')->orderBy('sort')->limit($limit)->get()
            ->map(fn (MenuItem $i) => [...$this->item($i), 'category' => $i->category->title, 'anchor' => 'menu-'.str($i->category->title)->slug()])
            ->all();
    }

    /** schema.org Restaurant: naam, adres, tijden, socials, menu en reserveren voor Google. */
    public function restaurantSchema(): array
    {
        $site = $this->site();
        $c = $site['contact'];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Restaurant',
            '@id' => url('/').'#restaurant',
            'name' => self::NAME,
            'description' => $site['tagline'],
            'url' => url('/'),
            'image' => [url($site['heroImage']), url('/img/terras-avond.jpg')],
            'logo' => url('/img/logo.svg'),
            'telephone' => $c['phoneIntl'] ?? null,
            'email' => $c['email'] ?? null,
            'priceRange' => '€€',
            'servesCuisine' => ['Schnitzels', 'Spareribs', 'Vis', 'Brasserie'],
            'acceptsReservations' => url('/#reserveren'),
            'hasMenu' => url('/menukaart'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $c['street'] ?? null,
                'postalCode' => $c['postal'] ?? null,
                'addressLocality' => $c['city'] ?? null,
                'addressRegion' => 'Limburg',
                'addressCountry' => 'NL',
            ],
            'openingHoursSpecification' => collect($site['hours'])->reject(fn ($h) => $h['closed'] || ! $h['open'] || ! $h['close'])->map(fn ($h) => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => 'https://schema.org/'.['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$h['weekday'] - 1],
                'opens' => $h['open'],
                'closes' => $h['close'],
            ])->values()->all(),
            'sameAs' => array_values(array_filter([$c['instagram'] ?? null, $c['facebook'] ?? null, $c['tripadvisor'] ?? null])),
        ]);
    }

    /** schema.org Menu: alle gerechten met prijs, zodat Google het menu kan tonen. */
    public function menuSchema(array $menu): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Menu',
            'name' => 'Menukaart '.self::NAME,
            'url' => url('/menukaart'),
            'inLanguage' => 'nl',
            'hasMenuSection' => collect($menu)->flatMap(fn ($section) => $section['categories'])->map(fn ($cat) => array_filter([
                '@type' => 'MenuSection',
                'name' => $cat['title'],
                'description' => $cat['note'],
                'image' => $cat['image'] ? url($cat['image']) : null,
                'hasMenuItem' => collect($cat['items'])->map(fn ($i) => array_filter([
                    '@type' => 'MenuItem',
                    'name' => $i['name'],
                    'description' => $i['desc'] ?? null,
                    'offers' => isset($i['amount']) ? ['@type' => 'Offer', 'price' => $i['amount'], 'priceCurrency' => 'EUR'] : null,
                ]))->all(),
            ]))->values()->all(),
        ];
    }

    public static function image(?string $path, ?string $fallback = null): ?string
    {
        if (! $path) {
            return $fallback;
        }

        return str_starts_with($path, '/') ? $path : Storage::disk('uploads')->url($path);
    }

    private function item(MenuItem $i): array
    {
        return array_filter([
            'name' => $i->name,
            'desc' => $i->description,
            'price' => $i->displayPrice(),
            'amount' => $i->price !== null && ! $i->price_label ? (float) $i->price : null,
            'suffix' => $i->suffix,
            'tag' => $i->tag,
            'image' => self::image($i->image),
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** Balk verbergen als hij naar een uitgezette kerstpagina zou linken (geen dode links). */
    private function announcement(array $s): array
    {
        $a = $s['announcement'] ?? ['active' => false];
        if (($a['link'] ?? null) === '/kerstmenu' && empty($s['christmas']['active'])) {
            $a['active'] = false;
        }

        return $a;
    }

    private function christmas(array $c): array
    {
        return [
            'active' => (bool) ($c['active'] ?? false),
            'title' => $c['title'] ?? 'Kerst bij Hafenstube',
            'text' => $c['text'] ?? '',
            'price' => $c['price'] ?? null,
            'details' => array_values(array_filter($c['details'] ?? [])),
            'courses' => collect($c['courses'] ?? [])->map(fn ($course) => [
                'title' => $course['title'] ?? '',
                'dishes' => array_values(array_filter($course['dishes'] ?? [], fn ($d) => ! empty($d['name']))),
            ])->filter(fn ($course) => $course['title'] && $course['dishes'])->values()->all(),
            'note' => $c['note'] ?? null,
            'image' => self::image($c['image'] ?? null, '/img/brasserie-4.jpg'),
        ];
    }

    private function contact(array $c): array
    {
        $digits = preg_replace('/\D/', '', $c['phone'] ?? '');
        $intl = $digits ? '+31'.ltrim($digits, '0') : null;
        $address = trim(($c['street'] ?? '').', '.($c['postal'] ?? '').' '.($c['city'] ?? ''), ', ');

        $socials = array_values(array_filter([
            ! empty($c['instagram']) ? ['key' => 'instagram', 'label' => 'Instagram', 'url' => $c['instagram']] : null,
            ! empty($c['facebook']) ? ['key' => 'facebook', 'label' => 'Facebook', 'url' => $c['facebook']] : null,
            $intl ? ['key' => 'whatsapp', 'label' => 'WhatsApp', 'url' => 'https://wa.me/'.ltrim($intl, '+')] : null,
            ! empty($c['tripadvisor']) ? ['key' => 'tripadvisor', 'label' => 'Tripadvisor', 'url' => $c['tripadvisor']] : null,
        ]));

        return [
            ...$c,
            'address' => $address,
            'phoneIntl' => $intl,
            'socials' => $socials,
            'mapsUrl' => 'https://www.google.com/maps/search/?api=1&query='.urlencode(self::NAME.' '.$address),
            'mapsEmbed' => 'https://www.google.com/maps?q='.urlencode(self::NAME.', '.$address).'&output=embed',
            'reviewUrl' => $c['google_review'] ?? null,
        ];
    }

    private function paragraphs(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $text))));
    }
}
