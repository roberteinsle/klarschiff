<x-mail::message>
# {{ __('Moin,') }}

{{ __('diese Nachricht zeigt: Der SMTP-Zugang in :app funktioniert.', ['app' => config('app.name')]) }}
</x-mail::message>
