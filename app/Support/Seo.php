<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\Location;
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
        $inZagreb = $titular->locations->contains(fn (Location $location): bool => Str::endsWith($location->address, 'Zagreb'));
        $name = $titular->name.($inZagreb && ! Str::contains($titular->name, 'Zagreb') ? ' Zagreb' : '');

        return $name.($coupon ? ' – '.self::offer($coupon) : ($coupons->isEmpty() ? ' – studentski popusti' : ' – ponuda za studente'));
    }

    /** The offers first, then where: that is what decides whether someone clicks. @param Collection<int, Coupon> $coupons */
    public static function partnerDescription(Titular $titular, Collection $coupons): string
    {
        $offers = $coupons->map(function (Coupon $coupon): string {
            $text = $coupon->description ?: $coupon->title;

            return Str::finish(
                $coupon->isRedeemable() && ! Str::contains($text, ltrim($coupon->discount, '- '))
                    ? Str::ucfirst(self::offer($coupon)).": {$text}"
                    : $text,
                Str::endsWith($text, ['!', '?']) ? '' : '.',
            );
        });
        $addresses = $titular->locations->pluck('address')->join(', ');

        // A long offer would push the address out, so it only goes in when it fits.
        $text = self::description(...($offers->isEmpty() ? ["{$titular->name} na Studentskoj zlatnoj karti."] : $offers));
        $full = trim("{$text} {$addresses}");

        return $addresses && mb_strlen($full) <= 155 ? $full : $text;
    }

    /** "studentski popust 20%", "studentska cijena 44 €", "studentske cijene". */
    private static function offer(Coupon $coupon): string
    {
        return match (true) {
            $coupon->isPrice() => "studentska cijena {$coupon->discount}",
            ! preg_match('/\d/', $coupon->discount) => Str::lcfirst($coupon->discount),
            default => 'studentski popust '.preg_replace('/^[\s\-–−]+/u', '', $coupon->discount),
        };
    }

    /**
     * Who runs the site, for the home page. Only what the O projektu page shows too.
     *
     * @param  array<string, ?string>  $settings
     * @return array<string, mixed>
     */
    public static function siteData(array $settings): array
    {
        $instagram = ltrim($settings['contact_instagram'] ?? '', '@');
        $home = self::url('home');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    'name' => 'Studentska zlatna karta',
                    'url' => $home,
                    'inLanguage' => 'hr',
                    'publisher' => ['@id' => "{$home}#organizacija"],
                ],
                array_filter([
                    '@type' => 'Organization',
                    '@id' => "{$home}#organizacija",
                    'name' => 'Studentska zlatna karta',
                    'url' => $home,
                    'logo' => rtrim(config('app.url'), '/').'/images/logo-dark-text.png',
                    'email' => $settings['contact_email'] ?? null,
                    'sameAs' => $instagram ? ["https://www.instagram.com/{$instagram}"] : null,
                ]),
            ],
        ];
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
            'location' => $titular->locations->map(fn (Location $location): array => array_filter([
                '@type' => 'Place',
                'name' => $titular->name,
                'address' => array_filter([
                    '@type' => 'PostalAddress',
                    'streetAddress' => Str::chopEnd($location->address, ', Zagreb'),
                    'addressLocality' => Str::endsWith($location->address, ', Zagreb') ? 'Zagreb' : null,
                    'addressCountry' => 'HR',
                ]),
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
