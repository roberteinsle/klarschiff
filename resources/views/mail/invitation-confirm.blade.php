<x-mail::message>
# {{ __('Moin :name,', ['name' => $firstName]) }}

{{ __('du möchtest :app nutzen. Bestätige bitte, dass diese E-Mail-Adresse dir gehört. Erst danach kommt deine Anfrage bei uns an.', ['app' => config('app.name')]) }}

<x-mail::button :url="$url">
{{ __('E-Mail-Adresse bestätigen') }}
</x-mail::button>

{{ __('Der Link gilt :days Tage.', ['days' => $days]) }}

{{ __('Du hast nichts angefragt? Dann ignoriere diese E-Mail einfach. Wir löschen die Angaben, wenn der Link abgelaufen ist.') }}
</x-mail::message>
