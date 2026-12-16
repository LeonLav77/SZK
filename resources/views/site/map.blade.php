@use('App\Support\Seo')
<x-site-layout section="map" title="Karta studentskih popusta u Zagrebu" :canonical="Seo::url('map')"
    description="Karta svih studentskih popusta u Zagrebu. Pronađi popuste na hranu, sport, kulturu i usluge u svojoj blizini.">
    <h1 class="page-h">Karta</h1>
    <p class="lead">Svi popusti oko tebe. Klikni oznaku za detalje.</p>
    @if ($categories->count() > 1)
        <div class="chips" role="group" aria-label="Kategorije">
            <button type="button" class="chip" data-cat="" aria-pressed="true">Sve</button>
            @foreach ($categories as $category)
                <button type="button" class="chip" data-cat="{{ $category->id }}" aria-pressed="false">{{ $category->name }}</button>
            @endforeach
        </div>
    @endif
    <div class="big-map-wrap">
        <div class="big-map" id="big-map" role="region" aria-label="Karta popusta"></div>
        <button type="button" class="locate" id="locate" aria-label="Prikaži moju lokaciju"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="7"/></svg></button>
    </div>
</x-site-layout>
