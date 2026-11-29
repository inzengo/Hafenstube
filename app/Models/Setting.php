<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Eenvoudige key/value-opslag voor site-content die de beheerder aanpast.
 * Alle waarden worden in één keer gecachet.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];

    private const CACHE_KEY = 'site-settings';

    public static function allValues(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->get()
            ->mapWithKeys(fn (self $s) => [$s->key => $s->value])
            ->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return Arr::get(static::allValues(), $key, $default);
    }

    public static function putMany(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget(self::CACHE_KEY);
    }
}
