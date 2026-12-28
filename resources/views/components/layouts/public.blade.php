{{--
    Layout for public pages (landing page, imprint, privacy policy): logo top left, sign-in
    top right, legal links in the footer. Canonical address and link preview (Open Graph) come
    from title and description; further head extras go into the "head" slot.
    navy-header puts the header on navy, for pages that start with a navy hero.
--}}
@props(['title', 'description' => null, 'indexable' => true, 'navyHeader' => false])
@php
    $app = config('app.name', 'Klarschiff');
    // Signed-in people get a link into the app instead of the sign-in link.
    $signedIn = auth()->check();
    $signInUrl = $signedIn
        ? (Route::has('start') ? route('start') : null)
        : (Route::has('login') ? route('login') : null);
    $signInLabel = $signedIn ? __('Zur App') : __('Anmelden');
    $legalLinks = app(\App\Services\Legal\LegalPages::class)->links();
    $canonical = \App\Support\PublicUrl::to(request()->path());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    @unless ($indexable)
        <meta name="robots" content="noindex">
    @endunless
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $app }}">
    <meta property="og:title" content="{{ $title }}">
    @if ($description)
        <meta property="og:description" content="{{ $description }}">
    @endif
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ \App\Support\PublicUrl::to('images/social-preview.png') }}">
    <meta property="og:image:width" content="1280">
    <meta property="og:image:height" content="640">
    <meta property="og:image:alt" content="{{ __(':app · Reinigung für Ferienwohnungen, einfach organisiert', ['app' => $app]) }}">
    <meta property="og:locale" content="de_DE">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#102c40">
    @include('partials.app-icons')
    {{ $head ?? '' }}
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-dvh flex-col bg-canvas">
    <a href="#inhalt" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2">{{ __('Zum Inhalt springen') }}</a>

    <header @class(['on-navy bg-navy text-on-navy' => $navyHeader])>
        <div class="mx-auto flex w-full max-w-6xl items-center justify-between px-[18px] pt-[max(14px,env(safe-area-inset-top))] pb-4 sm:px-8 sm:pt-6">
            <a href="{{ route('home') }}" class="flex min-h-12 items-center gap-3" aria-label="{{ __(':app, Startseite', ['app' => $app]) }}">
                <img src="{{ asset('favicon.svg') }}" alt="" class="size-10">
                <span class="font-display text-[26px] leading-none font-bold tracking-[-0.02em]">{{ $app }}</span>
            </a>
            @if ($signInUrl)
                <a href="{{ $signInUrl }}" class="inline-flex min-h-12 items-center rounded-[14px] px-3 font-display font-bold underline-offset-4 hover:underline">{{ $signInLabel }}</a>
            @endif
        </div>
    </header>

    <main id="inhalt" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t border-line">
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-[18px] py-8 pb-[max(2rem,env(safe-area-inset-bottom))] text-sm text-muted sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p>{{ __(':app · Reinigung für Ferienwohnungen, einfach organisiert', ['app' => $app]) }}</p>
            @if ($legalLinks !== [])
                <nav aria-label="{{ __('Rechtliches') }}" class="flex flex-wrap gap-x-6">
                    @foreach ($legalLinks as $link)
                        <a href="{{ $link['url'] }}" class="inline-flex min-h-12 items-center hover:text-navy">{{ $link['label'] }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
    </footer>
</body>
</html>
