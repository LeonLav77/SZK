@use('App\Support\Seo')
<x-site-layout section="home" :canonical="Seo::url('home')" :data="[
    '@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'Studentska zlatna karta', 'url' => Seo::url('home'),
]">
    <section class="landing-hero">
        <div class="landing-title">
            <img class="landing-logo" src="{{ asset('images/logo-light-text.png') }}" alt="" width="224" height="225">
            <h1><span class="eyebrow">Studentska</span> Zlatna<br>karta</h1>
            <p class="pitch">Popusti za studente u Zagrebu. Hrana, sport, kultura i usluge na jednom mjestu.</p>
        </div>
        <a class="pill" href="{{ route('coupons') }}">Pogledaj kupone</a>
    </section>

    <section class="block" aria-labelledby="kako-h">
        <h2 id="kako-h">Kako radi?</h2>
        <ol class="steps">
            <li><b>Odaberi kupon</b><span>Prolistaj popuste ili filtriraj po kategoriji.</span></li>
            <li><b>Klikni „Iskoristi”</b><span>Pokaži ekran na blagajni{{ $minutes ? ", kupon traje {$minutes} min" : '' }}.</span></li>
            <li><b>Ponesi x-icu</b><span>Ili indeks. Vrijedi za sve studente, bez obzira na mjesto stanovanja.</span></li>
        </ol>
    </section>

    @if ($count)
        <section class="block featured" aria-labelledby="izdv-h">
            <div class="featured-in">
                <div class="block-head"><h2 id="izdv-h">Izdvojeno</h2><a href="{{ route('coupons') }}">Svi kuponi →</a></div>
                <div class="rail">
                    @foreach ($featured as $coupon) <x-coupon-tile :$coupon /> @endforeach
                    @if ($count > $featured->count())
                        <a class="tile rail-more" href="{{ route('coupons') }}"><b>+{{ $count - $featured->count() }}</b><span>Svi kuponi →</span></a>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($issue)
        <section class="block issue" aria-labelledby="izd-h">
            <a class="issue-cover" href="{{ route('issue', $issue->id) }}" tabindex="-1" aria-hidden="true">
                @if ($issue->cover_path)
                    <img src="{{ Storage::disk('public')->url($issue->cover_path) }}" alt="" loading="lazy">
                @else
                    <span>{{ $issue->name }}</span>
                @endif
            </a>
            <div>
                <h2 id="izd-h">Tiskano izdanje</h2>
                <p>Sve kupone imaš i na papiru. Najnovije izdanje: <b>{{ rtrim($issue->name, '.') }}</b>.</p>
                <a class="pill outline" href="{{ route('issue', $issue->id) }}">Listaj izdanje</a>
            </div>
        </section>
    @endif

    <a class="more" href="{{ route('about') }}"><span>Tko stoji iza ovoga?</span><b>O projektu →</b></a>
</x-site-layout>
