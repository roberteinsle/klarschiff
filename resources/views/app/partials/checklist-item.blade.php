@php
    $checked = $item->isChecked();
    $needsPhoto = $item->requires_photo && $item->photo_path === null;
    $reference = $item->templateItem?->reference_photo_path ? route('checklist-items.photo', $item->templateItem) : null;
    $photo = $item->photo_path ? route('app.checklist.photo', [$shift, $item]) : null;
    $minutes = \App\Support\Duration::format($item->target_minutes);
@endphp
<li id="punkt-{{ $item->id }}" class="checklist-row" data-checklist-item data-item="{{ $item->id }}">
    <div class="flex items-start gap-3 px-4 py-3">
        @if ($completed)
            <span class="check {{ $checked ? 'check-on' : '' }}" aria-hidden="true"></span>
            <span class="flex-1 {{ $checked ? 'text-muted line-through' : '' }}">{{ $item->title }}</span>
        @elseif ($needsPhoto)
            <form method="POST" action="{{ route('app.checklist.upload', [$shift, $item]) }}" enctype="multipart/form-data" class="flex flex-1 items-start gap-3" data-photo-form>
                @csrf
                <label class="flex flex-1 cursor-pointer items-start gap-3">
                    <span class="check" aria-hidden="true"></span>
                    <span class="flex-1">{{ $item->title }} <span class="text-[14px] text-muted">· {{ __('Foto nötig') }}</span></span>
                    <span class="shrink-0 text-muted" aria-hidden="true">📷</span>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment" class="sr-only" required data-photo-input>
                </label>
                <noscript><button type="submit" class="link">{{ __('Hochladen') }}</button></noscript>
            </form>
        @else
            <form method="POST" action="{{ route('app.checklist.check', [$shift, $item]) }}" class="flex-1" data-check-form>
                @csrf
                <input type="hidden" name="checked" value="{{ $checked ? 0 : 1 }}">
                <button type="submit" class="flex w-full items-start gap-3 text-left" aria-pressed="{{ $checked ? 'true' : 'false' }}">
                    <span class="check {{ $checked ? 'check-on' : '' }}" aria-hidden="true"></span>
                    <span class="flex-1 {{ $checked ? 'text-muted line-through' : '' }}" data-title>{{ $item->title }}</span>
                </button>
            </form>
        @endif
    </div>
    @if ($item->hint || $reference || $photo || $minutes || $item->repeat_every || $item->reminder_minutes)
        <div class="space-y-2 pb-3 pl-[56px] pr-4">
            @if ($minutes || $item->repeat_every || $item->reminder_minutes)
                <p class="text-[14px] tabular-nums text-muted">{{ collect([
                    $minutes ? __('ca. :time', ['time' => $minutes]) : null,
                    $item->repeat_every ? __('nur jede :n. Reinigung', ['n' => $item->repeat_every]) : null,
                    $item->reminder_minutes ? __('Erinnerung nach :time', ['time' => \App\Support\Duration::format($item->reminder_minutes)]) : null,
                ])->filter()->join(' · ') }}</p>
            @endif
            @if ($item->hint)
                <p class="whitespace-pre-line text-[14px] text-muted">{{ $item->hint }}</p>
            @endif
            @if ($reference || $photo)
            <div class="flex flex-wrap gap-2">
                @if ($reference)
                    <a href="{{ $reference }}" target="_blank" rel="noopener" class="block">
                        <img src="{{ $reference }}" alt="{{ __('So soll es aussehen') }}" class="h-16 w-16 rounded-[10px] border border-line object-cover" loading="lazy">
                        <span class="sr-only">{{ __('Referenzfoto öffnen') }}</span>
                    </a>
                @endif
                @if ($photo)
                    <a href="{{ $photo }}" target="_blank" rel="noopener" class="block">
                        <img src="{{ $photo }}" alt="{{ __('Dein Foto') }}" class="h-16 w-16 rounded-[10px] border-2 border-navy object-cover" loading="lazy" data-own-photo>
                    </a>
                @endif
            </div>
            @endif
        </div>
    @endif
</li>
