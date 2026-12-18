<x-layouts.mobile :title="__('Fertig')">
    <div class="rounded-card border-2 border-navy bg-lime p-6 text-center text-on-lime">
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full border-2 border-navy bg-surface font-display text-[32px] font-bold" aria-hidden="true">✓</span>
        <h1 class="mt-4 font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ __(':property ist bereit für den nächsten Gast.', ['property' => $shift->property->name]) }}</h1>
    </div>
    <p class="mt-6"><a href="{{ route('app.home') }}" class="btn-outline">{{ __('Zurück zu den Schichten') }}</a></p>
</x-layouts.mobile>
