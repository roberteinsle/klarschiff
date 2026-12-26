{{--
    Flat harbour scene at the bottom of the landing page hero: hills, holiday flats, the boat
    from the logo and the waves. Purely decorative. Colours only from the design tokens. Lime
    keeps its meaning: a lit window is a flat that is ready, the sail is the tick from the logo.
    The last wave has the surface colour, so it runs into the white section below the hero.
--}}
@php
    // One entry per house: left edge, width, eaves height, roof height, [window x, window y, ready].
    $houses = [
        ['x' => 0, 'width' => 92, 'eaves' => 104, 'roof' => 46, 'windows' => [[20, 106, true], [54, 106, true], [20, 140, true], [54, 140, false]]],
        ['x' => 92, 'width' => 76, 'eaves' => 128, 'roof' => 40, 'windows' => [[14, 140, true], [44, 140, false]]],
        ['x' => 168, 'width' => 104, 'eaves' => 84, 'roof' => 54, 'windows' => [[22, 102, true], [62, 102, true], [22, 136, false], [62, 136, true]]],
    ];
@endphp
<div {{ $attributes->class('pointer-events-none absolute inset-x-0 bottom-0 h-56 overflow-hidden lg:h-64') }} aria-hidden="true">
    <svg class="absolute inset-0 size-full" viewBox="0 0 1440 256" preserveAspectRatio="none">
        <path class="fill-navy-soft" d="M0 112C160 60 300 48 470 92s300 70 470 24 330-84 500-28v168H0z"/>
    </svg>

    <div class="absolute inset-x-0 bottom-0 mx-auto h-full max-w-6xl">
        <svg class="absolute bottom-14 overflow-visible left-[18px] h-36 w-auto sm:left-8 lg:h-44" viewBox="0 0 272 200">
            @foreach ($houses as $house)
                <path class="{{ $loop->even ? 'fill-progress-track' : 'fill-surface' }}" d="M{{ $house['x'] }} 216V{{ $house['eaves'] }}l{{ $house['width'] / 2 }} -{{ $house['roof'] }} {{ $house['width'] / 2 }} {{ $house['roof'] }}V216z"/>
                @foreach ($house['windows'] as [$x, $y, $ready])
                    <rect class="{{ $ready ? 'fill-lime' : 'fill-navy-soft' }} stroke-navy" stroke-width="3" x="{{ $house['x'] + $x }}" y="{{ $y }}" width="20" height="22" rx="2"/>
                @endforeach
            @endforeach
        </svg>
    </div>

    <svg class="absolute inset-x-0 bottom-0 h-20 w-full" viewBox="0 0 1440 80" preserveAspectRatio="none">
        <path class="fill-navy-hover" d="M0 18c120-16 240-16 360 0s240 16 360 0 240-16 360 0 240 16 360 0v62H0z"/>
    </svg>

    <div class="absolute inset-x-0 bottom-0 mx-auto h-full max-w-6xl">
        <svg class="absolute right-6 bottom-10 h-24 w-auto sm:right-24 lg:right-auto lg:bottom-11 lg:left-[430px] lg:h-32" viewBox="8 8 48 45">
            <path class="fill-surface" d="M11 40h42l-6.5 10.5a3 3 0 0 1-2.6 1.5H20.1a3 3 0 0 1-2.6-1.5z"/>
            <path class="stroke-lime" d="m19 23.5 8 8L45 13" fill="none" stroke-width="6.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>

    <svg class="absolute inset-x-0 -bottom-px h-10 w-full" viewBox="0 0 1440 40" preserveAspectRatio="none">
        <path class="fill-surface" d="M0 14c180 20 360 20 540 4s360-20 540-4 270 12 360 4v22H0z"/>
    </svg>
</div>
