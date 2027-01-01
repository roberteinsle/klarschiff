<x-mail::message>
# {{ __('Moin :name,', ['name' => $adminName]) }}

{{ __(':name möchte :app nutzen und fragt eine Einladung an.', ['name' => $requesterName, 'app' => config('app.name')]) }}

<x-mail::button :url="$url">
{{ __('Anfrage ansehen') }}
</x-mail::button>

{{ __('Dort siehst du alle Angaben und wählst „Einladung senden“ oder „Ablehnen“.') }}
</x-mail::message>
