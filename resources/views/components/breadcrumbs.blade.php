@use('App\Support\Seo')
{{-- $trail: [label, route name, parameters] from the top down; $current is this page. --}}
@props(['trail', 'current'])
@php
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($trail)
            ->map(fn (array $step): array => ['name' => $step[0], 'item' => Seo::url($step[1], $step[2] ?? [])])
            ->push(['name' => $current])
            ->map(fn (array $step, int $i): array => ['@type' => 'ListItem', 'position' => $i + 1, ...$step])
            ->all(),
    ];
@endphp
<nav class="crumbs" aria-label="Putanja">
    @foreach ($trail as $step)
        <a href="{{ route($step[1], $step[2] ?? []) }}">{{ $step[0] }}</a> <span aria-hidden="true">/</span>
    @endforeach
    <span aria-current="page">{{ $current }}</span>
</nav>
<script type="application/ld+json">{!! json_encode($data, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
