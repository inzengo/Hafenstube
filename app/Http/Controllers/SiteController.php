<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\SitePayload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

class SiteController extends Controller
{
    public function __construct(private SitePayload $payload) {}

    public function home(): View
    {
        $site = $this->payload->site();

        return view('pages.home', [
            'site' => $site,
            'dishes' => $this->payload->featuredDishes(),
            'reservations' => $this->payload->reservationConfig(),
            'seo' => [
                'title' => Setting::get('seo.title') ?: 'Brasserie Hafenstube · Schnitzels, spareribs & vis in Papenhoven',
                'description' => Setting::get('seo.description') ?: $site['tagline'],
                'image' => $site['heroImage'],
            ],
            'schemas' => [$this->payload->restaurantSchema()],
        ]);
    }

    public function menu(): View
    {
        $site = $this->payload->site();
        $menu = $this->payload->menu();

        return view('pages.menu', [
            'site' => $site,
            'menu' => $menu,
            'seo' => [
                'title' => 'Menukaart · Brasserie Hafenstube Papenhoven',
                'description' => 'Bekijk de menukaart van Brasserie Hafenstube: befaamde schnitzels, spareribs, steaks, vis, salades en desserts. Plus bieren van de tap, wijnen en cocktails.',
                'image' => '/img/food/schnitzel-2.jpg',
            ],
            'schemas' => [$this->payload->menuSchema($menu), $this->breadcrumbs('Menukaart', '/menukaart')],
        ]);
    }

    public function christmas(): View
    {
        $site = $this->payload->site();
        abort_unless($site['christmas']['active'], 404);
        $c = $site['christmas'];

        return view('pages.christmas', [
            'site' => $site,
            'seo' => [
                'title' => 'Kerstmenu '.now()->year.' · Kerstdiner bij Brasserie Hafenstube',
                'description' => str($c['text'])->limit(155)->toString(),
                'image' => $c['image'],
            ],
            'schemas' => [$this->breadcrumbs('Kerstmenu', '/kerstmenu')],
        ]);
    }

    public function privacy(): View
    {
        return view('pages.privacy', [
            'site' => $this->payload->site(),
            'body' => Setting::get('privacy.body', ''),
            'seo' => ['title' => 'Privacyverklaring · Brasserie Hafenstube', 'description' => '', 'noindex' => true],
            'schemas' => [],
        ]);
    }

    public function sitemap(): Response
    {
        $urls = collect([
            ['loc' => url('/'), 'priority' => '1.0'],
            ['loc' => url('/menukaart'), 'priority' => '0.9'],
            Setting::get('christmas.active') ? ['loc' => url('/kerstmenu'), 'priority' => '0.8'] : null,
        ])->filter();
        $lastmod = Setting::query()->max('updated_at');

        return response()->view('sitemap', ['urls' => $urls, 'lastmod' => $lastmod ? date('Y-m-d', strtotime($lastmod)) : null])
            ->header('Content-Type', 'application/xml');
    }

    private function breadcrumbs(string $name, string $path): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $name, 'item' => url($path)],
            ],
        ];
    }
}
