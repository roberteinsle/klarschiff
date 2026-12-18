<x-mail::message>
# {{ __('Hallo :name,', ['name' => $name]) }}

{{ __('hier ist dein Link zur Anmeldung bei :app. Er gilt :minutes Minuten und nur einmal.', ['app' => config('app.name'), 'minutes' => $minutes]) }}

<x-mail::button :url="$url">
{{ __('Jetzt anmelden') }}
</x-mail::button>

{{ __('Du hast keinen Link angefordert? Dann ignoriere diese E-Mail einfach.') }}

{{ __('Tipp: Richte nach der Anmeldung einen Passkey ein. Dann meldest du dich künftig mit Fingerabdruck oder Gesichtserkennung an.') }}
</x-mail::message>
