{{--
    Ask for a landlord account (/einladung). Depending on the registration mode the request goes
    to the platform admin or the link is sent straight away. The answer is always the same.
--}}
@php
    $app = config('app.name', 'Klarschiff');
    $title = $open ? __('Konto anlegen') : __('Einladung anfragen');
    $privacy = app(\App\Services\Legal\LegalPages::class)->isComplete() ? route('legal.privacy') : null;
    $fields = [
        ['name' => 'first_name', 'label' => __('Vorname'), 'type' => 'text', 'autocomplete' => 'given-name', 'max' => 60, 'required' => true],
        ['name' => 'last_name', 'label' => __('Nachname'), 'type' => 'text', 'autocomplete' => 'family-name', 'max' => 60, 'required' => true],
        ['name' => 'email', 'label' => __('E-Mail-Adresse'), 'type' => 'email', 'autocomplete' => 'email', 'max' => 255, 'required' => true, 'help' => $open ? __('Dorthin geht der Link, mit dem du dein Konto anlegst.') : __('Dorthin geht zuerst ein Link, mit dem du die Adresse bestätigst.')],
        ['name' => 'phone', 'label' => __('Telefonnummer (freiwillig)'), 'type' => 'tel', 'autocomplete' => 'tel', 'max' => 50, 'required' => false],
    ];
@endphp
<x-layouts.public :title="$title.' · '.$app" :description="$open
    ? __('Konto für Vermieter bei :app anlegen und die Reinigung deiner Ferienwohnungen organisieren.', ['app' => $app])
    : __('Einladung zu :app anfragen und die Reinigung deiner Ferienwohnungen organisieren.', ['app' => $app])">
    <x-slot:head>
        @vite(['resources/js/sending.js'])
    </x-slot:head>
    <div class="mx-auto max-w-xl px-[18px] pt-6 pb-16 sm:px-8">
        @if ($sent)
            <h1 class="font-display text-[28px] font-bold tracking-[-0.02em]">{{ $open ? __('Danke, das ist angekommen.') : __('Fast geschafft: Bestätige deine E-Mail-Adresse.') }}</h1>
            <div class="mt-6 rounded-card border-[1.5px] border-navy bg-lime-soft p-5" role="status">
                <p>{{ $open
                    ? __('Wir haben dir einen Link geschickt. Damit legst du dein Konto an. Er gilt :days Tage.', ['days' => \App\Services\Registration\InvitationService::validDays()])
                    : __('Wir haben dir einen Link geschickt. Öffne ihn und bestätige deine Adresse, erst dann kommt deine Anfrage bei uns an. Er gilt :days Tage.', ['days' => \App\Services\Registration\InvitationService::validDays()]) }}</p>
                <p class="mt-2">{{ __('Nichts bekommen? Schau auch im Spam-Ordner nach.') }}</p>
            </div>
            <a href="{{ route('home') }}" class="btn-secondary mt-6">{{ __('Zur Startseite') }}</a>
        @else
            <h1 class="font-display text-[28px] font-bold tracking-[-0.02em]">{{ $title }}</h1>
            <p class="mt-3 text-muted">{{ __('Für Vermieter von Ferienwohnungen. Du bist Reinigungskraft? Dann legt dein Vermieter dein Konto an.') }}</p>

            <form method="POST" action="{{ route('invitation.store') }}" class="card mt-6 space-y-5 p-5 sm:p-6">
                @csrf
                @foreach ($fields as $field)
                    @php($described = trim((isset($field['help']) ? $field['name'].'-help ' : '').($errors->has($field['name']) ? $field['name'].'-error' : '')))
                    <div>
                        <label for="{{ $field['name'] }}" class="block text-sm font-semibold">{{ $field['label'] }}</label>
                        <input id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] }}" class="field mt-1.5"
                               value="{{ old($field['name']) }}" maxlength="{{ $field['max'] }}" autocomplete="{{ $field['autocomplete'] }}"
                               @required($field['required']) @if ($described) aria-describedby="{{ $described }}" @endif @error($field['name']) aria-invalid="true" @enderror>
                        @isset($field['help'])
                            <p id="{{ $field['name'] }}-help" class="mt-1.5 text-sm text-muted">{{ $field['help'] }}</p>
                        @endisset
                        @error($field['name'])
                            <p id="{{ $field['name'] }}-error" class="mt-1.5 text-sm font-semibold text-danger">⚠ {{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                @unless ($open)
                    <div>
                        <label for="message" class="block text-sm font-semibold">{{ $question }}</label>
                        <textarea id="message" name="message" rows="4" maxlength="1000" required class="field mt-1.5" @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                        @error('message')
                            <p id="message-error" class="mt-1.5 text-sm font-semibold text-danger">⚠ {{ $message }}</p>
                        @enderror
                    </div>
                @endunless

                {{-- Only bots fill this in. --}}
                <div hidden>
                    <label for="website">{{ __('Dieses Feld bitte leer lassen') }}</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>

                <button type="submit" class="btn-primary disabled:opacity-60" data-sending-text="{{ __('Wird gesendet ...') }}">{{ $open ? __('Link per E-Mail senden') : __('Einladung anfragen') }}</button>
                @if ($privacy)
                    <p class="text-sm text-muted">{{ __('Was mit deinen Angaben passiert, steht in der') }} <a href="{{ $privacy }}" class="font-semibold text-navy underline underline-offset-4">{{ __('Datenschutzerklärung') }}</a>.</p>
                @endif
            </form>
        @endif
    </div>
</x-layouts.public>
