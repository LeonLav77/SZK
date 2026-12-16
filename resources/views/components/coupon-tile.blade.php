@props(['coupon'])
@php
    $logo = $coupon->titular->logo_path;
@endphp
<a class="tile" href="{{ route('coupon', $coupon->id) }}">
    <div class="tile-top">
        @if ($logo)
            <span class="logo"><img src="{{ Storage::disk('public')->url($logo) }}" alt="" loading="lazy"></span>
        @else
            <span class="logo" aria-hidden="true">logo</span>
        @endif
        <span class="tile-name">{{ $coupon->titular->name }}</span>
    </div>
    <div class="tile-body">
        @if ($coupon->isRedeemable())
            @if ($coupon->isPrice()) <div class="tile-kicker">Studentska cijena</div> @endif
            <div @class(['tile-off', 'long' => mb_strlen($coupon->discount) > 6])>{{ $coupon->discount }}</div>
        @else
            {{-- No discount = partner ad, not a coupon: tag it and let the title carry the tile. --}}
            <span class="tile-tag">Oglas partnera</span>
        @endif
        <div @class(['tile-what', 'partner' => ! $coupon->isRedeemable()]) title="{{ $coupon->title }}">{{ $coupon->title }}</div>
    </div>
</a>
