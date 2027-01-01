<x-layouts.mobile :title="__('Link ungültig').' · '.config('app.name')">
    <h1 class="font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ __('Dieser Link gilt nicht mehr') }}</h1>
    <p class="mt-2 text-muted">{{ $confirmation
        ? __('Ein Bestätigungslink gilt :days Tage, und nur der neueste zählt. Ist schon über deine Anfrage entschieden, brauchst du ihn nicht mehr.', ['days' => \App\Services\Registration\InvitationService::validDays()])
        : __('Ein Einladungslink gilt :days Tage und nur einmal. Hast du dein Konto schon angelegt, melde dich einfach an.', ['days' => \App\Services\Registration\InvitationService::validDays()]) }}</p>
    <a href="{{ route('login') }}" class="btn-primary mt-6">{{ __('Anmelden') }}</a>
    @if ($canRequest)
        <a href="{{ route('invitation.create') }}" class="btn-outline mt-4">{{ $confirmation ? __('Neu anfragen') : __('Neuen Link anfragen') }}</a>
    @endif
</x-layouts.mobile>
