@use('App\Support\Seo')
<x-site-layout section="about" title="Tiskana izdanja" :canonical="Seo::url('issues')"
    description="Sva tiskana izdanja Studentske zlatne karte u PDF-u.">
    <x-back-link :href="route('about')">O projektu</x-back-link>
    <h1 class="page-h">Tiskana izdanja</h1>
    <p class="lead">Odaberi izdanje i listaj ga u PDF-u.</p>
    @if ($issues->isNotEmpty())
        <div class="covers">
            @foreach ($issues as $issue)
                <a class="cover" href="{{ route('issue', $issue->id) }}">
                    @if ($issue->cover_path)
                        <div class="cover-art has-img"><img src="{{ Storage::disk('public')->url($issue->cover_path) }}" alt=""></div>
                    @else
                        <div class="cover-art">Naslovnica<br>{{ $issue->name }}</div>
                    @endif
                    <span class="cover-cap">{{ $issue->name }}</span>
                </a>
            @endforeach
        </div>
    @else
        <p class="empty">Još nema tiskanih izdanja.</p>
    @endif
</x-site-layout>
