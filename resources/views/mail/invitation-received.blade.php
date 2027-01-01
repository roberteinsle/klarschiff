<x-mail::message>
# {{ __('Moin :name,', ['name' => $firstName]) }}

{{ __('vielen Dank für deine Anfrage. Deine E-Mail-Adresse ist bestätigt.') }}

{{ $inviterName === null
    ? __('Du bekommst den Einladungslink, sobald wir die Einladung bestätigt haben.')
    : __('Du bekommst den Einladungslink, sobald :name die Einladung bestätigt hat.', ['name' => $inviterName]) }}

{{ __('Bis dahin musst du nichts weiter tun.') }}
</x-mail::message>
