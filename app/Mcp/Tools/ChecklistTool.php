<?php

namespace App\Mcp\Tools;

use App\Mcp\McpAccess;
use App\Models\ChecklistItem;
use App\Models\Property;
use App\Services\ChecklistService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;

/**
 * Shared parts of the checklist tools. Company and actor always come from the
 * token (McpAccess), never from the arguments; ids of other companies are
 * treated as unknown.
 */
abstract class ChecklistTool extends Tool
{
    /** Fields a tool may set. The reference photo stays an admin upload. */
    public const EDITABLE = ['section', 'title', 'hint', 'requires_photo', 'target_minutes', 'repeat_every', 'reminder_minutes', 'reminder_text', 'blocks_following', 'allows_defect'];

    protected function access(): McpAccess
    {
        return app(McpAccess::class);
    }

    protected function service(): ChecklistService
    {
        return app(ChecklistService::class);
    }

    protected function property(Request $request): Property
    {
        $id = $request->validate(['property_id' => ['required', 'integer', 'min:1']])['property_id'];

        return Property::query()
            ->where('company_id', $this->access()->companyId())
            ->whereKey((int) $id)
            ->first() ?? throw ValidationException::withMessages(['property_id' => __('Dieses Mietobjekt gibt es nicht.')]);
    }

    protected function item(Request $request): ChecklistItem
    {
        $id = $request->validate(['item_id' => ['required', 'integer', 'min:1']])['item_id'];

        return ChecklistItem::query()
            ->with('property')
            ->where('company_id', $this->access()->companyId())
            ->whereKey((int) $id)
            ->first() ?? throw ValidationException::withMessages(['item_id' => __('Diesen Punkt gibt es nicht.')]);
    }

    protected function dryRun(Request $request, bool $default = false): bool
    {
        $valid = $request->validate(['dry_run' => ['nullable', 'boolean']]);

        return (bool) ($valid['dry_run'] ?? $default);
    }

    /**
     * The point fields present in the arguments (null clears a field).
     *
     * @return array<string, mixed>
     */
    protected function givenFields(Request $request): array
    {
        $arguments = $request->all();

        return array_intersect_key($arguments, array_flip(self::EDITABLE));
    }

    /**
     * @return array<string, mixed>
     */
    protected function present(ChecklistItem $item): array
    {
        return [
            'id' => $item->id,
            'position' => $item->position,
            'section' => $item->section,
            'title' => $item->title,
            'hint' => $item->hint,
            'requires_photo' => $item->requires_photo,
            'target_minutes' => $item->target_minutes,
            'repeat_every' => $item->repeat_every,
            'reminder_minutes' => $item->reminder_minutes,
            'reminder_text' => $item->reminder_text,
            'blocks_following' => $item->blocks_following,
            'allows_defect' => $item->allows_defect,
            'has_reference_photo' => $item->reference_photo_path !== null,
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function fieldSchema(JsonSchema $schema, bool $titleRequired): array
    {
        $title = $schema->string()->max(500)->description('Text des Punkts, z. B. „Arbeitsflächen abwischen“.');

        return [
            'title' => $titleRequired ? $title->required() : $title,
            'section' => $schema->string()->max(120)->nullable()->description('Abschnitt bzw. Raum, z. B. „Küche“. null = ohne Abschnitt.'),
            'hint' => $schema->string()->max(2000)->nullable()->description('Hinweis für die Reinigungskraft. null = kein Hinweis.'),
            'requires_photo' => $schema->boolean()->description('Fotopflicht: Die Reinigungskraft muss ein Foto machen.'),
            'target_minutes' => $schema->integer()->min(1)->max(ChecklistService::MAX_MINUTES)->nullable()->description('Richtwert in Minuten. null = keiner.'),
            'repeat_every' => $schema->integer()->min(2)->max(ChecklistService::MAX_REPEAT)->nullable()->description('Nur in jeder n-ten Reinigung („alle X Reinigungen“). null = jede Reinigung.'),
            'reminder_minutes' => $schema->integer()->min(1)->max(ChecklistService::MAX_MINUTES)->nullable()->description('Erinnerung so viele Minuten nach dem Abhaken. null = keine.'),
            'reminder_text' => $schema->string()->max(120)->nullable()->description('Text der Erinnerung, z. B. „Wäsche in den Trockner“. Nur mit reminder_minutes.'),
            'blocks_following' => $schema->boolean()->description('Zuerst erledigen: alle späteren Punkte bleiben gesperrt, bis dieser erledigt ist.'),
            'allows_defect' => $schema->boolean()->description('Mangel möglich: Die Reinigungskraft kann an diesem Punkt einen Mangel melden.'),
        ];
    }

    protected function dryRunSchema(JsonSchema $schema, bool $default = false): Type
    {
        return $schema->boolean()->description($default
            ? 'Standard true: nur Vorschau, nichts wird gespeichert. Erst mit false wird gespeichert.'
            : 'true = nur Vorschau, nichts wird gespeichert.');
    }
}
