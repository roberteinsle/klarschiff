<?php

namespace App\Mcp\Tools;

use App\Models\Property;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_properties')]
#[Title('Mietobjekte auflisten')]
#[Description('Listet die Mietobjekte der Firma mit ihrer id und der Zahl der Checklisten-Punkte. Die id brauchen die übrigen Werkzeuge.')]
#[IsReadOnly]
class ListProperties extends ChecklistTool
{
    public function handle(Request $request): ResponseFactory
    {
        $properties = Property::query()
            ->where('company_id', $this->access()->companyId())
            ->withCount('checklistItems')
            ->orderBy('name')
            ->get()
            ->map(fn (Property $property): array => [
                'id' => $property->id,
                'name' => $property->name,
                'city' => $property->city,
                'is_active' => $property->is_active,
                'checklist_items' => $property->checklist_items_count,
            ])
            ->all();

        return Response::structured(['properties' => $properties]);
    }
}
