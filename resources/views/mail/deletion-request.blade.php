<x-mail::message>
# {{ __('Moin :name,', ['name' => $adminName]) }}

{{ __(':name möchte, dass das eigene Konto bei :app gelöscht wird.', ['name' => $userName, 'app' => config('app.name')]) }}

{{ __('Öffne den Benutzer und wähle oben „Löschen“. Kommende Schichten der Person sind danach wieder offen.') }}

<x-mail::button :url="$url">
{{ __('Benutzer öffnen') }}
</x-mail::button>

{{ __('Wer die Löschung seiner Daten verlangt, hat in der Regel Anspruch darauf, spätestens nach einem Monat eine Antwort zu bekommen.') }}
</x-mail::message>
