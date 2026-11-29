<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuCategory extends Model
{
    public const SECTIONS = [
        'eten' => 'Eten',
        'drinken' => 'Drinken',
        'wijn' => 'Wijn per fles',
    ];

    protected $fillable = ['section', 'title', 'note', 'featured', 'compact', 'image', 'active', 'sort'];

    protected $casts = [
        'featured' => 'boolean',
        'compact' => 'boolean',
        'active' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Nieuwe categorieën achteraan in de volgorde
        static::creating(function (self $category) {
            if (! $category->sort) {
                $category->sort = (int) static::max('sort') + 1;
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort');
    }
}
