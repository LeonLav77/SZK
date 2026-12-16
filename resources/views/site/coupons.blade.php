@use('App\Support\Seo')
@php
    $canonical = $current ? Seo::url('category', $current->slug()) : Seo::url('coupons');
    $title = $current ? "{$current->name} – studentski popusti u Zagrebu" : 'Kuponi i studentski popusti u Zagrebu';
    $description = Seo::description(
        $current ? "{$current->name} uz studentski popust u Zagrebu:" : 'Svi aktualni popusti za studente u Zagrebu:',
        $coupons->map(fn ($coupon) => $coupon->titular->name)->unique()->take(8)->join(', '),
    );
@endphp
<x-site-layout section="coupons" :$title :$canonical :$description>
    <h1 class="page-h">{{ $current?->name ?? 'Kuponi' }}</h1>
    <p class="lead">Odaberi popust pa ga iskoristi na blagajni.</p>
    @if ($categories->count() > 1)
        <nav class="chips" aria-label="Kategorije">
            <a class="chip" href="{{ route('coupons') }}" @if (! $current) aria-current="page" @endif>Sve</a>
            @foreach ($categories as $category)
                <a class="chip" href="{{ route('category', $category->slug()) }}" @if ($category->is($current)) aria-current="page" @endif>{{ $category->name }}</a>
            @endforeach
        </nav>
    @endif
    @if ($coupons->isNotEmpty())
        <div class="coupons">
            @foreach ($coupons as $coupon) <x-coupon-tile :$coupon /> @endforeach
        </div>
    @else
        <p class="empty">Trenutno nema kupona.</p>
    @endif
</x-site-layout>
