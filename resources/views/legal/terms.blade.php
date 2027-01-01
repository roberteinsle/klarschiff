{{-- Terms of use template (Markdown). Public only after a platform admin published it
     (admin → Rechtliches). A starting point, no legal advice. --}}
## 1. Anbieter und Geltungsbereich

Diese Bedingungen gelten für die Nutzung der App Klarschiff. Anbieter ist:

{!! $d->lines('operator', 'street', 'postcode_city', 'country') !!}\
E-Mail: {!! $d->email() !!}

Sie richten sich an Vermieter und an die Reinigungskräfte, für die ein Vermieter ein Konto anlegt. Hat ein Vermieter mit uns etwas anderes vereinbart, geht diese Vereinbarung vor.

## 2. Was Klarschiff leistet

Mit Klarschiff planen Vermieter die Reinigung ihrer Ferienwohnungen. Reinigungskräfte übernehmen Schichten, haken Checklisten ab, laden Fotos hoch und melden Mängel. Klarschiff ist ein Werkzeug zur Organisation. Wir führen keine Reinigungen durch und vermitteln keine Arbeit.

Verträge über die Reinigung, etwa zu Bezahlung und Arbeitszeit, bestehen nur zwischen Vermieter und Reinigungskraft.

## 3. Konto und Zugang

@if ($registration === \App\Enums\RegistrationMode::Open)
Vermieter legen ihr Konto selbst an.
@else
Eine freie Registrierung gibt es nicht. Vermieter bekommen ihr Konto auf Einladung oder wir legen es an.
@endif
Konten für Reinigungskräfte legt der Vermieter an. Jede Person nutzt nur ihr eigenes Konto und gibt Anmeldelinks nicht weiter. Bei Verdacht auf Missbrauch informieren Sie uns oder den Vermieter bitte sofort.

## 4. Regeln für die Nutzung

- Laden Sie nur Inhalte hoch, die Sie verwenden dürfen und die für die Reinigung nötig sind.
- Fotografieren Sie die Wohnung, keine Personen und keine persönlichen Unterlagen von Gästen.
- Versuchen Sie nicht, auf Daten anderer zuzugreifen oder den Betrieb zu stören.

Bei Verstößen können wir ein Konto sperren. Der Vermieter ist dafür verantwortlich, dass er die Daten seiner Reinigungskräfte in Klarschiff verarbeiten darf.

## 5. Kosten

Für Reinigungskräfte ist die Nutzung kostenlos. Was ein Vermieter bezahlt, regelt eine eigene Vereinbarung. In der App werden keine Käufe oder Abonnements abgeschlossen.

## 6. Verfügbarkeit

Wir bemühen uns um einen zuverlässigen Betrieb, können aber keine ununterbrochene Verfügbarkeit zusagen. Wartung, Störungen oder Ausfälle bei Dienstleistern können die Nutzung zeitweise einschränken.

## 7. Haftung

Wir haften unbeschränkt bei Vorsatz und grober Fahrlässigkeit, bei Verletzung von Leben, Körper oder Gesundheit und nach dem Produkthaftungsgesetz. Bei einfacher Fahrlässigkeit haften wir nur, wenn eine wesentliche Vertragspflicht verletzt wird, und nur für den vorhersehbaren, vertragstypischen Schaden. Im Übrigen ist die Haftung bei einfacher Fahrlässigkeit ausgeschlossen.

## 8. Ende der Nutzung

Sie können die Löschung Ihres Kontos jederzeit in der App unter „Konto löschen“ anfragen. Was dabei gelöscht wird, steht in der [Datenschutzerklärung]({{ route('legal.privacy') }}).

## 9. Änderungen und Recht

Ändern wir diese Bedingungen wesentlich, informieren wir Sie vorher in der App oder per E-Mail. Es gilt deutsches Recht. Zwingende Rechte von Verbrauchern bleiben unberührt.

@if ($d->has('terms_extra'))
{!! $d->markdown('terms_extra') !!}

@endif
@if ($date)
Stand: {{ $date }}
@endif
