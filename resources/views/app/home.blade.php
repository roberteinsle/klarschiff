@php
    $todayCount = $myShifts->filter(fn ($shift) => ! $shift->isCancelled() && $shift->localStart()->isSameDay(now(\App\Models\Shift::TIMEZONE)))->count();
    $greeting = __('Moin, :name.', ['name' => $user->name]);
    if ($todayCount === 1) {
        $greeting .= ' '.__('Heute eine Schicht.');
    } elseif ($todayCount > 1) {
        $greeting .= ' '.__('Heute :count Schichten.', ['count' => $todayCount]);
    }
@endphp
<x-layouts.mobile :title="config('app.name')" :greeting="$greeting">
    @if (session('status'))
        <p class="notice notice-success mb-6" role="status">{{ session('status') }}</p>
    @endif
    @if (session('notice'))
        <p class="notice mb-6 text-danger" role="alert">{{ session('notice') }}</p>
    @endif

    <h1 class="font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ __('Deine Schichten') }}</h1>

    @if ($myShifts->isEmpty())
        <p class="mt-2 text-muted">{{ __('Gerade steht nichts in deinem Plan. Gut so.') }}</p>
    @else
        <ul class="mt-4 space-y-4">
            @foreach ($myShifts as $shift)
                @include('app.partials.shift-card', ['shift' => $shift, 'claimable' => false])
            @endforeach
        </ul>
    @endif

    <h2 class="mt-8 font-display text-[17px] font-bold leading-snug">{{ __('Offene Schichten') }}</h2>

    @if ($openShifts->isEmpty())
        <p class="mt-2 text-muted">{{ __('Keine offenen Schichten. Sobald eine dazukommt, steht sie hier.') }}</p>
    @else
        <ul class="mt-4 space-y-4">
            @foreach ($openShifts as $shift)
                @include('app.partials.shift-card', ['shift' => $shift, 'claimable' => true])
            @endforeach
        </ul>
    @endif

    <p class="mt-8 text-center">
        <a href="{{ route('passkeys.index') }}" class="link">{{ __('Passkeys verwalten') }}</a>
    </p>
    <p class="mt-4 text-center">
        <a href="{{ route('account.deletion') }}" class="link">{{ __('Konto löschen') }}</a>
    </p>
</x-layouts.mobile>
