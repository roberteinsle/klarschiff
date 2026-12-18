{{-- Imprint template (Markdown), from EinsleCMS. Values from $d->get() are escaped for Markdown. --}}
@if ($d->has('imprint_intro'))
{!! $d->markdown('imprint_intro') !!}

@endif
## Angaben gemäß § 5 DDG

{!! $d->lines('operator', 'street', 'postcode_city', 'country') !!}

@if ($d->has('representative'))
**Vertreten durch:** {!! $d->get('representative') !!}

@endif
## Kontakt

@if ($d->has('phone'))
Telefon: {!! $d->phone() !!}\
@endif
E-Mail: {!! $d->email() !!}

@if ($d->has('register_court') || $d->has('register_number'))
## Registereintrag

Registergericht: {!! $d->get('register_court') !!}\
Registernummer: {!! $d->get('register_number') !!}

@endif
@if ($d->has('vat_id'))
## Umsatzsteuer-ID

Umsatzsteuer-Identifikationsnummer gemäß § 27a Umsatzsteuergesetz: {!! $d->get('vat_id') !!}

@endif
@if ($d->has('supervisory'))
## Aufsichtsbehörde

{!! $d->get('supervisory') !!}

@endif
@if ($d->has('profession'))
## Berufsrechtliche Angaben

{!! $d->get('profession') !!}

@endif
## Verantwortlich für den Inhalt nach § 18 Abs. 2 MStV

{!! $d->has('responsible') ? $d->get('responsible') : $d->lines('operator', 'street', 'postcode_city') !!}

## Verbraucherstreitbeilegung

@if ($d->bool('dispute_participation') && $d->has('dispute_body'))
Wir nehmen an Streitbeilegungsverfahren vor folgender Verbraucherschlichtungsstelle teil:

{!! $d->get('dispute_body') !!}
@else
Wir sind nicht bereit oder verpflichtet, an Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle teilzunehmen.
@endif
@if ($d->has('imprint_extra'))

{!! $d->markdown('imprint_extra') !!}
@endif
