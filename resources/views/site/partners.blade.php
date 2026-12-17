@use('App\Support\Seo')
<x-site-layout section="coupons" title="Partneri sa studentskim popustom u Zagrebu" :canonical="Seo::url('partners')"
    :description="Seo::description('Svi partneri Studentske zlatne karte od A do Ž:', $current->pluck('name')->join(', '))">
    <x-breadcrumbs :trail="[['Kuponi', 'coupons']]" current="Partneri" />
    <h1 class="page-h">Partneri</h1>
    <p class="lead">Svi koji studentima trenutno daju popust ili posebnu ponudu.</p>
    <ul class="partner-list">
        @foreach ($current as $titular)
            @php($discounts = $offers[$titular->id]->pluck('discount')->filter()->unique()->join(', '))
            <li><a href="{{ route('partner', $titular->slug) }}">{{ $titular->name }}</a> @if ($discounts)<b>{{ $discounts }}</b>@endif</li>
        @endforeach
    </ul>
    @if ($past->isNotEmpty())
        <section class="partner-where" aria-labelledby="raniji-h">
            <h2 id="raniji-h">Iz ranijih izdanja</h2>
            <ul class="partner-list">
                @foreach ($past as $titular)
                    <li><a href="{{ route('partner', $titular->slug) }}">{{ $titular->name }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif
</x-site-layout>
