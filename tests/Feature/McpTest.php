<?php

use App\Filament\Resources\McpTokens\Pages\ListMcpTokens;
use App\Mcp\McpAccess;
use App\Mcp\Servers\KlarschiffServer;
use App\Mcp\Tools\AddChecklistItem;
use App\Mcp\Tools\DeleteChecklistItem;
use App\Mcp\Tools\GetChecklist;
use App\Mcp\Tools\ListProperties;
use App\Mcp\Tools\MoveChecklistItem;
use App\Mcp\Tools\ReplaceChecklist;
use App\Mcp\Tools\UpdateChecklistItem;
use App\Models\ActivityLog;
use App\Models\ChecklistItem;
use App\Models\Company;
use App\Models\McpToken;
use App\Models\Property;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ChecklistImporter;
use App\Services\McpTokenService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');

    $this->company = Company::factory()->create(['name' => 'Ferienhof Muster']);
    $this->other = Company::factory()->create();
    $this->admin = User::factory()->for($this->company)->companyAdmin()->create(['name' => 'Erika Mustermann']);
    $this->foreignAdmin = User::factory()->for($this->other)->companyAdmin()->create();
    $this->property = Property::factory()->for($this->company)->create(['name' => 'Seeblick']);
    $this->foreignProperty = Property::factory()->for($this->other)->create(['name' => 'Hafenblick']);

    $this->tokens = app(McpTokenService::class);
    [$this->token, $this->plain] = $this->tokens->create($this->admin, ['name' => 'Claude Desktop']);

    $this->point = fn (Property $property, string $title, array $extra = []) => tap(
        new ChecklistItem(['title' => $title, ...$extra]),
        fn (ChecklistItem $item) => $item->forceFill([
            'company_id' => $property->company_id,
            'property_id' => $property->id,
            'position' => (int) ChecklistItem::query()->where('property_id', $property->id)->max('position') + 1,
        ])->save(),
    );

    // Tool tests run without HTTP; the middleware would set this from the bearer token.
    app(McpAccess::class)->set($this->token->fresh());
    $this->actingAs($this->admin);
});

function rpc(string $method, array $params = [], int $id = 1): array
{
    return ['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => $params];
}

function initialize(): array
{
    return rpc('initialize', [
        'protocolVersion' => '2025-06-18',
        'capabilities' => (object) [],
        'clientInfo' => ['name' => 'test', 'version' => '1.0'],
    ]);
}

// -------------------------------------------------------------------------
// Tokens
// -------------------------------------------------------------------------

it('stores only the hash of a token and shows the plain value once', function () {
    expect($this->plain)->toMatch(McpTokenService::PATTERN)
        ->and($this->token->company_id)->toBe($this->company->id)
        ->and($this->token->user_id)->toBe($this->admin->id)
        ->and(DB::table('mcp_tokens')->where('id', $this->token->id)->value('token_hash'))->toBe(hash('sha256', $this->plain))
        ->and(DB::table('mcp_tokens')->where('token_hash', $this->plain)->exists())->toBeFalse();

    $log = ActivityLog::query()->where('subject_type', $this->token->getMorphClass())->where('event', 'created')->sole();
    expect($log->changes['token_hash'])->toBe('***')
        ->and(json_encode($log->changes))->not->toContain($this->plain);
});

it('lets company admins create tokens only for their own company', function () {
    [$token] = $this->tokens->create($this->admin, ['name' => 'Test', 'company_id' => $this->other->id]);
    expect($token->company_id)->toBe($this->company->id);

    $cleaner = User::factory()->for($this->company)->cleaner()->create();
    expect(fn () => $this->tokens->create($cleaner, ['name' => 'Test']))->toThrow(AuthorizationException::class);
    expect(fn () => $this->tokens->revoke($this->foreignAdmin, $this->token))->toThrow(AuthorizationException::class);
});

it('lets super admins create tokens for a chosen company', function () {
    $super = User::factory()->superAdmin()->create();
    [$token] = $this->tokens->create($super, ['name' => 'Plattform', 'company_id' => $this->other->id]);

    expect($token->company_id)->toBe($this->other->id);
});

it('accepts a token only while it is valid', function () {
    expect($this->tokens->resolve($this->plain)?->is($this->token))->toBeTrue()
        ->and($this->tokens->resolve(null))->toBeNull()
        ->and($this->tokens->resolve('ksmcp_'.str_repeat('0', 64)))->toBeNull()
        ->and($this->tokens->resolve(strtoupper($this->plain)))->toBeNull()
        ->and($this->tokens->resolve($this->plain.'0'))->toBeNull()
        ->and($this->tokens->resolve("' OR '1'='1"))->toBeNull();

    // Creator loses admin rights → token stops working.
    $this->admin->forceFill(['role' => 'cleaner'])->save();
    expect($this->tokens->resolve($this->plain))->toBeNull();
    $this->admin->forceFill(['role' => 'company_admin'])->save();

    $this->admin->forceFill(['is_active' => false])->save();
    expect($this->tokens->resolve($this->plain))->toBeNull();
    $this->admin->forceFill(['is_active' => true])->save();

    $this->company->update(['is_active' => false]);
    expect($this->tokens->resolve($this->plain))->toBeNull();
    $this->company->update(['is_active' => true]);

    $this->tokens->revoke($this->admin, $this->token);
    expect($this->tokens->resolve($this->plain))->toBeNull();
});

// -------------------------------------------------------------------------
// HTTP endpoint
// -------------------------------------------------------------------------

it('rejects requests without a valid bearer token', function (?string $header) {
    $headers = $header === null ? [] : ['Authorization' => $header];

    $this->postJson('/mcp', initialize(), $headers)
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate')
        ->assertJsonMissingPath('result');
})->with([
    'no header' => null,
    'wrong token' => 'Bearer ksmcp_'.str_repeat('a', 64),
    'wrong format' => 'Bearer abc',
    'sql injection' => "Bearer ' OR '1'='1",
    'sql union' => 'Bearer 1\' UNION SELECT NULL--',
    'basic auth' => 'Basic dXNlcjpwYXNz',
]);

it('rejects a revoked token over HTTP', function () {
    $this->tokens->revoke($this->admin, $this->token);

    $this->postJson('/mcp', initialize(), ['Authorization' => 'Bearer '.$this->plain])->assertUnauthorized();
});

it('answers MCP requests with a valid token and notes the use', function () {
    $this->postJson('/mcp', initialize(), ['Authorization' => 'Bearer '.$this->plain])
        ->assertOk()
        ->assertJsonPath('result.serverInfo.name', 'Klarschiff');

    expect($this->token->fresh()->last_used_at)->not->toBeNull();
});

it('changes a checklist end to end over HTTP and logs the token', function () {
    $item = ($this->point)($this->property, 'Bad putzen');
    app()->forgetScopedInstances();
    auth()->logout();

    $this->postJson('/mcp', rpc('tools/call', [
        'name' => 'update_checklist_item',
        'arguments' => ['item_id' => $item->id, 'allows_defect' => true],
    ], 2), ['Authorization' => 'Bearer '.$this->plain])
        ->assertOk()
        ->assertJsonPath('result.isError', false)
        ->assertJsonPath('result.structuredContent.changes.allows_defect.to', true);

    expect($item->fresh()->allows_defect)->toBeTrue();

    $log = ActivityLog::query()->where('subject_type', $item->getMorphClass())->where('event', 'updated')->sole();
    expect($log->user_id)->toBe($this->admin->id)->and($log->description)->toBe('über MCP: Claude Desktop');
});

it('rate limits the MCP endpoint', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->postJson('/mcp', initialize(), ['Authorization' => 'Bearer '.$this->plain])->assertOk();
    }

    $this->postJson('/mcp', initialize(), ['Authorization' => 'Bearer '.$this->plain])->assertTooManyRequests();
});

it('offers only the checklist tools', function () {
    KlarschiffServer::tools()->assertRegistered([
        ListProperties::class, GetChecklist::class, AddChecklistItem::class, UpdateChecklistItem::class,
        MoveChecklistItem::class, DeleteChecklistItem::class, ReplaceChecklist::class,
    ]);

    expect((new ReflectionClass(KlarschiffServer::class))->getProperty('tools')->getDefaultValue())->toHaveCount(7);
});

// -------------------------------------------------------------------------
// Tools
// -------------------------------------------------------------------------

it('lists only the properties of the token company', function () {
    ($this->point)($this->property, 'Bad putzen');

    KlarschiffServer::tool(ListProperties::class)
        ->assertOk()
        ->assertSee('Seeblick')
        ->assertDontSee('Hafenblick')
        ->assertStructuredContentPath('properties.0.checklist_items', 1);
});

it('reads a checklist with flags and as import text', function () {
    ($this->point)($this->property, 'Schlüssel prüfen', ['section' => 'Eingang', 'blocks_following' => true]);
    ($this->point)($this->property, 'Fußleisten', ['section' => 'Eingang', 'repeat_every' => 5, 'allows_defect' => true]);

    $response = KlarschiffServer::tool(GetChecklist::class, ['property_id' => $this->property->id])
        ->assertOk()
        ->assertStructuredContentPath('items.0.blocks_following', true)
        ->assertStructuredContentPath('items.1.repeat_every', 5);

    $response->assertSee('Schlüssel prüfen | zuerst');
    $response->assertSee('Fußleisten | alle 5 | mangel');
});

it('treats properties and points of other companies as unknown', function () {
    $foreign = ($this->point)($this->foreignProperty, 'Fremder Punkt');

    KlarschiffServer::tool(GetChecklist::class, ['property_id' => $this->foreignProperty->id])
        ->assertHasErrors(['Dieses Mietobjekt gibt es nicht.']);
    KlarschiffServer::tool(UpdateChecklistItem::class, ['item_id' => $foreign->id, 'title' => 'Gehackt'])
        ->assertHasErrors(['Diesen Punkt gibt es nicht.']);
    KlarschiffServer::tool(DeleteChecklistItem::class, ['item_id' => $foreign->id])
        ->assertHasErrors();
    KlarschiffServer::tool(ReplaceChecklist::class, ['property_id' => $this->foreignProperty->id, 'text' => 'X', 'dry_run' => false])
        ->assertHasErrors();

    expect($foreign->fresh()->title)->toBe('Fremder Punkt');
});

it('adds a point at a position, with a dry run first', function () {
    ($this->point)($this->property, 'Erster');
    ($this->point)($this->property, 'Zweiter');

    KlarschiffServer::tool(AddChecklistItem::class, [
        'property_id' => $this->property->id, 'title' => 'Fenster lüften', 'position' => 1, 'requires_photo' => true, 'dry_run' => true,
    ])->assertOk()->assertStructuredContentPath('dry_run', true)->assertStructuredContentPath('item.position', 1);

    expect($this->property->checklistItems()->count())->toBe(2);

    KlarschiffServer::tool(AddChecklistItem::class, [
        'property_id' => $this->property->id, 'title' => 'Fenster lüften', 'position' => 1, 'requires_photo' => true,
    ])->assertOk();

    expect($this->property->checklistItems()->pluck('title')->all())->toBe(['Fenster lüften', 'Erster', 'Zweiter'])
        ->and($this->property->checklistItems()->first()->requires_photo)->toBeTrue();
});

it('validates new points', function () {
    KlarschiffServer::tool(AddChecklistItem::class, ['property_id' => $this->property->id, 'title' => ''])->assertHasErrors();
    KlarschiffServer::tool(AddChecklistItem::class, ['property_id' => $this->property->id, 'title' => 'X', 'repeat_every' => 1])->assertHasErrors();
    KlarschiffServer::tool(AddChecklistItem::class, ['property_id' => $this->property->id, 'title' => str_repeat('x', 501)])->assertHasErrors();

    expect($this->property->checklistItems()->count())->toBe(0);
});

it('changes only the given fields of a point and logs the change with the token', function () {
    $item = ($this->point)($this->property, 'Bad putzen', ['hint' => 'Mit Essig', 'requires_photo' => true]);

    KlarschiffServer::tool(UpdateChecklistItem::class, ['item_id' => $item->id, 'repeat_every' => 3, 'allows_defect' => true, 'dry_run' => true])
        ->assertOk()
        ->assertStructuredContentPath('changes.repeat_every.to', 3);
    expect($item->fresh()->repeat_every)->toBeNull();

    KlarschiffServer::tool(UpdateChecklistItem::class, ['item_id' => $item->id, 'repeat_every' => 3, 'allows_defect' => true, 'blocks_following' => true])
        ->assertOk();

    $item->refresh();
    expect($item->repeat_every)->toBe(3)
        ->and($item->allows_defect)->toBeTrue()
        ->and($item->blocks_following)->toBeTrue()
        ->and($item->hint)->toBe('Mit Essig')
        ->and($item->requires_photo)->toBeTrue();

    KlarschiffServer::tool(UpdateChecklistItem::class, ['item_id' => $item->id, 'hint' => null, 'repeat_every' => null])->assertOk();
    expect($item->fresh()->hint)->toBeNull()->and($item->fresh()->repeat_every)->toBeNull();
});

it('notes the token in the activity log', function () {
    $item = ($this->point)($this->property, 'Bad putzen');

    // As the middleware does for a real request.
    Context::addHidden(ActivityLogger::VIA, 'MCP: Claude Desktop');
    KlarschiffServer::tool(UpdateChecklistItem::class, ['item_id' => $item->id, 'title' => 'Bad gründlich putzen'])->assertOk();

    $log = ActivityLog::query()->where('subject_type', $item->getMorphClass())->where('event', 'updated')->sole();
    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->description)->toBe('über MCP: Claude Desktop')
        ->and($log->changes)->toBe(['title' => 'Bad gründlich putzen']);
});

it('moves and deletes points', function () {
    $a = ($this->point)($this->property, 'A');
    ($this->point)($this->property, 'B');
    ($this->point)($this->property, 'C');

    KlarschiffServer::tool(MoveChecklistItem::class, ['item_id' => $a->id, 'position' => 3, 'dry_run' => true])
        ->assertOk()->assertStructuredContentPath('order.2.title', 'A');
    expect($this->property->checklistItems()->pluck('title')->all())->toBe(['A', 'B', 'C']);

    KlarschiffServer::tool(MoveChecklistItem::class, ['item_id' => $a->id, 'position' => 99])->assertOk();
    expect($this->property->checklistItems()->pluck('title')->all())->toBe(['B', 'C', 'A']);

    KlarschiffServer::tool(DeleteChecklistItem::class, ['item_id' => $a->id, 'dry_run' => true])->assertOk();
    expect(ChecklistItem::query()->whereKey($a->id)->exists())->toBeTrue();

    KlarschiffServer::tool(DeleteChecklistItem::class, ['item_id' => $a->id])->assertOk();
    expect($this->property->checklistItems()->pluck('title')->all())->toBe(['B', 'C']);
});

it('replaces the whole list only without dry run', function () {
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    Storage::disk('local')->put('checklists/reference/'.$this->property->id.'/bad.png', $png);
    $bad = ($this->point)($this->property, 'Bad putzen', ['section' => 'Bad']);
    $bad->forceFill(['reference_photo_path' => 'checklists/reference/'.$this->property->id.'/bad.png'])->save();
    ($this->point)($this->property, 'Alter Punkt');

    $text = "# Bad\nBad putzen | foto nötig\nSpiegel | alle 3 | mangel\n# Küche\nKühlschrank | zuerst";

    KlarschiffServer::tool(ReplaceChecklist::class, ['property_id' => $this->property->id, 'text' => $text])
        ->assertOk()
        ->assertStructuredContentPath('dry_run', true)
        ->assertStructuredContentPath('items_after', 3)
        ->assertStructuredContentPath('photos_kept', 1)
        ->assertStructuredContentPath('photos_lost', 0);
    expect($this->property->checklistItems()->count())->toBe(2);

    KlarschiffServer::tool(ReplaceChecklist::class, ['property_id' => $this->property->id, 'text' => $text, 'dry_run' => false])
        ->assertOk()
        ->assertStructuredContentPath('photos_kept', 1);

    $items = $this->property->checklistItems()->get();
    expect($items->pluck('title')->all())->toBe(['Bad putzen', 'Spiegel', 'Kühlschrank'])
        ->and($items[0]->requires_photo)->toBeTrue()
        ->and($items[0]->reference_photo_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists($items[0]->reference_photo_path))->toBeTrue()
        ->and($items[1]->repeat_every)->toBe(3)
        ->and($items[1]->allows_defect)->toBeTrue()
        ->and($items[2]->blocks_following)->toBeTrue();
});

it('round-trips the import text of a checklist', function () {
    ($this->point)($this->property, 'Ohne Abschnitt', ['target_minutes' => 5]);
    ($this->point)($this->property, 'Waschmaschine', ['section' => 'Küche', 'hint' => "Zeile 1\nZeile 2", 'reminder_minutes' => 90, 'reminder_text' => 'Wäsche in den Trockner']);

    $importer = app(ChecklistImporter::class);
    $rows = $importer->parse($importer->format($this->property->checklistItems()->get()), []);

    expect($rows[0])->toMatchArray(['section' => null, 'title' => 'Ohne Abschnitt', 'target_minutes' => 5])
        ->and($rows[1])->toMatchArray(['section' => 'Küche', 'title' => 'Waschmaschine', 'hint' => "Zeile 1\nZeile 2", 'reminder_minutes' => 90, 'reminder_text' => 'Wäsche in den Trockner']);
});

// -------------------------------------------------------------------------
// Admin
// -------------------------------------------------------------------------

it('shows company admins only their own tokens', function () {
    [$foreign] = $this->tokens->create($this->foreignAdmin, ['name' => 'Fremder Zugang']);

    Livewire::test(ListMcpTokens::class)
        ->assertCanSeeTableRecords([$this->token])
        ->assertCanNotSeeTableRecords([$foreign]);
});

it('creates a token in the admin and shows it once', function () {
    Livewire::test(ListMcpTokens::class)
        ->callAction('create', ['name' => 'Claude Handy'])
        ->assertHasNoActionErrors()
        ->assertActionMounted('showToken');

    expect(McpToken::query()->where('name', 'Claude Handy')->sole()->company_id)->toBe($this->company->id);
});

it('revokes a token in the admin', function () {
    Livewire::test(ListMcpTokens::class)
        ->callTableAction('revoke', $this->token);

    expect($this->token->fresh()->isRevoked())->toBeTrue();
});

it('keeps cleaners out of the token admin', function () {
    $this->actingAs(User::factory()->for($this->company)->cleaner()->create());

    $this->get('/admin/mcp-zugaenge')->assertForbidden();
});
