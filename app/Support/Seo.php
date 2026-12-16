<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\Titular;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Titles, descriptions and structured data that search engines and link previews read. */
class Seo
{
    /** Absolute address on APP_URL, so canonical links stay right whichever host served the page. */
    public static function url(string $route, mixed $parameters = []): string
    {
        return rtrim(config('app.url'), '/').route($route, $parameters, absolute: false);
    }

    public static function description(?string ...$parts): string
    {
        return Str::limit(Str::squish(implode(' ', array_filter($parts))), 155);
    }

    /** @param Collection<int, Coupon> $coupons */
    public static function partnerTitle(Titular $titular, Collection $coupons): string
    {
        $coupon = $coupons->first(fn (Coupon $coupon): bool => $coupon->isRedeemable());

        return $titular->name.match (true) {
            $coupon === null => $coupons->isEmpty() ? ' – studentski popusti' : ' – ponuda za studente',
            $coupon->isPrice() => " – studentska cijena {$coupon->discount}",
            default => ' – studentski popust '.preg_replace('/^[\s\-–−]+/u', '', $coupon->discount),
        };
    }

    /**
     * @param  Collection<int, Coupon>  $coupons
     * @return array<string, mixed>
     */
    public static function partnerData(Titular $titular, Collection $coupons): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $titular->name,
            'url' => self::url('partner', $titular->slug),
            'logo' => $titular->logo_path ? Storage::disk('public')->url($titular->logo_path) : null,
            'location' => $titular->locations->map(fn ($location): array => array_filter([
                '@type' => 'Place',
                'name' => $titular->name,
                'address' => $location->address,
                'geo' => $location->lat && $location->lng
                    ? ['@type' => 'GeoCoordinates', 'latitude' => $location->lat, 'longitude' => $location->lng]
                    : null,
            ]))->all(),
            'makesOffer' => $coupons->filter(fn (Coupon $coupon): bool => $coupon->isRedeemable())
                ->map(fn (Coupon $coupon): array => array_filter([
                    '@type' => 'Offer',
                    'name' => "{$coupon->title} ({$coupon->discount})",
                    'description' => $coupon->description,
                    'url' => self::url('coupon', $coupon->id),
                ]))->values()->all(),
        ]);
    }
}
