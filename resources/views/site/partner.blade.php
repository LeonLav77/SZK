@use('App\Support\Seo')
@php
    $logo = $titular->logo_path ? Storage::disk('public')->url($titular->logo_path) : null;
    $visual = $coupons->first(fn ($coupon) => $coupon->visual_path)?->visual_path;
    $image = $visual ? Storage::disk('public')->url($visual) : $logo;
    $trail = [['Kuponi', 'coupons'], $category ? [$category->name, 'category', $category->slug()] : ['Partneri', 'partners']];
@endphp
<x-site-layout section="coupons" :$image :description="Seo::partnerDescription($titular, $coupons)" :canonical="Seo::url('partner', $titular->slug)"
    :title="Seo::partnerTitle($titular, $coupons)" :data="Seo::partnerData($titular, $coupons)">
    <x-breadcrumbs :$trail :current="$titular->name" />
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

    @if ($similar->isNotEmpty())
        <section class="partner-where" aria-labelledby="slicno-h">
            <h2 id="slicno-h">Još popusta na {{ $category->phrase() }}</h2>
            <ul class="partner-list">
                @foreach ($similar as $other)
                    <li><a href="{{ route('partner', $other->slug) }}">{{ $other->name }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif
    <p class="partner-link">
        @foreach ($coupons->flatMap->categories->unique('id') as $used)
            <a href="{{ route('category', $used->slug()) }}">{{ $used->name }} →</a>
        @endforeach
        <a href="{{ route('partners') }}">Svi partneri →</a>
    </p>
</x-site-layout>
