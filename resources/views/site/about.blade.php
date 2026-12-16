@use('App\Support\Seo')
@php
    $instagram = ltrim($settings['contact_instagram'] ?? '', '@');
    $link = $settings['contact_link'];
    $description = Seo::description(html_entity_decode(strip_tags($html ?? 'O projektu Studentska zlatna karta.')));
@endphp
<x-site-layout section="about" title="O projektu" :canonical="Seo::url('about')" :$description>
    <div class="home">
        <section class="hero">
            <h1>{{ $settings['about_title'] ?: 'O projektu' }}</h1>
            @if ($html) <div class="hero-copy">{!! $html !!}</div> @endif
            <a class="pill outline about-issues" href="{{ route('issues') }}">Tiskana izdanja →</a>
        </section>
        <section class="contact" aria-labelledby="kontakt-h">
            <h2 id="kontakt-h">kontakt</h2>
            @if ($settings['contact_email']) <p>mail: <a href="mailto:{{ $settings['contact_email'] }}">{{ $settings['contact_email'] }}</a></p> @endif
            @if ($instagram) <p>instagram: <a href="https://instagram.com/{{ rawurlencode($instagram) }}" target="_blank" rel="noopener">{{ $instagram }}</a></p> @endif
            @if ($link) <p>web: <a href="{{ $link }}" target="_blank" rel="noopener">{{ preg_replace('/^www\./', '', parse_url($link, PHP_URL_HOST) ?: $link) }}</a></p> @endif
        </section>
    </div>
</x-site-layout>
