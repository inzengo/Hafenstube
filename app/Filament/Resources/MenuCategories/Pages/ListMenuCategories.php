<?php

namespace App\Filament\Resources\MenuCategories\Pages;

use App\Filament\Resources\MenuCategories\MenuCategoryResource;
use App\Models\MenuCategory;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListMenuCategories extends ListRecords
{
    protected static string $resource = MenuCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')->label('Bekijk op de site')->color('gray')->url('/#menu', shouldOpenInNewTab: true),
            CreateAction::make()->label('Categorie toevoegen'),
        ];
    }

    public function getTabs(): array
    {
        return collect(MenuCategory::SECTIONS)
            ->map(fn (string $label, string $section) => Tab::make($label)
                ->badge(MenuCategory::where('section', $section)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('section', $section)))
            ->all();
    }
}
