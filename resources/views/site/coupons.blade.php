@use('App\Support\Seo')
@php
    $canonical = $current ? Seo::url('category', $current->slug()) : Seo::url('coupons');
    $about = $current ? $current->phrase() : 'hranu, sport, kulturu i usluge';
    $title = $current ? "Studentski popusti na {$about} u Zagrebu" : 'Kuponi i studentski popusti u Zagrebu';
    $names = $coupons->map(fn ($coupon) => $coupon->titular->name)->unique()->take(8)->join(', ', ' i ');
    $intro = "Popusti na {$about} za studente u Zagrebu.";
    $description = Seo::description($intro, $names ? "Među ostalima: {$names}." : null);
@endphp
<x-site-layout section="coupons" :$title :$canonical :$description>
    <h1 class="page-h">{{ $current?->name ?? 'Kuponi' }}</h1>
    <p class="lead">{{ $intro }} Odaberi kupon i iskoristi ga na blagajni.</p>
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
    <p class="partner-link"><a href="{{ route('partners') }}">Svi partneri od A do Ž →</a></p>
</x-site-layout>
