@use('App\Support\Seo')
@php
    $titular = $coupon->titular;
    $visual = $coupon->visual_path ? Storage::disk('public')->url($coupon->visual_path) : null;
    $title = $titular->name.($coupon->isRedeemable() ? ": {$coupon->discount}" : '')." – {$coupon->title}";
    // Redeemable coupons reveal the code only on the "Iskoristi kupon" screen.
    $code = $coupon->code && $coupon->isRedeemable() ? 'Dobivaš ga kad klikneš Iskoristi kupon' : $coupon->code;
@endphp
{{-- Coupons change every edition, so search engines are pointed to the partner's permanent page. --}}
<x-site-layout section="coupons" :$title :image="$visual" :canonical="Seo::url('partner', $titular->slug)"
    :description="Seo::description($coupon->description ?: $coupon->title, $coupon->conditions)">
    <div class="detail">
        <x-back-link :href="route('coupons')">Svi kuponi</x-back-link>
        @if ($visual)
            <a class="visual has-img" href="{{ $visual }}" target="_blank" rel="noopener" title="Otvori vizual u punoj veličini"><img src="{{ $visual }}" alt="{{ $titular->name }}: {{ $coupon->title }}"></a>
        @else
            <div class="visual" aria-hidden="true">vizual</div>
        @endif
        <h1>{{ $titular->name }}</h1>
        @if ($coupon->isRedeemable()) <span class="detail-off">{{ $coupon->discount }}</span> @endif
        <dl class="facts">
            <div><dt>Opis</dt><dd>{{ $coupon->description ?: $coupon->title }}</dd></div>
            @if ($coupon->isRedeemable()) <div><dt>Koliko</dt><dd>{{ $coupon->discount }}</dd></div> @endif
            @if ($coupon->conditions) <div><dt>Uvjeti</dt><dd>{{ $coupon->conditions }}</dd></div> @endif
            @if ($code) <div><dt>Promo kod</dt><dd>{{ $code }}</dd></div> @endif
            @if ($titular->locations->isNotEmpty()) <div><dt>Gdje</dt><dd><x-addresses :locations="$titular->locations" /></dd></div> @endif
        </dl>
        <x-location-map :locations="$titular->locations" />
        <p class="partner-link"><a href="{{ route('partner', $titular->slug) }}">Sve od partnera {{ $titular->name }} →</a></p>
        @if ($coupon->isRedeemable())
            <div class="detail-cta" id="cta">
                <button type="button" class="pill" id="redeem" data-id="{{ $coupon->id }}" data-next="{{ route('redeem', $coupon->id) }}">Iskoristi kupon</button>
                <p class="redeem-error" id="redeem-error" role="alert" hidden>Kupon trenutno nije moguće aktivirati. Provjeri internet i pokušaj ponovno.</p>
            </div>
            <button type="button" class="scroll-hint" id="scroll-hint" hidden>
                Iskoristi kupon
                <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3 6l5 5 5-5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        @endif
    </div>
</x-site-layout>
