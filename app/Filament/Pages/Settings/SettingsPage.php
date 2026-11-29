<?php

namespace App\Filament\Pages\Settings;

use App\Models\Setting;
use App\Support\ReservationRules;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;

/**
 * Basis voor de beheerpagina's die site-content uit de settings-tabel bewerken.
 * Elke pagina bewerkt alleen haar eigen velden; de rest blijft ongemoeid.
 *
 * @property-read Schema $form
 */
abstract class SettingsPage extends Page
{
    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** Waar "Bekijk op de website" naartoe gaat. */
    protected string $previewUrl = '/';

    /** @return list<\Filament\Schemas\Components\Component> */
    abstract protected function fields(): array;

    public function mount(): void
    {
        $values = Setting::allValues();
        $values['reservations'] = array_merge(ReservationRules::DEFAULTS, $values['reservations'] ?? []);

        $hours = collect($values['hours'] ?? [])->keyBy('weekday');
        $values['hours'] = collect(range(1, 7))
            ->map(fn ($d) => $hours[$d] ?? ['weekday' => $d, 'closed' => true, 'open' => null, 'close' => null])->all();

        $this->form->fill($values);
    }

    public function save(): void
    {
        $data = $this->normalize($this->form->getState());
        $current = Setting::allValues();

        // Groepen samenvoegen: velden van andere pagina's in dezelfde groep blijven staan.
        // Lijsten (openingstijden, sluitingsdagen, gangen) worden in hun geheel vervangen.
        $merged = [];
        foreach ($data as $key => $value) {
            $old = $current[$key] ?? null;
            $merged[$key] = is_array($value) && ! array_is_list($value) && is_array($old) && ! array_is_list($old)
                ? array_merge($old, $value)
                : $value;
        }
        Setting::putMany($merged);

        Notification::make()->success()->title('Opgeslagen')->body('De wijzigingen staan direct op de website.')->send();
    }

    /** Repeater-sleutels opschonen, lege regels weg. */
    protected function normalize(array $data): array
    {
        if (isset($data['hours'])) {
            $data['hours'] = collect($data['hours'])->map(function ($day) {
                $closed = (bool) ($day['closed'] ?? false);

                return [
                    'weekday' => (int) $day['weekday'],
                    'closed' => $closed,
                    // Uitgeschakelde velden (gesloten dag) worden niet meegestuurd
                    'open' => $closed ? null : ($day['open'] ?? null),
                    'close' => $closed ? null : ($day['close'] ?? null),
                ];
            })->values()->all();
        }
        if (isset($data['closed_dates'])) {
            $data['closed_dates'] = array_values($data['closed_dates']);
        }
        foreach (['christmas.details', 'menu.notes'] as $path) {
            [$group, $field] = explode('.', $path);
            if (isset($data[$group][$field])) {
                $data[$group][$field] = array_values(array_filter($data[$group][$field]));
            }
        }
        if (isset($data['christmas']['courses'])) {
            $data['christmas']['courses'] = collect($data['christmas']['courses'])
                ->map(fn ($c) => [...$c, 'dishes' => array_values($c['dishes'] ?? [])])->values()->all();
        }

        return $data;
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->fields());
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Opslaan')->submit('save')->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label('Bekijk op de website')->color('gray')
                ->icon('heroicon-o-arrow-top-right-on-square')->url($this->previewUrl, shouldOpenInNewTab: true),
        ];
    }
}
