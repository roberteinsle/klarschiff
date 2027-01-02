@php
    $completed = $shift->isCompleted();
    $percent = $total > 0 ? (int) round($done / $total * 100) : 100;
    $guide = \App\Support\Duration::format((int) $shift->checklistItems->sum('target_minutes'));
@endphp
<x-layouts.mobile :title="__('Checkliste').' · '.$shift->property->name" :scripts="['resources/js/checklist.js', 'resources/js/confirm.js']">
    <p><a href="{{ route('app.home') }}" class="link">{{ __('Zurück zu den Schichten') }}</a></p>

    @if (session('status'))
        <p class="notice notice-success mt-4" role="status">{{ session('status') }}</p>
    @endif
    @if (session('incomplete') && $missing->isNotEmpty())
        <div class="notice-alert mt-4" role="alert" id="noch-offen">
            <p class="font-display text-[18px] font-bold leading-snug">{{ __('Noch nicht fertig') }}</p>
            <p class="mt-1">{{ trans_choice('Es ist noch :count Punkt offen. Erst wenn alles erledigt ist, kannst du die Wohnung als bereit melden.|Es sind noch :count Punkte offen. Erst wenn alles erledigt ist, kannst du die Wohnung als bereit melden.', $missing->count(), ['count' => $missing->count()]) }}</p>
            <ul class="mt-3 space-y-1">
                @foreach ($missing->take(5) as $open)
                    <li><a href="#punkt-{{ $open->id }}" class="link">{{ $open->title }}</a></li>
                @endforeach
            </ul>
            @if ($missing->count() > 5)
                <p class="mt-1 text-[14px]">{{ __('und :count weitere', ['count' => $missing->count() - 5]) }}</p>
            @endif
        </div>
    @elseif (session('notice'))
        <p class="notice-alert mt-4" role="alert">{{ session('notice') }}</p>
    @endif

    <h1 class="mt-4 font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ $shift->property->name }}</h1>
    <p class="text-[14px] tabular-nums text-muted">{{ $shift->dayLabel() }} · {{ $shift->timeLabel() }}@if ($guide) · {{ __('Richtwert :time', ['time' => $guide]) }}@endif</p>

    @if ($total > 0)
        <div class="mt-4" data-checklist-progress>
            <div class="h-2 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $done }}" aria-label="{{ __('Fortschritt') }}">
                <div class="h-full bg-lime" style="width: {{ $percent }}%" data-progress-bar></div>
            </div>
            <p class="mt-1 text-[14px] text-muted" data-progress-text data-total="{{ $total }}">{{ __(':done von :total erledigt', ['done' => $done, 'total' => $total]) }}</p>
        </div>
    @endif

    @php
        $reminders = $completed ? collect() : $shift->checklistItems->filter(fn ($item) => $item->reminder_minutes !== null);
    @endphp
    @if ($reminders->isNotEmpty())
        <div class="mt-4 space-y-2" aria-live="polite">
            @foreach ($reminders as $item)
                @php($due = $item->reminderDueAt())
                <p class="notice flex items-start gap-2 {{ $due && $due->isPast() ? 'text-danger' : '' }}" data-reminder data-item="{{ $item->id }}" data-minutes="{{ $item->reminder_minutes }}" data-due="{{ $due?->toIso8601String() }}" @if (! $due) hidden @endif>
                    <span aria-hidden="true">⏰</span>
                    <span class="flex-1"><span class="font-semibold">{{ $item->reminderLabel() }}</span> · <span data-reminder-time>{{ $due ? ($due->isPast() ? __('jetzt fällig') : __('um :time Uhr', ['time' => $due->timezone(\App\Models\Shift::TIMEZONE)->format('H:i')])) : '' }}</span></span>
                </p>
            @endforeach
        </div>
    @endif

    @if ($completed)
        <p class="notice mt-4 bg-lime-soft">{{ __('Erledigt am :date. Die Wohnung ist bereit für den nächsten Gast.', ['date' => $shift->completed_at->timezone(\App\Models\Shift::TIMEZONE)->format('d.m.Y, H:i')]) }}</p>
    @endif

    @if ($total === 0)
        <p class="mt-4 text-muted">{{ __('Für diese Wohnung gibt es noch keine Checkliste. Reinige wie gewohnt und melde dich am Ende fertig.') }}</p>
    @endif

    @foreach ($sections as $section => $items)
        @if ($section !== '')
            <h2 class="mt-8 font-display text-[17px] font-bold leading-snug">{{ $section }}</h2>
        @endif
        <ul class="card mt-3 divide-y divide-line p-0">
            @foreach ($items as $item)
                @include('app.partials.checklist-item', ['item' => $item, 'shift' => $shift, 'completed' => $completed, 'locked' => $locked])
            @endforeach
        </ul>
    @endforeach

    <h2 class="mt-8 font-display text-[17px] font-bold leading-snug">{{ __('Mängel und Hinweise') }}</h2>
    @if ($completed)
        <p class="mt-2 whitespace-pre-line {{ $shift->cleaner_report ? '' : 'text-muted' }}">{{ $shift->cleaner_report ?: __('Keine.') }}</p>
    @else
        {{-- Belongs to the completion form below, so "Wohnung ist bereit" saves the text as well. --}}
        <div class="mt-3 space-y-3">
            <label for="report" class="sr-only">{{ __('Mängel und Hinweise') }}</label>
            <textarea id="report" name="report" form="complete-form" rows="3" maxlength="5000" class="field py-3" placeholder="{{ __('z. B. Toaster defekt, nur 4 Gabeln da') }}">{{ old('report', $shift->cleaner_report) }}</textarea>
            <button type="submit" form="complete-form" formaction="{{ route('app.checklist.report', $shift) }}" class="btn-outline" data-save-report data-sending-text="{{ __('Wird gespeichert ...') }}">{{ __('Speichern') }}</button>
        </div>
    @endif

    @unless ($completed)
        <form id="complete-form" method="POST" action="{{ route('app.checklist.complete', $shift) }}" class="sticky bottom-0 -mx-[18px] mt-8 border-t border-line bg-canvas px-[18px] pt-3" style="padding-bottom: calc(12px + env(safe-area-inset-bottom))" data-complete-form>
            @csrf
            <p class="mb-2 flex items-start gap-2 text-[14px] font-semibold text-danger" data-missing @if ($missing->isEmpty()) hidden @endif>
                <span aria-hidden="true">⚠</span>
                <span data-missing-text>{{ trans_choice('Noch :count Punkt offen. Abschließen geht erst, wenn alles erledigt ist.|Noch :count Punkte offen. Abschließen geht erst, wenn alles erledigt ist.', $missing->count(), ['count' => $missing->count()]) }}</span>
            </p>
            <button type="submit" class="btn-primary" data-sending-text="{{ __('Wird gemeldet ...') }}" data-open-count="{{ $missing->count() }}">{{ __('Wohnung ist bereit') }}</button>
            @if ($missing->isNotEmpty())
                <a href="#punkt-{{ $missing->first()->id }}" class="mt-2 block text-center text-[14px] link" data-next-open>{{ __('Zum nächsten offenen Punkt') }}</a>
            @endif
        </form>
    @endunless
</x-layouts.mobile>
