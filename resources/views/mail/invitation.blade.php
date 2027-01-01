<x-mail::message>
# {{ __('Moin :name,', ['name' => $firstName]) }}

{{ __('du kannst jetzt dein Konto bei :app anlegen. Der Link gilt :days Tage und nur einmal.', ['app' => config('app.name'), 'days' => $days]) }}

<x-mail::button :url="$url">
{{ __('Konto anlegen') }}
</x-mail::button>

{{ __('Danach legst du deine Wohnungen an und fügst deine Reinigungskräfte hinzu.') }}

{{ __('Du hast nichts angefragt? Dann ignoriere diese E-Mail einfach.') }}
</x-mail::message>
