{{--
    Public landing page for guests (GET /, route "home").
    Two ways to use it: ask for an invitation (or sign up, or neither, depending on the registration
    mode set in admin → Einladungen) or host it yourself. Only promise what exists or is planned; texts follow docs/design.md, section 8.
    Header, footer and the imprint/privacy links come from the layout x-layouts.public.
--}}
@php
    $app = config('app.name', 'Klarschiff');
    // Title, description, questions and Schema.org data; /llms.txt uses the same texts.
    $content = app(\App\Services\LandingContent::class);
    $faq = $content->faq();
    // Signed-in people get a link into the app instead of the sign-in link.
    $signedIn = auth()->check();
    $signInUrl = $signedIn
        ? (Route::has('start') ? route('start') : null)
        : (Route::has('login') ? route('login') : null);
    $signInLabel = $signedIn ? __('Zur App') : __('Anmelden');
    $sourceUrl = config('landing.source_url');
    $installUrl = config('landing.install_url');
    $serverGuideUrl = config('landing.server_guide_url');
    // Null while registration is closed and for people who already have an account.
    $requestLabel = $signedIn ? null : $content->registrationLabel();
    $openRegistration = $content->registrationMode() === \App\Enums\RegistrationMode::Open;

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
<x-layouts.public :title="$content->title()" :description="$content->description()" navy-header>
    <x-slot:head>
        {{-- JSON_HEX_*: no value can close the script element. --}}
        <script type="application/ld+json">{!! json_encode($content->schema(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) !!}</script>
    </x-slot:head>

    {{-- Hero: full width on navy, the harbour scene runs into the white section below --}}
    <section class="on-navy relative overflow-hidden bg-navy text-on-navy">
        <x-landing.harbor-scene />
        <div class="relative mx-auto grid max-w-6xl gap-12 px-[18px] pt-8 pb-60 sm:px-8 lg:grid-cols-[1fr_340px] lg:pt-10 lg:pb-16">
            <div class="lg:pb-60">
                <p class="text-sm font-semibold tracking-wide uppercase opacity-85">{{ __('Reinigung für Ferienwohnungen') }}</p>
                <h1 class="mt-3 font-display text-5xl font-bold tracking-[-0.02em] text-balance sm:text-6xl xl:text-7xl"><span class="text-lime">{{ __('Klar Schiff') }}</span> {{ __('für den nächsten Gast.') }}</h1>
                <p class="mt-5 max-w-xl text-lg text-pretty opacity-85">
                    {{ __(':app organisiert die Reinigung deiner Ferienwohnungen. Putzschichten digital annehmen, Checklisten am Handy abhaken und sofort wissen, wann eine Wohnung bereit ist.', ['app' => $app]) }}
                </p>
                <div class="mt-8 flex max-w-md flex-col gap-3 sm:flex-row">
                    @if ($requestLabel)
                        <a href="{{ route('invitation.create') }}" class="btn-primary-on-navy">{{ $requestLabel }}</a>
                        <a href="#zwei-wege" class="btn-secondary-on-navy">{{ __('Selbst hosten') }}</a>
                    @else
                        <a href="#so-gehts" class="btn-primary-on-navy">{{ __('So funktioniert es') }}</a>
                        @if ($signInUrl)
                            <a href="{{ $signInUrl }}" class="btn-secondary-on-navy">{{ $signInLabel }}</a>
                        @endif
                    @endif
                </div>
                <p class="mt-4 text-sm text-pretty opacity-85">{{ __('Für Reinigungskräfte kostenlos, für Vermieter nach Vereinbarung. :app startet gerade mit den ersten Vermietern.', ['app' => $app]) }}</p>
            </div>

            {{-- Phone with a checklist: shows the product, decorative for screen readers --}}
            <div class="mx-auto w-full max-w-[340px]" aria-hidden="true">
                <div class="rounded-[48px] border-2 border-on-navy bg-navy p-2">
                    <div class="overflow-hidden rounded-[38px] bg-navy text-navy">
                        <div class="bg-navy px-6 pt-8 pb-6 text-on-navy">
                            <p class="font-display text-[26px] leading-[1.1] font-bold tracking-[-0.02em]">{{ $app }}</p>
                            <p class="mt-2 text-[15px] opacity-85">{{ __('Moin, Erika. Heute zwei Wohnungen.') }}</p>
                            <div class="mt-4 h-2.5 rounded-full bg-navy-soft">
                                <div class="h-2.5 rounded-full bg-lime" style="width: {{ round($doneCount / count($checklist) * 100) }}%"></div>
                            </div>
                        </div>
                        <div class="bg-canvas p-[18px]">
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
                <p class="font-semibold">{{ __('„Seeblick ist bereit für den nächsten Gast.“ Das sieht der Vermieter in Klarschiff, sobald alle Punkte erledigt sind.') }}</p>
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

    {{-- Questions: same texts as in the Schema.org data and /llms.txt --}}
    <section class="mx-auto max-w-6xl px-[18px] pt-16 sm:px-8 sm:pt-20" aria-labelledby="fragen-titel">
        <h2 id="fragen-titel" class="font-display text-[28px] font-bold tracking-[-0.02em] sm:text-4xl">{{ __('Häufige Fragen') }}</h2>
        <div class="mt-8 divide-y divide-line rounded-card border border-line bg-surface px-6">
            @foreach ($faq as $item)
                <div class="grid gap-2 py-6 md:grid-cols-[1fr_2fr] md:gap-8">
                    <h3 class="font-display text-[19px] font-bold tracking-[-0.01em] text-balance">{{ $item['question'] }}</h3>
                    <p class="max-w-2xl text-pretty text-muted">{{ $item['answer'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Two ways to use it: on this installation or on a server of your own --}}
    <section id="zwei-wege" class="mx-auto max-w-6xl scroll-mt-6 px-[18px] py-16 sm:px-8 sm:py-20" aria-labelledby="zwei-wege-titel">
        <h2 id="zwei-wege-titel" class="font-display text-[28px] font-bold tracking-[-0.02em] sm:text-4xl">{{ $requestLabel ? __('Zwei Wege zu :app', ['app' => $app]) : __('Offen und portabel') }}</h2>
        <div @class(['mt-8 grid gap-4', 'md:grid-cols-2' => $requestLabel])>
            @if ($requestLabel)
                <div class="on-navy flex flex-col rounded-card bg-navy p-6 text-on-navy sm:p-8">
                    <h3 class="font-display text-[19px] font-bold tracking-[-0.01em]">{{ $requestLabel }}</h3>
                    <p class="mt-2 mb-6 opacity-85">{{ $openRegistration
                        ? __('Trag dich ein und leg mit dem Link aus der E-Mail dein Konto an. Danach fügst du deine Wohnungen und Reinigungskräfte hinzu. Um den Server musst du dich nicht kümmern.')
                        : __('Füll das kurze Formular aus und bestätige deine E-Mail-Adresse. Bei einer Zusage bekommst du einen Link per E-Mail und fügst danach deine Wohnungen und Reinigungskräfte hinzu. Um den Server musst du dich nicht kümmern.') }}</p>
                    <a href="{{ route('invitation.create') }}" class="btn-primary-on-navy mt-auto">{{ $requestLabel }}</a>
                </div>
            @endif
            <div class="card flex flex-col p-6 sm:p-8">
                <h3 class="font-display text-[19px] font-bold tracking-[-0.01em]">{{ __('Selbst hosten') }}</h3>
                <p class="mt-2 mb-6 text-muted">{{ __(':app ist Open Source unter der AGPL-3.0. Mit Docker und Coolify läuft es auf deinem eigenen Server, ohne Lizenzgebühr und mit deinen Daten bei dir.', ['app' => $app]) }}{{ $serverGuideUrl && $installUrl ? ' '.__('Richte zuerst den Server ein, danach :app.', ['app' => $app]) : '' }}</p>
                <div class="mt-auto flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    @if ($serverGuideUrl)
                        <a href="{{ $serverGuideUrl }}" rel="noopener" class="btn-secondary">{{ __('Server einrichten') }}</a>
                    @endif
                    @if ($installUrl)
                        <a href="{{ $installUrl }}" rel="noopener" class="btn-secondary">{{ __(':app installieren', ['app' => $app]) }}</a>
                    @endif
                    @if ($sourceUrl)
                        <a href="{{ $sourceUrl }}" rel="noopener" class="btn-secondary">{{ __('Code auf GitHub') }}</a>
                    @endif
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
