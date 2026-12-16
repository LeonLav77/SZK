<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'logo_path', 'website', 'instagram', 'notes'])]
class Titular extends Model
{
    use HasFactory;

    /**
     * The first name also sets the slug. Renaming keeps it, so the public page never changes address.
     * A mutator rather than a model event, because the seeders run without events.
     */
    protected function name(): Attribute
    {
        return Attribute::set(fn (string $value, array $attributes): array => [
            'name' => $value,
            'slug' => $attributes['slug'] ?? self::uniqueSlug($value),
        ]);
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug(str_replace(['&', '.'], ' ', $name)) ?: 'partner';
        $slug = $base;

        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /** Has (or had) a public coupon: partners of a draft edition stay secret until it is activated. */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->whereHas('coupons', fn (Builder $q) => $q
            ->where('is_published', true)
            ->where('requires_login', false)
            ->whereHas('edition', fn (Builder $q) => $q->whereIn('status', ['active', 'archived'])));
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }
}
