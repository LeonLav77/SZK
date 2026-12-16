@use('App\Support\Seo')
@php
    $pdf = Storage::disk('public')->url($issue->pdf_path);
@endphp
<x-site-layout section="about" :title="'Tiskano izdanje '.$issue->name" :canonical="Seo::url('issue', $issue->id)"
    :description="'Listaj tiskano izdanje Studentske zlatne karte „'.$issue->name.'” u PDF-u.'"
    :image="$issue->cover_path ? Storage::disk('public')->url($issue->cover_path) : null">
    <x-back-link :href="route('issues')">Sva izdanja</x-back-link>
    <h1 class="page-h">{{ $issue->name }}</h1>
    <div class="pdf"><iframe src="{{ $pdf }}" title="{{ $issue->name }} (PDF)"></iframe></div>
    <div class="pdf-actions"><a class="pill outline" href="{{ $pdf }}" target="_blank" rel="noopener">Otvori PDF</a></div>
</x-site-layout>
