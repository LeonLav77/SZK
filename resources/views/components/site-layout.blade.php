@props([
    'title' => null,
    'description' => 'Popusti za studente u Zagrebu: hrana, sport, kultura i usluge na jednom mjestu. Odaberi kupon i pokaži ga na blagajni.',
    'canonical' => null,
    'image' => null,
    'section' => null,
    'yellow' => false,
    'data' => null,
])
@php
    // Search results cut titles at roughly 60 characters, so long ones go without the site name.
    $fullTitle = match (true) {
        ! $title => 'Studentska zlatna karta – popusti za studente u Zagrebu',
        mb_strlen($title) > 45 => $title,
        default => "{$title} | Studentska zlatna karta",
    };
    $image ??= rtrim(config('app.url'), '/').'/images/share.png';
    $tabs = [
        ['home', 'Početna', '<path d="M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1z"/>'],
        ['coupons', 'Kuponi', '<path d="M4 6h16a1 1 0 0 1 1 1v3a2 2 0 0 0 0 4v3a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-3a2 2 0 0 0 0-4V7a1 1 0 0 1 1-1z"/><path d="M15 6v2M15 11v2M15 16v2"/>'],
        ['map', 'Karta', '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/>'],
        ['about', 'O projektu', '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5h.01"/>'],
    ];
@endphp
<!DOCTYPE html>
<html lang="hr" @class(['yellow' => $yellow])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    {{-- No canonical = a page that shouldn't be in search results (redeem screen, 404). --}}
    @if ($canonical)
        <link rel="canonical" href="{{ $canonical }}">
        <meta property="og:url" content="{{ $canonical }}">
    @else
        <meta name="robots" content="noindex">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Studentska zlatna karta">
    <meta property="og:locale" content="hr_HR">
    <meta property="og:title" content="{{ $title ?? $fullTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ $image }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0F009C">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-dark-text.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('app.css') }}?v={{ filemtime(public_path('app.css')) }}">
    @if ($data)
        <script type="application/ld+json">{!! json_encode($data, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
    <script defer src="{{ asset('app.js') }}?v={{ filemtime(public_path('app.js')) }}"></script>
</head>
<body>
    <header class="bar">
        <div class="bar-in">
            <a class="brand" href="{{ route('home') }}" aria-label="Studentska zlatna karta, početna"><span class="brand-pre">Studentska </span><span>zlatna</span> <span>karta</span></a>
            <nav aria-label="Glavna navigacija">
                @foreach ($tabs as [$name, $label])
                    <a href="{{ route($name) }}" @if ($section === $name) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <img class="bar-logo" src="{{ asset('images/logo-dark-text.png') }}" alt="" width="224" height="225">
        </div>
    </header>
    <main id="app" class="page">
        {{ $slot }}
    </main>
    {{-- Phone menu: fixed bottom bar (the header nav takes over from 720px up). --}}
    <nav class="tabbar" aria-label="Glavna navigacija">
        @foreach ($tabs as [$name, $label, $icon])
            <a href="{{ route($name) }}" @if ($section === $name) aria-current="page" @endif><span class="tab-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg></span><span class="tab-l">{{ $label }}</span></a>
        @endforeach
    </nav>
</body>
</html>
