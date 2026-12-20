<?php

namespace App\Mcp\Tools;

use App\Services\ChecklistImporter;
use App\Services\ChecklistService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('replace_checklist')]
#[Title('Ganze Checkliste ersetzen')]
#[Description(<<<'TEXT'
Ersetzt die ganze Checkliste eines Mietobjekts, wie der Import im Admin. Standard ist dry_run=true (nur Vorschau); gespeichert wird erst mit dry_run=false.
Format, ein Punkt je Zeile:
  # Küche                                   beginnt einen Abschnitt
  Arbeitsflächen abwischen                  ein Punkt
  Besteck einräumen | Wie auf dem Foto      mit Hinweis
  Bad fotografieren | foto nötig            Fotopflicht
  Böden wischen | 15 min                    Richtzeit
  Fußleisten abstauben | alle 5             nur jede 5. Reinigung
  Waschmaschine starten | erinnerung 90 min: Wäsche in den Trockner
  Schlüssel prüfen | zuerst                 spätere Punkte gesperrt, bis erledigt
  Ladekabel vorhanden | mangel              Mangel melden möglich
  // Kommentar                              wird ignoriert
Fotos lassen sich so nicht hochladen. Ein Punkt mit gleichem Abschnitt und Text wie vorher behält sein Referenzfoto. get_checklist liefert die aktuelle Liste in diesem Format.
TEXT)]
#[IsDestructive]
class ReplaceChecklist extends ChecklistTool
{
    public function handle(Request $request, ChecklistImporter $importer): ResponseFactory
    {
        $property = $this->property($request);
        $text = $request->validate(['text' => ['required', 'string', 'max:200000']])['text'];
        $rows = $importer->parse($text, []);

        foreach ($rows as $i => $row) {
            $this->service()->validate(Arr::except($row, ['photo']), __('Punkt :n: ', ['n' => $i + 1]));
        }

        $photos = $this->service()->photosByKey($property);
        $matched = array_intersect_key($photos, array_flip(array_map(fn (array $row): string => ChecklistService::matchKey($row['section'], $row['title']), $rows)));
        $sections = array_count_values(array_map(fn (array $row): string => $row['section'] ?? __('(ohne Abschnitt)'), $rows));

        $summary = [
            'property' => ['id' => $property->id, 'name' => $property->name],
            'items_before' => $property->checklistItems()->count(),
            'items_after' => count($rows),
            'sections' => $sections,
            'photos_kept' => count($matched),
            'photos_lost' => count($photos) - count($matched),
        ];

        if ($this->dryRun($request, true)) {
            return Response::structured([
                'dry_run' => true,
                'message' => __('Vorschau: Die Checkliste von :property hätte danach :count Punkte (vorher :before). Nichts gespeichert; zum Speichern dry_run=false.', [
                    'property' => $property->name,
                    'count' => count($rows),
                    'before' => $summary['items_before'],
                ]),
                ...$summary,
                'items' => array_map(fn (array $row): array => Arr::except($row, ['photo']), $rows),
            ]);
        }

        $result = $this->service()->replace($this->access()->actor(), $property, $rows);

        return Response::structured([
            'dry_run' => false,
            'message' => __('Die Checkliste von :property ist ersetzt: :count Punkte.', ['property' => $property->name, 'count' => $result['items']]),
            ...$summary,
            'photos_kept' => $result['photos_kept'],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'property_id' => $schema->integer()->required()->description('id aus list_properties.'),
            'text' => $schema->string()->required()->description('Die neue Checkliste im Importformat (siehe Beschreibung).'),
            'dry_run' => $this->dryRunSchema($schema, true),
        ];
    }
}
