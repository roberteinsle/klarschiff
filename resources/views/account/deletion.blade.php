<x-layouts.mobile :title="__('Konto löschen').' · '.config('app.name')" :greeting="__('Moin, :name.', ['name' => $user->name])">
    @if (session('status'))
        <p class="notice notice-success mb-6" role="status">{{ session('status') }}</p>
    @endif

    <h1 class="font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ __('Konto löschen') }}</h1>

    @if ($user->deletion_requested_at)
        <div class="card mt-4">
            <h2 class="font-display text-[17px] font-bold">{{ __('Löschung angefragt') }}</h2>
            <p class="mt-1 text-muted">
                {{ __('Angefragt am :date. Bis ein Admin das Konto löscht, kannst du dich weiter anmelden.', ['date' => $user->deletion_requested_at->timezone('Europe/Berlin')->format('d.m.Y, H:i')]) }}
            </p>
            <form method="POST" action="{{ route('account.deletion.withdraw') }}" class="mt-4">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-outline" data-sending-text="{{ __('Wird zurückgenommen ...') }}">{{ __('Anfrage zurücknehmen') }}</button>
            </form>
        </div>
    @else
        <p class="mt-2 text-muted">{{ $user->isCleaner()
            ? __('Dein Konto verwaltet dein Vermieter. Mit der Anfrage bekommt er eine E-Mail und löscht das Konto.')
            : __('Dein Konto verwaltet der Betreiber. Mit der Anfrage bekommt er eine E-Mail und löscht das Konto.') }}</p>

        <div class="card mt-4">
            <h2 class="font-display text-[17px] font-bold">{{ __('Das wird gelöscht') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>{{ __('Name, E-Mail, Telefon und Profilbild') }}</li>
                <li>{{ __('Deine Passkeys und Anmeldelinks') }}</li>
                @if ($user->isCleaner())
                    <li>{{ __('Dein Name an früheren Schichten; kommende Schichten sind wieder offen') }}</li>
                @endif
            </ul>
            @if ($user->isCleaner())
                <p class="mt-3 text-muted">{{ __('Häkchen, Fotos und Bemerkungen aus deinen Schichten bleiben ohne deinen Namen beim Vermieter.') }}</p>
            @endif
        </div>

        <form method="POST" action="{{ route('account.deletion.request') }}" class="mt-6">
            @csrf
            <button type="submit" class="btn-primary" data-sending-text="{{ __('Wird gesendet ...') }}">{{ __('Löschung anfragen') }}</button>
        </form>
    @endif

    <p class="mt-8 text-center">
        <a href="{{ route('start') }}" class="link">{{ __('Zurück') }}</a>
    </p>
</x-layouts.mobile>
