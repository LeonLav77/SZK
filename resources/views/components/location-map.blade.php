@props(['locations'])
@php
    $mapped = $locations->filter(fn ($l) => $l->lat && $l->lng)->map->only(['address', 'note', 'lat', 'lng'])->values();
@endphp
@if ($mapped->isNotEmpty())
    <div class="loc-map" id="loc-map" role="region" aria-label="Lokacije na karti" data-locations="{{ $mapped->toJson() }}"></div>
@endif
