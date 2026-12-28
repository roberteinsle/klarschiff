{{-- Imprint, privacy policy or terms, rendered by App\Services\Legal\LegalPages from the operator details. --}}
<x-layouts.public :title="$title.' – '.config('app.name')" :description="$description" :indexable="! $draft">
    <article class="mx-auto max-w-3xl px-[18px] pt-6 pb-16 sm:px-8 sm:pt-10">
        <h1 class="font-display text-[32px] leading-tight font-bold tracking-[-0.02em] sm:text-5xl">{{ $title }}</h1>
        @if ($draft)
            <p class="card mt-6" role="status">{{ __('Entwurf: Diese Seite sehen nur Plattform-Admins. Veröffentlichen unter Admin → Rechtliches.') }}</p>
        @endif
        {{-- $html comes from Markdown with html_input => escape: operator input cannot inject HTML. --}}
        <div class="legal-prose mt-8">{!! $html !!}</div>
    </article>
</x-layouts.public>
