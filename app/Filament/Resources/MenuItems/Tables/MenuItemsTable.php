<?php

namespace App\Filament\Resources\MenuItems\Tables;

use App\Filament\Resources\MenuCategories\MenuCategoryResource;
use App\Filament\Support\Price;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MenuItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('category')
                ->join('menu_categories', 'menu_categories.id', '=', 'menu_items.menu_category_id')
                ->select('menu_items.*', 'menu_categories.sort as category_sort')
                ->orderBy('menu_items.sort'))
            // Groeperen per categorie, in dezelfde volgorde als op de menukaart
            ->defaultGroup(Group::make('menu_category_id')->label('Categorie')->collapsible()
                ->getTitleFromRecordUsing(fn (MenuItem $record) => $record->category->title)
                ->orderQueryUsing(fn (Builder $query, string $direction) => $query
                    ->orderBy('menu_categories.sort', $direction)->orderBy('menu_items.menu_category_id', $direction)))
            ->groupingSettingsHidden()
            ->paginated([50, 100, 'all'])
            ->defaultPaginationPageOption(100)
            ->columns([
                TextColumn::make('name')->label('Gerecht')->searchable()->weight('medium')
                    ->description(fn (MenuItem $i) => $i->price_label ? 'Toont: '.$i->price_label : null),
                TextInputColumn::make('price')->label('Prijs (€)')->width('140px')
                    ->getStateUsing(fn (MenuItem $i) => Price::format($i->price))
                    ->rules(['nullable', Price::RULE])
                    ->updateStateUsing(function ($state, MenuItem $record) {
                        $record->update(['price' => Price::parse($state)]);

                        return Price::format($record->price);
                    }),
                ToggleColumn::make('active')->label('Zichtbaar'),
                ToggleColumn::make('featured')->label('Op home')
                    ->tooltip('Als favoriet op de homepage (alleen met foto)'),
            ])
            ->filters([
                SelectFilter::make('section')->label('Onderdeel')->options(MenuCategory::SECTIONS)
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->where('menu_categories.section', $data['value']) : $query),
            ])
            ->recordActions([
                Action::make('edit')->label('Details')->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                    ->url(fn (MenuItem $i) => MenuCategoryResource::getUrl('edit', ['record' => $i->menu_category_id])),
            ])
            ->emptyStateHeading('Geen gerechten gevonden');
    }
}
