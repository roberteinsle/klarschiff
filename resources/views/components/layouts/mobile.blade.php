@props(['title' => null, 'greeting' => null, 'scripts' => []])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#102c40">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? config('app.name') }}</title>
    @include('partials.app-icons')
    @vite(['resources/css/auth.css', 'resources/js/passkeys.js', 'resources/js/sending.js', ...$scripts])
</head>
<body>
    <x-impersonation-banner />
    <header class="bg-navy px-6 pb-6 text-on-navy" style="padding-top: calc(14px + env(safe-area-inset-top))">
        <div class="mx-auto flex max-w-md items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 font-display text-[26px] font-bold leading-tight tracking-[-0.02em]">
                <img src="{{ asset('favicon.svg') }}" alt="" class="size-9 rounded-[8px] ring-1 ring-on-navy/25" width="36" height="36">
                {{ config('app.name') }}
            </a>
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-12 px-2 text-[14px] font-semibold text-on-navy underline underline-offset-4">{{ __('Abmelden') }}</button>
                </form>
            @endauth
        </div>
        @if ($greeting)
            <p class="mx-auto mt-2 max-w-md text-on-navy/85">{{ $greeting }}</p>
        @endif
    </header>

    <main class="mx-auto max-w-md px-[18px] py-6" style="padding-bottom: calc(24px + env(safe-area-inset-bottom))">
        {{ $slot }}
    </main>

    @php($legalLinks = app(\App\Services\Legal\LegalPages::class)->links())
    @if ($legalLinks !== [])
        <footer class="mx-auto flex max-w-md flex-wrap gap-x-6 px-[18px] pb-6 text-[14px] text-muted" style="padding-bottom: calc(24px + env(safe-area-inset-bottom))">
            @foreach ($legalLinks as $link)
                <a href="{{ $link['url'] }}" class="inline-flex min-h-12 items-center underline-offset-4 hover:underline">{{ $link['label'] }}</a>
            @endforeach
        </footer>
    @endif
</body>
</html>
