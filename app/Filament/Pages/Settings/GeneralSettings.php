<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Zaken die zelden veranderen: reserveerregels, contact, privacy, Google. */
class GeneralSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Instellingen';

    protected static ?string $navigationLabel = 'Instellingen';

    protected static ?string $title = 'Instellingen';

    protected static ?string $slug = 'instellingen';

    protected static ?int $navigationSort = 10;

    protected function fields(): array
    {
        return [
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('Reserveren')->icon(Heroicon::OutlinedCalendarDays)->schema([
                    Section::make('Hoe online reserveren werkt')->columns(3)->schema([
                        Toggle::make('reservations.enabled')->label('Online reserveren staat aan')->columnSpan(3)
                            ->helperText('Uit = het formulier verwijst naar de telefoon.'),
                        Toggle::make('reservations.auto_confirm')->label('Reserveringen automatisch bevestigen')->columnSpan(3)
                            ->helperText('Aan = de gast krijgt direct een bevestiging. Uit = jullie bevestigen elke aanvraag zelf onder Reserveringen.'),
                        Toggle::make('reservations.same_day_by_phone')->label('Voor vandaag alleen telefonisch')->columnSpan(3),
                        TextInput::make('reservations.max_party')->label('Max. personen online')->numeric()->minValue(1)->maxValue(30)->required()
                            ->helperText('Grotere groepen bellen.'),
                        TextInput::make('reservations.capacity_per_slot')->label('Max. gasten per tijdslot')->numeric()->minValue(0)->required()
                            ->helperText('0 = geen limiet. Volle tijden verdwijnen uit het formulier.'),
                        TextInput::make('reservations.max_days_ahead')->label('Hoeveel dagen vooruit')->numeric()->minValue(1)->maxValue(365)->required()->suffix('dagen'),
                        Select::make('reservations.slot_minutes')->label('Tijden om de')->options([15 => '15 minuten', 30 => '30 minuten', 60 => 'uur'])->required(),
                        TimePicker::make('reservations.kitchen_close')->label('Keuken sluit om')->native(false)->seconds(false)->format('H:i')->required(),
                        TextInput::make('reservations.last_seating_minutes')->label('Laatste reservering')->numeric()->minValue(0)->maxValue(180)->required()
                            ->suffix('min. voor de keuken sluit'),
                        TextInput::make('reservations.notify_email')->label('Meldingen van nieuwe reserveringen naar')->email()->columnSpan(3)
                            ->helperText('Leeg = het e-mailadres onder Contact.'),
                        Textarea::make('reservation_text.intro')->label('Tekst naast het reserveerformulier')->rows(2)->maxLength(300)->columnSpan(3),
                    ]),
                ]),
                Tab::make('Contact & socials')->icon(Heroicon::OutlinedMapPin)->schema([
                    Section::make()->columns(3)->schema([
                        TextInput::make('contact.street')->label('Straat + huisnummer')->required()->columnSpan(3),
                        TextInput::make('contact.postal')->label('Postcode')->required(),
                        TextInput::make('contact.city')->label('Plaats')->required()->columnSpan(2),
                        TextInput::make('contact.phone')->label('Telefoon')->tel()->required()
                            ->helperText('Ook gebruikt voor de WhatsApp-knop.'),
                        TextInput::make('contact.email')->label('E-mail')->email()->required()->columnSpan(2),
                    ]),
                    Section::make('Socials')->description('Ingevulde links verschijnen als icoon op de website.')->columns(2)->schema([
                        TextInput::make('contact.instagram')->label('Instagram')->url()->prefixIcon(Heroicon::OutlinedCamera),
                        TextInput::make('contact.facebook')->label('Facebook')->url()->prefixIcon(Heroicon::OutlinedHandThumbUp),
                        TextInput::make('contact.tripadvisor')->label('Tripadvisor')->url()->prefixIcon(Heroicon::OutlinedStar),
                        TextInput::make('contact.google_review')->label('Google "Schrijf een review"-link')->url()->prefixIcon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                            ->helperText('Google Bedrijfsprofiel → "Vraag om reviews" → link kopiëren.'),
                    ]),
                ]),
                Tab::make('Privacy')->icon(Heroicon::OutlinedShieldCheck)->schema([
                    RichEditor::make('privacy.body')->label('Privacyverklaring')
                        ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']]),
                ]),
                Tab::make('Google')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                    Section::make('Zoekresultaat van de homepage')->description('Zo verschijnt de homepage in Google.')->schema([
                        TextInput::make('seo.title')->label('Titel')->maxLength(70)->helperText('Max. ~60 tekens.'),
                        Textarea::make('seo.description')->label('Omschrijving')->rows(2)->maxLength(160)->helperText('Max. ~155 tekens.'),
                    ]),
                ]),
            ]),
        ];
    }
}
