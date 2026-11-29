<?php

namespace App\Filament\Resources\MenuCategories\Tables;

use App\Models\MenuCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class MenuCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->paginated(false)
            ->columns([
                TextColumn::make('title')->label('Categorie')->weight('bold')->searchable()
                    ->description(fn (MenuCategory $c) => $c->note),
                TextColumn::make('section')->label('Onderdeel')->badge()
                    ->formatStateUsing(fn (string $state) => MenuCategory::SECTIONS[$state] ?? $state),
                TextColumn::make('items_count')->label('Regels')->counts('items')->alignCenter(),
                ToggleColumn::make('active')->label('Zichtbaar'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Nog geen categorieën');
    }
}
