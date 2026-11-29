<?php

namespace App\Filament\Pages\Settings;

use App\Support\SitePayload;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class OpeningHours extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Openingstijden';

    protected static ?string $title = 'Openingstijden & sluitingsdagen';

    protected static ?string $slug = 'openingstijden';

    protected static ?int $navigationSort = 3;

    protected string $previewUrl = '/#openingstijden';

    protected function fields(): array
    {
        $rows = [];
        foreach (SitePayload::DAYS as $weekday => $day) {
            $i = $weekday - 1;
            $closed = fn (Get $get) => (bool) $get("hours.{$i}.closed");
            $rows[] = Grid::make(['default' => 2, 'md' => 4])->schema([
                Hidden::make("hours.{$i}.weekday"),
                Text::make($day)->weight(FontWeight::SemiBold),
                Toggle::make("hours.{$i}.closed")->label('Gesloten')->live()->inline(),
                TimePicker::make("hours.{$i}.open")->hiddenLabel()->prefix('van')->native(false)->seconds(false)->format('H:i')
                    ->hidden($closed)->required(fn (Get $get) => ! $get("hours.{$i}.closed")),
                TimePicker::make("hours.{$i}.close")->hiddenLabel()->prefix('tot')->native(false)->seconds(false)->format('H:i')
                    ->hidden($closed)->required(fn (Get $get) => ! $get("hours.{$i}.closed")),
            ]);
        }

        return [
            Section::make('Vaste openingstijden')
                ->description('Deze tijden staan op de website en bepalen ook wanneer gasten online kunnen reserveren.')
                ->icon(Heroicon::OutlinedClock)
                ->schema([
                    ...$rows,
                    TextInput::make('general.hours_note')->label('Opmerking onder de tijden')
                        ->maxLength(100)->placeholder('De keuken sluit om 21:00.'),
                ]),

            Section::make('Gesloten dagen & vakanties')
                ->description('Vakantie, besloten feest of feestdag? Voeg de periode toe: online reserveren is dan dicht en gasten zien jullie melding. Voorbije periodes worden automatisch opgeruimd.')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->schema([
                    Repeater::make('closed_dates')
                        ->hiddenLabel()
                        ->addActionLabel('+ Gesloten dag of periode toevoegen')
                        ->defaultItems(0)
                        ->table([
                            TableColumn::make('Van')->markAsRequired(),
                            TableColumn::make('Tot en met (leeg = 1 dag)'),
                            TableColumn::make('Melding voor gasten'),
                        ])
                        ->schema([
                            DatePicker::make('from')->required()->native(false)->displayFormat('D j M Y')->minDate(today()),
                            DatePicker::make('until')->native(false)->displayFormat('D j M Y')->afterOrEqual('from'),
                            TextInput::make('note')->maxLength(150)->placeholder('Wegens vakantie gesloten'),
                        ]),
                ]),
        ];
    }

    protected function normalize(array $data): array
    {
        $data = parent::normalize($data);
        $today = today()->toDateString();
        $data['closed_dates'] = collect($data['closed_dates'] ?? [])
            ->filter(fn ($r) => ($r['until'] ?: $r['from']) >= $today)
            ->sortBy('from')->values()->all();

        return $data;
    }
}
