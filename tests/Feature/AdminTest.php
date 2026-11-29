<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Filament\Pages\Settings\GeneralSettings;
use App\Filament\Pages\Settings\OpeningHours;
use App\Filament\Pages\Settings\SiteTexts;
use App\Filament\Resources\MenuCategories\Pages\EditMenuCategory;
use App\Filament\Resources\MenuItems\Pages\ListMenuItems;
use App\Models\MenuItem;
use App\Filament\Resources\Reservations\Pages\ListReservations;
use App\Mail\ReservationGuestMail;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        auth()->logout();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_pages_render(): void
    {
        foreach (['/admin', '/admin/reservations', '/admin/reservations/create', '/admin/menu-categories',
            '/admin/menu-categories/1/edit', '/admin/menu-items', '/admin/openingstijden', '/admin/teksten',
            '/admin/kerstmenu', '/admin/instellingen'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_confirming_a_reservation_mails_the_guest(): void
    {
        Mail::fake();
        $reservation = Reservation::create([
            'date' => today()->addDays(3), 'time' => '19:00', 'party' => 2, 'name' => 'Gast',
            'email' => 'gast@example.com', 'phone' => '0612345678', 'status' => ReservationStatus::Pending,
        ]);

        Livewire::test(ListReservations::class)->callTableAction('confirm', $reservation);

        $this->assertSame(ReservationStatus::Confirmed, $reservation->fresh()->status);
        Mail::assertSent(ReservationGuestMail::class);
    }

    public function test_reservation_tabs_really_filter(): void
    {
        $make = fn ($date, $status) => Reservation::create([
            'date' => $date, 'time' => '19:00', 'party' => 2, 'name' => 'Gast', 'email' => 'g@example.com',
            'phone' => '0612345678', 'status' => $status,
        ]);
        $today = $make(today(), ReservationStatus::Confirmed);
        $pending = $make(today()->addDays(2), ReservationStatus::Pending);
        $past = $make(today()->subDays(3), ReservationStatus::Confirmed);

        Livewire::test(ListReservations::class)
            ->assertCanSeeTableRecords([$today, $pending])->assertCanNotSeeTableRecords([$past])   // standaard: komend
            ->set('activeTab', 'vandaag')->assertCanSeeTableRecords([$today])->assertCanNotSeeTableRecords([$pending, $past])
            ->set('activeTab', 'nieuw')->assertCanSeeTableRecords([$pending])->assertCanNotSeeTableRecords([$today, $past])
            ->set('activeTab', 'afgelopen')->assertCanSeeTableRecords([$past])->assertCanNotSeeTableRecords([$today, $pending]);
    }

    public function test_opening_hours_save_and_show_on_the_site(): void
    {
        Livewire::test(OpeningHours::class)
            ->set('data.hours.1.closed', false)           // dinsdag open
            ->set('data.hours.1.open', '17:00')
            ->set('data.hours.1.close', '22:00')
            ->set('data.hours.0.closed', true)            // maandag dicht
            ->call('save')
            ->assertHasNoErrors();

        $hours = collect(Setting::get('hours'))->keyBy('weekday');
        $this->assertFalse($hours[2]['closed']);
        $this->assertSame('17:00', $hours[2]['open']);
        $this->assertTrue($hours[1]['closed']);
        $this->assertNull($hours[1]['open']);
        $this->assertSame('De keuken sluit om 21:00.', Setting::get('general.hours_note'));
    }

    public function test_settings_pages_do_not_overwrite_each_other(): void
    {
        Livewire::test(SiteTexts::class)
            ->set('data.general.tagline', 'Nieuwe tagline uit het beheer.')
            ->call('save')->assertHasNoErrors();
        // Openingstijden-pagina bewaart ook "general" (de opmerking), maar mag de tagline niet wissen
        Livewire::test(OpeningHours::class)->call('save')->assertHasNoErrors();
        Livewire::test(GeneralSettings::class)->call('save')->assertHasNoErrors();

        $this->assertSame('Nieuwe tagline uit het beheer.', Setting::get('general.tagline'));
        $this->get('/')->assertOk()->assertSee('Nieuwe tagline uit het beheer.');
    }

    public function test_prices_accept_a_comma_in_the_quick_price_table(): void
    {
        $item = MenuItem::where('name', 'Wienerschnitzel')->firstOrFail();

        Livewire::test(ListMenuItems::class)
            ->call('updateTableColumnState', 'price', (string) $item->getKey(), '21,50');

        $this->assertSame('21.50', $item->fresh()->price);
        $this->get('/menukaart')->assertSee('21,50');
    }

    public function test_prices_accept_a_comma_in_the_category_editor(): void
    {
        $item = MenuItem::where('name', 'Uiensoep')->firstOrFail();
        $page = Livewire::test(EditMenuCategory::class, ['record' => $item->menu_category_id]);
        $key = collect($page->get('data.items'))->search(fn ($row) => $row['name'] === 'Uiensoep');

        $page->assertSet("data.items.{$key}.price", '9,50')   // getoond met komma
            ->set("data.items.{$key}.price", '10,25')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('10.25', $item->fresh()->price);
    }
}
