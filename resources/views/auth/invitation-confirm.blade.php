{{-- Link from the confirmation mail. GET changes nothing (mail scanners), the button confirms. --}}
@if ($confirmed)
    <x-layouts.mobile :title="__('Anfrage bestätigt').' · '.config('app.name')">
        <h1 class="font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ __('Danke, deine Anfrage ist da.') }}</h1>
        <div class="mt-4 rounded-card border-[1.5px] border-navy bg-lime-soft p-5" role="status">
            <p>{{ $inviterName === null
                ? __('Du bekommst den Einladungslink per E-Mail, sobald wir die Einladung bestätigt haben.')
                : __('Du bekommst den Einladungslink per E-Mail, sobald :name die Einladung bestätigt hat.', ['name' => $inviterName]) }}</p>
        </div>
        <a href="{{ route('home') }}" class="btn-outline mt-6">{{ __('Zur Startseite') }}</a>
    </x-layouts.mobile>
@else
    <x-layouts.mobile :title="__('E-Mail-Adresse bestätigen').' · '.config('app.name')" :greeting="__('Moin, :name. Nur noch ein Schritt.', ['name' => $invitation->first_name])">
        <h1 class="font-display text-[24px] font-bold leading-tight tracking-[-0.02em]">{{ __('E-Mail-Adresse bestätigen') }}</h1>
        <p class="mt-2 text-muted">{{ __('Gehört :email dir? Mit dem Knopf bestätigst du die Adresse und schickst deine Anfrage ab.', ['email' => $invitation->email]) }}</p>
        <form method="POST" action="{{ route('invitation.confirm.store', ['token' => $token]) }}" class="mt-6">
            @csrf
            <button type="submit" class="btn-primary" data-sending-text="{{ __('Wird gesendet ...') }}">{{ __('Bestätigen und Anfrage senden') }}</button>
        </form>
    </x-layouts.mobile>
@endif
