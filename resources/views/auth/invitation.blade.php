<x-layouts.mobile :title="__('Konto anlegen').' · '.config('app.name')" :greeting="__('Moin, :name. Schön, dass du da bist.', ['name' => $invitation->first_name])">
    <h1 class="font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ __('Konto anlegen') }}</h1>
    <p class="mt-2 text-muted">{{ __('Dein Konto läuft auf :email. Du brauchst kein Passwort.', ['email' => $invitation->email]) }}</p>

    <form method="POST" action="{{ route('invitation.accept', ['token' => $token]) }}" class="mt-6">
        @csrf
        <label for="company_name" class="block text-[14px] font-semibold">{{ __('Name deiner Vermietung') }}</label>
        <input id="company_name" name="company_name" type="text" required maxlength="255" autocomplete="organization"
               value="{{ old('company_name') }}" class="field mt-1.5"
               aria-describedby="company-help @error('company_name') company-error @enderror" @error('company_name') aria-invalid="true" @enderror>
        <p id="company-help" class="mt-1.5 text-[14px] text-muted">{{ __('So heißt dein Bereich in der App. Du kannst auch deinen eigenen Namen nehmen und ihn später ändern.') }}</p>
        @error('company_name')
            <p id="company-error" class="mt-1.5 text-[14px] font-semibold text-danger">⚠ {{ $message }}</p>
        @enderror
        <button type="submit" class="btn-primary mt-6" data-sending-text="{{ __('Wird angelegt ...') }}">{{ __('Konto anlegen') }}</button>
    </form>
</x-layouts.mobile>
