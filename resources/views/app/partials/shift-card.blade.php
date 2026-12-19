@php($cancelled = $shift->isCancelled())
<li class="card {{ $shift->isCompleted() ? 'card-done' : '' }}">
    <div class="flex items-start justify-between gap-3">
        <p class="font-display text-[19px] font-bold leading-tight tracking-[-0.01em] {{ $cancelled ? 'text-muted line-through' : '' }}">{{ $shift->property->name }}</p>
        @if ($claimable)
            <span class="badge badge-new shrink-0">{{ __('Neue Schicht') }}</span>
        @elseif ($cancelled)
            <span class="badge badge-cancelled shrink-0">{{ __('Abgesagt') }}</span>
        @elseif ($shift->isCompleted())
            <span class="badge badge-done shrink-0"><span aria-hidden="true">✓&nbsp;</span>{{ __('Bereit') }}</span>
        @else
            <span class="badge badge-assigned shrink-0">{{ __('Übernommen') }}</span>
        @endif
    </div>
    <p class="mt-1 text-[14px] tabular-nums text-muted">{{ $shift->dayLabel() }} · {{ $shift->timeLabel() }}</p>
    @if ($shift->property->street || $shift->property->city)
        <p class="text-[14px] text-muted">{{ collect([$shift->property->street, trim($shift->property->postal_code.' '.$shift->property->city)])->filter()->join(', ') }}</p>
    @endif
    @if ($shift->notes)
        <p class="mt-2 whitespace-pre-line">{{ $shift->notes }}</p>
    @endif
    @if ($cancelled && $shift->cancellation_reason)
        <p class="mt-2 text-[14px] text-danger">{{ __('Grund: :reason', ['reason' => $shift->cancellation_reason]) }}</p>
    @endif
    @if (! $claimable && ! $cancelled)
        <a href="{{ route('app.checklist.show', $shift) }}" class="{{ $shift->isCompleted() ? 'btn-outline' : 'btn-primary' }} mt-4">
            {{ $shift->isCompleted() ? __('Checkliste ansehen') : ($shift->checklist_started_at ? __('Checkliste weiter') : __('Checkliste öffnen')) }}
        </a>
    @endif
    @if ($claimable)
        <form method="POST" action="{{ route('app.shifts.claim', $shift) }}" class="mt-4">
            @csrf
            <button type="submit" class="btn-outline">{{ __('Schicht übernehmen') }}</button>
        </form>
    @endif
</li>
