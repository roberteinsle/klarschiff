@php
    $checked = $item->isChecked();
    $defect = $item->hasDefect();
    $gate = $locked[$item->id] ?? null;
    $needsPhoto = $item->requires_photo && $item->photo_path === null && ! $defect;
    $reference = $item->templateItem?->reference_photo_path ? route('checklist-items.photo', $item->templateItem) : null;
    $photo = $item->photo_path ? route('app.checklist.photo', [$shift, $item]) : null;
    $defectPhoto = $item->defect_photo_path ? route('app.checklist.defect.photo', [$shift, $item]) : null;
    $minutes = \App\Support\Duration::format($item->target_minutes);
    $canReport = $item->allows_defect && ! $completed && $gate === null;
@endphp
<li id="punkt-{{ $item->id }}" class="checklist-row {{ $gate ? 'checklist-locked' : '' }}" data-checklist-item data-item="{{ $item->id }}" data-open="{{ $item->isDone() ? '0' : '1' }}">
    {{-- Tappable rows carry the padding themselves, so the whole row reacts. --}}
    <div class="flex items-start gap-3 {{ $completed || $gate || $defect ? 'px-4 py-3' : '' }}">
        @if ($completed || $gate)
            <span class="check {{ $checked ? 'check-on' : '' }}" aria-hidden="true">@if ($gate && ! $checked)<span class="text-[13px]">🔒</span>@endif</span>
            <span class="flex-1 {{ $checked ? 'text-muted line-through' : '' }}">{{ $item->title }}</span>
        @elseif ($needsPhoto)
            <form method="POST" action="{{ route('app.checklist.upload', [$shift, $item]) }}" enctype="multipart/form-data" class="flex flex-1 items-start gap-3" data-photo-form>
                @csrf
                <label class="flex min-h-13 flex-1 cursor-pointer items-start gap-3 px-4 py-3">
                    <span class="check" aria-hidden="true"></span>
                    <span class="flex-1">{{ $item->title }} <span class="text-[14px] text-muted" data-photo-hint>· {{ __('Foto nötig') }}</span>
                        <span class="block text-[14px] font-semibold" role="status" data-photo-status data-text="{{ __('Foto wird gesendet ...') }}"></span>
                        <span class="block text-[14px] tabular-nums text-muted" aria-hidden="true" data-photo-percent hidden></span>
                        <span class="block text-[14px] font-semibold text-danger" role="alert" data-photo-error data-text="{{ __('Das Foto ist nicht angekommen. Versuch es bitte noch einmal.') }}"></span>
                    </span>
                    <span class="shrink-0 text-muted" aria-hidden="true">📷</span>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment" class="sr-only" required data-photo-input>
                </label>
                <noscript><button type="submit" class="link">{{ __('Hochladen') }}</button></noscript>
            </form>
        @elseif ($defect)
            <span class="check check-defect" aria-hidden="true">!</span>
            <span class="flex-1">{{ $item->title }}</span>
        @else
            <form method="POST" action="{{ route('app.checklist.check', [$shift, $item]) }}" class="flex-1" data-check-form>
                @csrf
                <input type="hidden" name="checked" value="{{ $checked ? 0 : 1 }}">
                <button type="submit" class="flex min-h-13 w-full items-start gap-3 px-4 py-3 text-left" aria-pressed="{{ $checked ? 'true' : 'false' }}">
                    <span class="check {{ $checked ? 'check-on' : '' }}" aria-hidden="true"></span>
                    <span class="flex-1 {{ $checked ? 'text-muted line-through' : '' }}" data-title>{{ $item->title }}</span>
                </button>
                <p class="pb-3 pl-[56px] pr-4 text-[14px] font-semibold text-danger" role="alert" data-check-error data-text="{{ __('Nicht gespeichert. Prüf deine Verbindung und tippe noch einmal.') }}" hidden></p>
            </form>
        @endif
    </div>
    @if ($item->hint || $reference || $photo || $minutes || $item->repeat_every || $item->reminder_minutes || $item->blocks_following || $gate || $defect || $canReport)
        <div class="space-y-2 pb-3 pl-[56px] pr-4">
            @if ($gate)
                <p class="text-[14px] font-semibold text-navy">{{ __('Gesperrt: erst „:gate“ erledigen.', ['gate' => $gate->title]) }}</p>
            @elseif ($item->blocks_following && ! $item->isDone() && ! $completed)
                <p class="badge badge-gate">{{ __('Zuerst erledigen, dann geht es weiter') }}</p>
            @endif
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
                        <img src="{{ $reference }}" alt="{{ __('So soll es aussehen') }}" class="h-16 w-16 rounded-[10px] border border-line bg-progress-track object-cover" loading="lazy">
                        <span class="sr-only">{{ __('Referenzfoto öffnen') }}</span>
                    </a>
                @endif
                @if ($photo)
                    <a href="{{ $photo }}" target="_blank" rel="noopener" class="block">
                        <img src="{{ $photo }}" alt="{{ __('Dein Foto') }}" class="h-16 w-16 rounded-[10px] border-2 border-navy bg-progress-track object-cover" loading="lazy" data-own-photo>
                    </a>
                @endif
            </div>
            @endif
            @if ($defect)
                <div class="notice-defect">
                    <p class="text-[14px] font-semibold">{{ __('Mangel gemeldet') }}</p>
                    <p class="whitespace-pre-line text-[14px]">{{ $item->defect_note }}</p>
                    @if ($defectPhoto)
                        <a href="{{ $defectPhoto }}" target="_blank" rel="noopener" class="mt-2 block w-16">
                            <img src="{{ $defectPhoto }}" alt="{{ __('Foto vom Mangel') }}" class="h-16 w-16 rounded-[10px] border-2 border-danger bg-progress-track object-cover" loading="lazy">
                        </a>
                    @endif
                </div>
            @endif
            @if ($canReport)
                <details class="defect-form" @if ($errors->has('note') && old('defect_item') == $item->id) open @endif>
                    <summary class="link cursor-pointer text-[14px]">{{ $defect ? __('Mangel ändern') : __('Mangel melden') }}</summary>
                    <form method="POST" action="{{ route('app.checklist.defect', [$shift, $item]) }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                        @csrf
                        <input type="hidden" name="defect_item" value="{{ $item->id }}">
                        <label for="mangel-{{ $item->id }}" class="block text-[14px] font-semibold">{{ __('Was ist kaputt oder fehlt?') }}</label>
                        <textarea id="mangel-{{ $item->id }}" name="note" rows="2" maxlength="2000" required class="field py-3" placeholder="{{ __('z. B. Kabel gebrochen, fehlt ganz') }}">{{ old('defect_item') == $item->id ? old('note') : $item->defect_note }}</textarea>
                        <label class="block text-[14px]">
                            <span class="font-semibold">{{ __('Foto (optional)') }}</span>
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment" class="mt-1 block w-full text-[14px]">
                        </label>
                        <button type="submit" class="btn-outline" data-sending-text="{{ __('Wird gesendet ...') }}">{{ __('Mangel speichern') }}</button>
                    </form>
                    @if ($defect)
                        <form method="POST" action="{{ route('app.checklist.defect.clear', [$shift, $item]) }}" class="mt-2" id="mangel-weg-{{ $item->id }}-form" data-confirm="mangel-weg-{{ $item->id }}">
                            @csrf
                            <button type="submit" class="link min-h-12 text-[14px]">{{ __('Mangel zurücknehmen') }}</button>
                        </form>
                        <x-confirm-dialog :id="'mangel-weg-'.$item->id" :title="__('Mangel zurücknehmen?')" :confirm="__('Mangel zurücknehmen')">
                            {{ $defectPhoto
                                ? __('Dein Text und das Foto dazu werden gelöscht. Der Punkt „:title“ ist danach wieder offen.', ['title' => $item->title])
                                : __('Dein Text dazu wird gelöscht. Der Punkt „:title“ ist danach wieder offen.', ['title' => $item->title]) }}
                        </x-confirm-dialog>
                    @endif
                </details>
            @endif
        </div>
    @endif
</li>
