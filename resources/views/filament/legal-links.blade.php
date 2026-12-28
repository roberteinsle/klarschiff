{{-- Imprint, privacy policy and terms at the end of every admin page; empty until they exist. --}}
@php($links = app(\App\Services\Legal\LegalPages::class)->links())
@if ($links !== [])
    <footer class="ks-legal-links">
        <nav aria-label="{{ __('Impressum und Datenschutz') }}">
            @foreach ($links as $link)
                <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
            @endforeach
        </nav>
    </footer>
@endif
