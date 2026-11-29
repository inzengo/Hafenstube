<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuItem extends Model
{
    protected $fillable = ['menu_category_id', 'name', 'description', 'price', 'price_label', 'suffix', 'tag', 'image', 'featured', 'active', 'sort'];

    protected $casts = [
        'price' => 'decimal:2',
        'active' => 'boolean',
        'featured' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    /** Prijs zoals op de kaart: "9,50", of het label (bv. "Dagprijs"). */
    public function displayPrice(): ?string
    {
        if ($this->price_label) {
            return $this->price_label;
        }

        return $this->price === null ? null : number_format((float) $this->price, 2, ',', '.');
    }
}
