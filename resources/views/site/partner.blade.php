@use('App\Support\Seo')
@php
    $logo = $titular->logo_path ? Storage::disk('public')->url($titular->logo_path) : null;
    $visual = $coupons->first(fn ($coupon) => $coupon->visual_path)?->visual_path;
    $image = $visual ? Storage::disk('public')->url($visual) : $logo;
    $description = $coupons->isNotEmpty()
        ? Seo::description(...$coupons->map(fn ($coupon) => $coupon->description ?: $coupon->title))
        : Seo::description("{$titular->name} na Studentskoj zlatnoj karti.", $titular->locations->pluck('address')->join(', '));
@endphp
<x-site-layout section="coupons" :$image :$description :canonical="Seo::url('partner', $titular->slug)"
    :title="Seo::partnerTitle($titular, $coupons)" :data="Seo::partnerData($titular, $coupons)">
    <x-back-link :href="route('coupons')">Svi kuponi</x-back-link>
    <div class="partner-head">
        @if ($logo) <img src="{{ $logo }}" alt="Logotip {{ $titular->name }}" width="88" height="88"> @endif
        <h1 class="page-h">{{ $titular->name }}</h1>
    </div>

    @forelse ($coupons as $coupon)
        <article class="offer">
            @if ($coupon->visual_path)
                <a class="offer-img" href="{{ route('coupon', $coupon->id) }}" tabindex="-1" aria-hidden="true"><img src="{{ Storage::disk('public')->url($coupon->visual_path) }}" alt=""></a>
            @endif
            <div>
                @if ($coupon->isRedeemable()) <span class="detail-off">{{ $coupon->discount }}</span> @endif
                <h2>{{ $coupon->title }}</h2>
                @if ($coupon->description) <p>{{ $coupon->description }}</p> @endif
                @if ($coupon->conditions) <p class="offer-terms">{{ $coupon->conditions }}</p> @endif
                <a class="pill outline" href="{{ route('coupon', $coupon->id) }}">{{ $coupon->isRedeemable() ? 'Otvori kupon' : 'Saznaj više' }}</a>
            </div>
        </article>
    @empty
        <p class="empty">Ovaj partner trenutno nema aktivnih kupona. <a href="{{ route('coupons') }}">Pogledaj sve kupone →</a></p>
    @endforelse

    @if ($titular->locations->isNotEmpty())
        <section class="partner-where" aria-labelledby="gdje-h">
            <h2 id="gdje-h">Gdje</h2>
            <x-addresses :locations="$titular->locations" />
            <x-location-map :locations="$titular->locations" />
        </section>
    @endif

    @if ($coupons->isNotEmpty())
        <p class="partner-link">
            @foreach ($coupons->flatMap->categories->unique('id') as $category)
                <a href="{{ route('category', $category->slug()) }}">Još popusta: {{ $category->name }} →</a>
            @endforeach
        </p>
    @endif
</x-site-layout>
