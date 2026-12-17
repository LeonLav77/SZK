<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Fixed list, not editable in the admin. To change it, edit NAMES and run
 * `php artisan migrate` (the fixed-categories migration) or call Category::syncFixed().
 */
#[Fillable(['name', 'sort_order'])]
class Category extends Model
{
    use HasFactory;

    /** In display order. */
    public const NAMES = [
        'Hrana i piće',
        'Sport i rekreacija',
        'Kultura i zabava',
        'Usluge i kupovina',
        'Obrazovanje',
    ];

    /** The name inside a sentence: "popusti na ...". */
    private const PHRASES = [
        'Hrana i piće' => 'hranu i piće',
        'Sport i rekreacija' => 'sport i rekreaciju',
        'Kultura i zabava' => 'kulturu i zabavu',
        'Usluge i kupovina' => 'usluge i kupovinu',
        'Obrazovanje' => 'obrazovanje',
    ];

    /** Makes sure every fixed category exists, in the right order. Existing rows (and their coupons) are kept. */
    public static function syncFixed(): void
    {
        foreach (self::NAMES as $i => $name) {
            static::updateOrCreate(['name' => $name], ['sort_order' => $i * 10]);
        }
    }

    /** For /kuponi/{slug}. The names are fixed in code, so it doesn't need a column. */
    public function slug(): string
    {
        return Str::slug($this->name);
    }

    public function phrase(): string
    {
        return self::PHRASES[$this->name] ?? Str::lower($this->name);
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }
}
