<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Mail\ReservationGuestMail;
use App\Mail\ReservationStaffMail;
use App\Models\Reservation;
use App\Models\Setting;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    // Vaste "vandaag": maandag 30 november 2026
    private const SATURDAY = '2026-12-05';

    private const TUESDAY = '2026-12-01';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-30 12:00:00');
        $this->seed(ContentSeeder::class);
        Mail::fake();
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'party' => 4, 'date' => self::SATURDAY, 'time' => '19:00',
            'name' => 'Test Gast', 'email' => 'gast@example.com', 'phone' => '06 12345678',
            'message' => 'Kinderstoel graag', 'consent' => true, 'website' => '',
        ], $overrides);
    }

    public function test_homepage_is_server_rendered_with_name_socials_and_schema(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<h1 class="hero__title">Brasserie <span>Hafenstube</span></h1>', false)
            ->assertSee('Meerveldweg 35', false)
            ->assertSee('https://www.instagram.com/brasseriehafenstube/', false)
            ->assertSee('Hafenstube schnitzel', false)        // uitgelicht gerecht met foto
            ->assertSee('maps?q=', false)                     // kaart staat direct op de pagina
            ->assertSee('"@type":"Restaurant"', false);
    }

    public function test_menu_page_is_server_rendered_with_menu_schema(): void
    {
        $this->get('/menukaart')->assertOk()
            ->assertSee('<h1>Menukaart</h1>', false)
            ->assertSee('Wienerschnitzel')
            ->assertSee('Weihenstephaner 0,5 L')
            ->assertSee('Champagne Monthuys Grand Cru Brut')
            ->assertSee('"@type":"Menu"', false)
            ->assertSee('"price":19.95', false);
    }

    public function test_christmas_page_shows_courses_and_can_be_switched_off(): void
    {
        $this->get('/kerstmenu')->assertOk()
            ->assertSee('Kerstmenu bij Brasserie Hafenstube')
            ->assertSee('Bosbessendessert van de chef')
            ->assertSee('€ 74,50');

        Setting::putMany(['christmas' => [...Setting::get('christmas'), 'active' => false]]);
        $this->get('/kerstmenu')->assertNotFound();
        $this->get('/')->assertDontSee('/kerstmenu"', false);
    }

    public function test_seo_files_and_old_wordpress_urls(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>'.url('/menukaart').'</loc>', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'));
        $this->get('/brasserie-hafenstube-kerstmenu')->assertRedirect('/kerstmenu')->assertStatus(301);
        $this->get('/cookiebeleid-eu')->assertRedirect('/privacy');
    }

    public function test_privacy_page_renders(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('Privacyverklaring')->assertSee('noindex', false);
    }

    public function test_date_picker_gets_closed_days_from_opening_hours(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('/data-config=\'([^\']+)\'/', $html, $m);
        $config = json_decode(html_entity_decode($m[1]), true);

        $this->assertSame([2], $config['closedWeekdays']);              // dinsdag dicht
        $this->assertSame('2026-12-25', $config['closedRanges'][0]['from']); // kerst
        $this->assertSame('2026-12-01', $config['firstDate']);           // vandaag alleen telefonisch
    }

    public function test_saturday_slots_follow_opening_and_kitchen_hours(): void
    {
        $this->getJson('/reserveren/beschikbaarheid?date='.self::SATURDAY.'&party=2')
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('times.0', '16:30')   // zaterdag open 16:30
            ->assertJsonPath('times', fn ($t) => end($t) === '20:30'); // keuken 21:00 − 30 min
    }

    public function test_closed_weekday_today_and_closed_dates_are_unavailable(): void
    {
        $this->getJson('/reserveren/beschikbaarheid?date='.self::TUESDAY)->assertJsonPath('available', false)
            ->assertJsonPath('reason', 'Op dinsdag zijn we gesloten.');
        $this->getJson('/reserveren/beschikbaarheid?date=2026-11-30')->assertJsonPath('available', false);
        $this->getJson('/reserveren/beschikbaarheid?date=2026-12-25')->assertJsonPath('available', false)
            ->assertJsonPath('reason', fn ($r) => str_contains($r, 'Kerstdag'));
    }

    public function test_guest_can_request_a_reservation(): void
    {
        $this->postJson('/reserveren', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('status', 'pending');

        $reservation = Reservation::sole();
        $this->assertSame(ReservationStatus::Pending, $reservation->status);
        $this->assertSame('19:00', $reservation->time);
        $this->assertSame(4, $reservation->party);

        Mail::assertSent(ReservationGuestMail::class, fn ($m) => $m->hasTo('gast@example.com'));
        Mail::assertSent(ReservationStaffMail::class, fn ($m) => $m->hasTo('info@brasseriehafenstube.nl'));
    }

    public function test_auto_confirm_setting_confirms_immediately(): void
    {
        Setting::putMany(['reservations' => [...Setting::get('reservations'), 'auto_confirm' => true]]);

        $this->postJson('/reserveren', $this->validPayload())->assertCreated()->assertJsonPath('status', 'confirmed');
    }

    public function test_invalid_requests_are_rejected(): void
    {
        $this->postJson('/reserveren', $this->validPayload(['date' => self::TUESDAY]))->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->postJson('/reserveren', $this->validPayload(['time' => '21:30']))->assertUnprocessable()->assertJsonValidationErrors('time');
        $this->postJson('/reserveren', $this->validPayload(['party' => 12]))->assertUnprocessable()->assertJsonValidationErrors('party');
        $this->postJson('/reserveren', $this->validPayload(['consent' => false]))->assertUnprocessable()->assertJsonValidationErrors('consent');
        $this->postJson('/reserveren', $this->validPayload(['website' => 'spam']))->assertUnprocessable();

        $this->assertDatabaseCount('reservations', 0);
        Mail::assertNothingSent();
    }

    public function test_full_time_slots_disappear_when_capacity_is_set(): void
    {
        Setting::putMany(['reservations' => [...Setting::get('reservations'), 'capacity_per_slot' => 8]]);
        Reservation::create([...collect($this->validPayload(['party' => 6]))->except(['consent', 'website'])->all(), 'status' => ReservationStatus::Confirmed]);

        $this->getJson('/reserveren/beschikbaarheid?date='.self::SATURDAY.'&party=4')
            ->assertJsonPath('times', fn ($t) => ! in_array('19:00', $t, true) && in_array('19:30', $t, true));
        $this->postJson('/reserveren', $this->validPayload(['party' => 4]))->assertUnprocessable()->assertJsonValidationErrors('time');
        $this->postJson('/reserveren', $this->validPayload(['party' => 2]))->assertCreated();
    }
}
