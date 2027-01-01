{{--
    Question before something is lost. Belongs to a form with data-confirm="{id}" and the id
    "{id}-form"; the page loads resources/js/confirm.js. Title and button name the action.
--}}
@props(['id', 'title', 'confirm', 'sending' => __('Wird gelöscht ...')])
<dialog id="{{ $id }}" class="confirm-dialog" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-text">
    <div class="flex items-start justify-between gap-3">
        <h2 id="{{ $id }}-title" class="font-display text-[19px] font-bold leading-snug">{{ $title }}</h2>
        <button type="button" class="-mr-3 -mt-3 flex size-12 shrink-0 items-center justify-center text-[20px] text-muted" aria-label="{{ __('Schließen') }}" data-confirm-close><span aria-hidden="true">✕</span></button>
    </div>
    <p id="{{ $id }}-text" class="mt-2">{{ $slot }}</p>
    <div class="mt-5 flex flex-wrap justify-end gap-3">
        <button type="button" class="btn-dialog border-2 border-navy bg-surface text-navy" data-confirm-close autofocus>{{ __('Abbrechen') }}</button>
        <button type="submit" form="{{ $id }}-form" class="btn-dialog bg-danger text-white disabled:opacity-60" data-confirm-submit data-sending-text="{{ $sending }}">{{ $confirm }}</button>
    </div>
</dialog>
