<x-layouts.mobile :title="__('Anmelden').' · '.config('app.name')" :greeting="__('Fast geschafft.')">
    <h1 class="font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ __('Anmeldung bestätigen') }}</h1>
    <p class="mt-2 text-muted">{{ __('Tippe auf den Knopf, um dich anzumelden.') }}</p>

    <form method="POST" action="{{ route('login.link.redeem', ['token' => $token]) }}" class="mt-6">
        @csrf
        <button type="submit" class="btn-primary" data-sending-text="{{ __('Wird angemeldet ...') }}">{{ __('Jetzt anmelden') }}</button>
    </form>
</x-layouts.mobile>
