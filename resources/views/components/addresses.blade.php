@props(['locations'])
{{-- Google Maps link: opens the maps app on phones. Pin if we have one, else search the address. --}}
@foreach ($locations as $location)
    <a class="addr" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($location->lat && $location->lng ? "{$location->lat},{$location->lng}" : $location->address) }}"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="12" cy="9.5" r="2.5" stroke="currentColor" stroke-width="2"/></svg><span>{{ $location->address }}</span></a>
    @if ($location->note) <span class="addr-note">{{ $location->note }}</span> @endif
@endforeach
