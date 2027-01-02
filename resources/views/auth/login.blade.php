<x-layouts.mobile :title="__('Anmelden').' · '.config('app.name')" :greeting="__('Moin. Schön, dass du da bist.')">
    <h1 class="font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ __('Anmelden') }}</h1>

    @if (session('status'))
        <p class="card mt-4" role="status">{{ session('status') }}</p>
    @endif

    {{-- Not about the address typed below: link expired or account deactivated. --}}
    @error('login')
        <p class="mt-4 rounded-card bg-danger-soft p-4 text-danger" role="alert">{{ $message }}</p>
    @enderror

    <section class="mt-6">
        <p class="text-muted">{{ __('Mit Passkey meldest du dich per Fingerabdruck, Gesicht oder Geräte-PIN an.') }}</p>
        <button type="button" class="btn-primary mt-4" data-passkey-login data-sending-text="{{ __('Warte auf dein Gerät ...') }}" data-error-target="#passkey-error">
            {{ __('Mit Passkey anmelden') }}
        </button>
        <p id="passkey-error" class="mt-3 text-danger" role="alert" hidden></p>
    </section>

    <section class="mt-10">
        <h2 class="font-display text-[17px] font-bold">{{ __('Noch kein Passkey?') }}</h2>
        <p class="mt-1 text-muted">{{ __('Wir schicken dir einen Anmeldelink per E-Mail.') }}</p>

        <form method="POST" action="{{ route('login.link.request') }}" class="mt-4">
            @csrf
            <label for="email" class="block text-[14px] font-semibold">{{ __('E-Mail-Adresse') }}</label>
            <input id="email" name="email" type="email" required maxlength="255"
                   autocomplete="email webauthn" inputmode="email"
                   value="{{ old('email') }}" class="field mt-1.5" placeholder="erika@example.com"
                   @error('email') aria-invalid="true" aria-describedby="email-error" autofocus @enderror>
            @error('email')
                <p id="email-error" class="mt-1.5 text-[14px] font-semibold text-danger" role="alert"><span aria-hidden="true">⚠</span> {{ $message }}</p>
            @enderror
            <button type="submit" class="btn-outline mt-4" data-sending-text="{{ __('Wird gesendet ...') }}">{{ __('Link per E-Mail senden') }}</button>
        </form>
    </section>

    @if ($registrationLabel = app(\App\Services\LandingContent::class)->registrationLabel())
        <section class="mt-10">
            <h2 class="font-display text-[17px] font-bold">{{ __('Noch kein Konto?') }}</h2>
            <p class="mt-1 text-muted">{{ __('Für Vermieter. Als Reinigungskraft bekommst du dein Konto von deinem Vermieter.') }}</p>
            <a href="{{ route('invitation.create') }}" class="link mt-1 inline-flex min-h-12 items-center">{{ $registrationLabel }}</a>
        </section>
    @endif
</x-layouts.mobile>
