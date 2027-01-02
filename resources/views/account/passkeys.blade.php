<x-layouts.mobile :title="__('Passkeys').' · '.config('app.name')" :greeting="__('Moin, :name.', ['name' => $user->name])" :scripts="['resources/js/confirm.js']">
    @if ($welcome)
        <div class="card mb-6">
            <h2 class="font-display text-[17px] font-bold">{{ __('Beim nächsten Mal geht es schneller') }}</h2>
            <p class="mt-1 text-muted">{{ __('Richte jetzt einen Passkey ein. Dann meldest du dich ohne E-Mail mit Fingerabdruck, Gesicht oder Geräte-PIN an.') }}</p>
        </div>
    @endif

    <h1 class="font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ __('Deine Passkeys') }}</h1>

    @if ($passkeys->isEmpty())
        <p class="mt-2 text-muted">{{ __('Noch keiner eingerichtet.') }}</p>
    @else
        <ul class="mt-4 space-y-4">
            @foreach ($passkeys as $passkey)
                <li class="card">
                    <p class="font-display text-[19px] font-bold">{{ $passkey->name }}</p>
                    <p class="text-[14px] tabular-nums text-muted">
                        {{ __('Eingerichtet am :date', ['date' => $passkey->created_at->timezone('Europe/Berlin')->format('d.m.Y, H:i')]) }}
                        @if ($passkey->last_used_at)
                            · {{ __('zuletzt benutzt :date', ['date' => $passkey->last_used_at->timezone('Europe/Berlin')->format('d.m.Y, H:i')]) }}
                        @endif
                    </p>
                    <form method="POST" action="{{ route('passkey.destroy', $passkey) }}" class="mt-2" id="passkey-weg-{{ $passkey->getKey() }}-form" data-confirm="passkey-weg-{{ $passkey->getKey() }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="min-h-12 font-semibold text-danger underline underline-offset-4">{{ __('Entfernen') }}</button>
                    </form>
                    <x-confirm-dialog :id="'passkey-weg-'.$passkey->getKey()" :title="__('Passkey entfernen?')" :confirm="__('Passkey entfernen')" :sending="__('Wird entfernt ...')">
                        {{ __('Mit „:name“ kannst du dich danach nicht mehr anmelden. Ein Anmeldelink per E-Mail geht weiterhin.', ['name' => $passkey->name]) }}
                    </x-confirm-dialog>
                </li>
            @endforeach
        </ul>
    @endif

    <form class="mt-8 space-y-4" data-passkey-register data-error-target="#register-error">
        <label for="passkey-name" class="block text-[14px] font-semibold">{{ __('Name für dieses Gerät') }}</label>
        <input id="passkey-name" name="name" type="text" maxlength="100" class="field" placeholder="{{ __('z. B. Mein Handy') }}">
        <button type="submit" class="btn-primary" data-sending-text="{{ __('Warte auf dein Gerät ...') }}">{{ __('Passkey einrichten') }}</button>
        <p id="register-error" class="text-danger" role="alert" hidden></p>
    </form>

    <p class="mt-8 text-center">
        <a href="{{ route('start') }}" class="link">{{ $welcome ? __('Später einrichten') : __('Zurück') }}</a>
    </p>
</x-layouts.mobile>
