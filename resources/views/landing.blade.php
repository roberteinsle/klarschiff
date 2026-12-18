{{--
    Public landing page for guests (GET /, route "home").
    Registration is not open yet: no sign-up form, only a sign-in link for people who already
    have an account. Only promise what exists or is planned; texts follow docs/design.md, section 8.
    Imprint and privacy links come from config('landing.*'), never hard-coded (no personal data in the repo).
--}}
@php
    $app = config('app.name', 'Klarschiff');
    $title = __(':app – Reinigung für Ferienwohnungen, einfach organisiert', ['app' => $app]);
    $description = __('Putzschichten digital annehmen und Checklisten am Handy abhaken. :app verbindet Vermieter von Ferienwohnungen mit ihren Reinigungskräften.', ['app' => $app]);
    // Signed-in people get a link into the app instead of the sign-in link.
    $signedIn = auth()->check();
    $signInUrl = $signedIn
        ? (Route::has('start') ? route('start') : null)
        : (Route::has('login') ? route('login') : null);
    $signInLabel = $signedIn ? __('Zur App') : __('Anmelden');
    $sourceUrl = config('landing.source_url');
    $imprintUrl = config('landing.imprint_url');
    $privacyUrl = config('landing.privacy_url');

    $steps = [
        [
            'title' => __('Schicht einstellen'),
            'text' => __('Aus jedem Gästewechsel wird eine Putzschicht: Wohnung, Tag und Uhrzeit, auf Wunsch gleich mit der zuständigen Person.'),
        ],
        [
            'title' => __('Schicht übernehmen'),
            'text' => __('Reinigungskräfte sehen offene Schichten auf dem Handy und übernehmen sie mit einem Tipp. Klare Zuständigkeit statt Nachfragen im Gruppenchat.'),
        ],
        [
            'title' => __('Checkliste abhaken'),
            'text' => __('Vor Ort führt die Checkliste der Wohnung durch die Reinigung, mit Häkchen und Fotos. Am Ende ist die Wohnung bereit für den nächsten Gast.'),
        ],
    ];

    // Fixed markup for the icons (24 × 24, stroke).
    $features = [
        [
            'title' => __('Fürs Handy gemacht'),
            'text' => __('Große Tippflächen, die Hauptaktion unten am Daumen. Läuft im Browser und lässt sich wie eine App auf den Startbildschirm legen.'),
            'icon' => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/>',
        ],
        [
            'title' => __('Fotos als Nachweis'),
            'text' => __('Punkte wie „Foto Wohnzimmer“ öffnen direkt die Kamera. So sieht der Vermieter, dass alles in Ordnung ist.'),
            'icon' => '<path d="M3 7h4l2-3h6l2 3h4v13H3z"/><circle cx="12" cy="13" r="3.5"/>',
        ],
        [
            'title' => __('Für mehrere Vermieter'),
            'text' => __('Jeder Vermieter sieht nur seine eigenen Wohnungen, Schichten und Reinigungskräfte. Sauber getrennt.'),
            'icon' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9v11h14V9"/><path d="M10 20v-6h4v6"/>',
        ],
        [
            'title' => __('Datensparsam'),
            'text' => __('Keine Werbung, kein Tracking, keine fremden Schriften. Anmeldung per Passkey oder Link per E-Mail, ohne Passwort.'),
            'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>',
        ],
    ];

    $checklist = [
        ['label' => __('Betten beziehen'), 'done' => true],
        ['label' => __('Bad putzen'), 'done' => true],
        ['label' => __('Böden wischen'), 'done' => true],
        ['label' => __('Küche prüfen'), 'done' => false],
        ['label' => __('Foto Wohnzimmer'), 'done' => false, 'photo' => true],
    ];
    $doneCount = count(array_filter($checklist, fn ($item) => $item['done']));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="theme-color" content="#102c40">
    <link rel="canonical" href="{{ url('/') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $app }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('images/social-preview.png') }}">
    <meta property="og:locale" content="de_DE">
    <meta name="twitter:card" content="summary_large_image">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh bg-canvas">
    <a href="#inhalt" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2">{{ __('Zum Inhalt springen') }}</a>

    <header class="mx-auto flex max-w-6xl items-center justify-between px-[18px] pt-[max(14px,env(safe-area-inset-top))] pb-4 sm:px-8 sm:pt-6">
        <a href="{{ url('/') }}" class="flex min-h-12 items-center gap-3" aria-label="{{ __(':app, Startseite', ['app' => $app]) }}">
            <img src="{{ asset('favicon.svg') }}" alt="" class="size-10">
            <span class="font-display text-[26px] leading-none font-bold tracking-[-0.02em]">{{ $app }}</span>
        </a>
        @if ($signInUrl)
            <a href="{{ $signInUrl }}" class="inline-flex min-h-12 items-center rounded-[14px] px-3 font-display font-bold underline-offset-4 hover:underline">{{ $signInLabel }}</a>
        @endif
    </header>

    <main id="inhalt">
        {{-- Hero --}}
        <section class="mx-auto grid max-w-6xl items-center gap-12 px-[18px] pt-6 pb-16 sm:px-8 lg:grid-cols-[1fr_380px] lg:pt-12 lg:pb-24">
            <div>
                <p class="text-sm font-semibold tracking-wide text-muted uppercase">{{ __('Für Ferienwohnungen') }}</p>
                <h1 class="mt-3 font-display text-[40px] leading-[1.05] font-bold tracking-[-0.02em] text-balance sm:text-6xl">{{ __('Klar Schiff für den nächsten Gast.') }}</h1>
                <p class="mt-5 max-w-xl text-lg text-pretty text-muted">
                    {{ __(':app organisiert die Reinigung deiner Ferienwohnungen. Putzschichten digital annehmen, Checklisten am Handy abhaken und sofort wissen, wann eine Wohnung bereit ist.', ['app' => $app]) }}
                </p>
                <div class="mt-8 flex max-w-md flex-col gap-3 sm:flex-row">
                    <a href="#so-gehts" class="btn-primary">{{ __('So funktioniert es') }}</a>
                    @if ($signInUrl)
                        <a href="{{ $signInUrl }}" class="btn-secondary">{{ $signInLabel }}</a>
                    @endif
                </div>
                <p class="mt-4 text-sm text-muted">{{ __('Eine Registrierung ist noch nicht möglich. :app startet gerade mit den ersten Vermietern.', ['app' => $app]) }}</p>
            </div>

            {{-- Phone with a checklist: shows the product, decorative for screen readers --}}
            <div class="mx-auto w-full max-w-[380px]" aria-hidden="true">
                <div class="rounded-[48px] bg-navy p-2.5">
                    <div class="overflow-hidden rounded-[40px] bg-canvas">
                        <div class="bg-navy px-6 pt-8 pb-6 text-on-navy">
                            <p class="font-display text-[26px] leading-[1.1] font-bold tracking-[-0.02em]">{{ $app }}</p>
                            <p class="mt-2 text-[15px] opacity-85">{{ __('Moin, Erika. Heute zwei Wohnungen.') }}</p>
                            <div class="mt-4 h-2.5 rounded-full bg-navy-soft">
                                <div class="h-2.5 rounded-full bg-lime" style="width: {{ round($doneCount / count($checklist) * 100) }}%"></div>
                            </div>
                        </div>
                        <div class="p-[18px]">
                            <div class="card">
                                <div class="flex items-baseline justify-between">
                                    <p class="font-display text-[19px] font-bold tracking-[-0.01em]">{{ __('Seeblick') }}</p>
                                    <p class="text-sm text-muted tabular-nums">{{ __(':done von :total erledigt', ['done' => $doneCount, 'total' => count($checklist)]) }}</p>
                                </div>
                                <ul class="mt-2 divide-y divide-line">
                                    @foreach ($checklist as $item)
                                        <li class="flex min-h-13 items-center gap-4">
                                            @if ($item['done'])
                                                <span class="check-done"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>
                                                <span class="text-muted line-through">{{ $item['label'] }}</span>
                                            @else
                                                <span class="check-open"></span>
                                                <span>{{ $item['label'] }}</span>
                                            @endif
                                            @if ($item['photo'] ?? false)
                                                <svg class="ml-auto size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M3 7h4l2-3h6l2 3h4v13H3z"/><circle cx="12" cy="13" r="3.5"/></svg>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="btn-primary mt-4">{{ __('Wohnung ist bereit') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- How it works --}}
        <section id="so-gehts" class="scroll-mt-6 bg-surface py-16 sm:py-20" aria-labelledby="so-gehts-titel">
            <div class="mx-auto max-w-6xl px-[18px] sm:px-8">
                <h2 id="so-gehts-titel" class="font-display text-[28px] font-bold tracking-[-0.02em] sm:text-4xl">{{ __('So funktioniert es') }}</h2>
                <p class="mt-3 max-w-2xl text-muted">{{ __('Drei Schritte vom Gästewechsel bis zur fertigen Wohnung. Ohne Zettel, ohne Nachfragen.') }}</p>
                <ol class="mt-8 grid gap-4 md:grid-cols-3">
                    @foreach ($steps as $step)
                        <li class="card p-6">
                            <span class="flex size-10 items-center justify-center rounded-full bg-navy font-display text-lg font-bold text-on-navy">{{ $loop->iteration }}</span>
                            <h3 class="mt-4 font-display text-[19px] font-bold tracking-[-0.01em]">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-muted">{{ $step['text'] }}</p>
                        </li>
                    @endforeach
                </ol>
                <div class="mt-4 flex flex-wrap items-center gap-3 rounded-card border-[1.5px] border-navy bg-lime-soft p-5">
                    <span class="badge-done">{{ __('Bereit') }}</span>
                    <p class="font-semibold">{{ __('„Seeblick ist bereit für den nächsten Gast.“ Diese Nachricht bekommt der Vermieter, sobald alle Pflichtpunkte erledigt sind.') }}</p>
                </div>
            </div>
        </section>

        {{-- For whom --}}
        <section class="mx-auto max-w-6xl px-[18px] py-16 sm:px-8 sm:py-20" aria-labelledby="fuer-wen-titel">
            <h2 id="fuer-wen-titel" class="font-display text-[28px] font-bold tracking-[-0.02em] sm:text-4xl">{{ __('Für beide Seiten gemacht') }}</h2>
            <div class="mt-8 grid gap-4 md:grid-cols-2">
                <div class="card p-6">
                    <h3 class="font-display text-[19px] font-bold tracking-[-0.01em]">{{ __('Für Vermieter') }}</h3>
                    <ul class="mt-3 space-y-2 text-muted">
                        <li>{{ __('Alle Wohnungen auf einen Blick: nächster Gästewechsel, zuständige Person, Status.') }}</li>
                        <li>{{ __('Eine Checkliste pro Wohnung, mit Pflichtpunkten und Fotos.') }}</li>
                        <li>{{ __('Nachvollziehbar, wer wann was erledigt hat.') }}</li>
                    </ul>
                </div>
                <div class="card p-6">
                    <h3 class="font-display text-[19px] font-bold tracking-[-0.01em]">{{ __('Für Reinigungskräfte') }}</h3>
                    <ul class="mt-3 space-y-2 text-muted">
                        <li>{{ __('Offene Schichten sehen und mit einem Tipp übernehmen.') }}</li>
                        <li>{{ __('Der eigene Plan für heute, ohne Suchen im Chat.') }}</li>
                        <li>{{ __('Checkliste abhaken, Foto machen, fertig.') }}</li>
                    </ul>
                </div>
            </div>
        </section>

        {{-- Features --}}
        <section class="bg-surface py-16 sm:py-20" aria-labelledby="merkmale-titel">
            <div class="mx-auto max-w-6xl px-[18px] sm:px-8">
                <h2 id="merkmale-titel" class="font-display text-[28px] font-bold tracking-[-0.02em] sm:text-4xl">{{ __('Ruhig, klar, verlässlich') }}</h2>
                <ul class="mt-8 grid gap-4 sm:grid-cols-2">
                    @foreach ($features as $feature)
                        <li class="card flex gap-4 p-6">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-navy text-on-navy">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $feature['icon'] !!}</svg>
                            </span>
                            <div>
                                <h3 class="font-display text-[17px] font-bold">{{ $feature['title'] }}</h3>
                                <p class="mt-1 text-muted">{{ $feature['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Open source --}}
        <section class="mx-auto max-w-6xl px-[18px] py-16 sm:px-8 sm:py-20" aria-labelledby="open-source-titel">
            <div class="rounded-card bg-navy p-8 text-on-navy sm:p-12">
                <h2 id="open-source-titel" class="font-display text-[28px] font-bold tracking-[-0.02em] sm:text-4xl">{{ __('Offen und portabel') }}</h2>
                <p class="mt-3 max-w-2xl opacity-85">
                    {{ __(':app ist Open Source unter der AGPL-3.0. Du kannst es nutzen, wo es gehostet wird, oder mit Docker auf deinem eigenen Server betreiben.', ['app' => $app]) }}
                </p>
                @if ($sourceUrl)
                    <a href="{{ $sourceUrl }}" rel="noopener" class="mt-6 inline-flex min-h-13 items-center rounded-[14px] border-2 border-on-navy px-6 font-display font-bold hover:bg-navy-soft">{{ __('Quellcode ansehen') }}</a>
                @endif
            </div>
        </section>
    </main>

    <footer class="border-t border-line">
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-[18px] py-8 pb-[max(2rem,env(safe-area-inset-bottom))] text-sm text-muted sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p>{{ __(':app · Reinigung für Ferienwohnungen, einfach organisiert', ['app' => $app]) }}</p>
            <nav aria-label="{{ __('Rechtliches') }}" class="flex flex-wrap gap-x-6">
                @if ($imprintUrl)
                    <a href="{{ $imprintUrl }}" class="inline-flex min-h-12 items-center hover:text-navy">{{ __('Impressum') }}</a>
                @endif
                @if ($privacyUrl)
                    <a href="{{ $privacyUrl }}" class="inline-flex min-h-12 items-center hover:text-navy">{{ __('Datenschutz') }}</a>
                @endif
            </nav>
        </div>
    </footer>
</body>
</html>
