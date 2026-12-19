<?php

namespace App\Filament\Resources\Properties\RelationManagers;

use App\Filament\Concerns\ResolvesActor;
use App\Filament\Tables\MobileSummary;
use App\Models\ChecklistItem;
use App\Models\Property;
use App\Services\ChecklistImporter;
use App\Services\ChecklistService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The checklist template of a property: points in working order, optionally
 * with a reference photo and "Foto nötig".
 */
class ChecklistItemsRelationManager extends RelationManager
{
    use ResolvesActor;

    protected static string $relationship = 'checklistItems';

    protected static ?string $title = 'Checkliste';

    protected static ?string $modelLabel = 'Punkt';

    protected static ?string $pluralModelLabel = 'Punkte';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('section')
                ->label(__('Abschnitt'))
                ->placeholder(__('z. B. Küche, Bad, Schlafzimmer'))
                ->datalist(fn (): array => $this->sections())
                ->maxLength(120),
            TextInput::make('title')
                ->label(__('Punkt'))
                ->required()
                ->maxLength(500),
            Textarea::make('hint')
                ->label(__('Hinweis'))
                ->placeholder(__('z. B. Soll: 5 Stück, gemäß Foto einräumen'))
                ->maxLength(2000)
                ->rows(2)
                ->columnSpanFull(),
            FileUpload::make('reference_photo_path')
                ->label(__('Referenzfoto'))
                ->helperText(__('Zeigt, wie es nachher aussehen soll.'))
                ->image()
                ->disk(config('klarschiff.checklists.disk'))
                ->directory(fn (): string => config('klarschiff.checklists.reference_directory').'/'.$this->getOwnerRecord()->getKey())
                ->visibility('private')
                ->acceptedFileTypes(ChecklistService::IMAGE_MIMES)
                ->maxSize((int) config('klarschiff.checklists.max_kb')),
            Toggle::make('requires_photo')
                ->label(__('Foto nötig'))
                ->helperText(__('Die Reinigungskraft macht beim Abhaken ein Foto.')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('position')
            ->reorderable('position')
            ->paginated(false)
            ->emptyStateHeading(__('Noch keine Checkliste'))
            ->emptyStateDescription(__('Lege Punkte an, übernimm die Liste eines anderen Mietobjekts oder importiere eine Datei.'))
            ->columns([
                MobileSummary::make(
                    __('Punkt'),
                    fn (ChecklistItem $record): string => $record->position.'. '.$record->title,
                    fn (ChecklistItem $record): array => [
                        $record->section,
                        $record->hint,
                        $record->reference_photo_path ? __('mit Referenzfoto') : null,
                        $record->requires_photo ? __('Foto nötig') : null,
                    ],
                ),
                TextColumn::make('position')->label('#')->width('3rem')->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('section')->label(__('Abschnitt'))->placeholder('–')->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('title')->label(__('Punkt'))->wrap()
                    ->description(fn (ChecklistItem $record): ?string => $record->hint)
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                ImageColumn::make('reference_photo_path')
                    ->label(__('Foto'))
                    ->state(fn (ChecklistItem $record): ?string => $record->reference_photo_path ? route('checklist-items.photo', $record) : null)
                    ->imageHeight(40)
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                IconColumn::make('requires_photo')->label(__('Foto nötig'))->boolean()->visibleFrom(MobileSummary::BREAKPOINT),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('Punkt anlegen'))
                    ->using(fn (array $data): ChecklistItem => app(ChecklistService::class)->create(static::actor(), $this->property(), $data)),
                $this->copyAction(),
                $this->importAction(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->using(fn (ChecklistItem $record, array $data): ChecklistItem => app(ChecklistService::class)->update(static::actor(), $record, $data)),
                    DeleteAction::make()
                        ->using(function (ChecklistItem $record): bool {
                            app(ChecklistService::class)->delete(static::actor(), $record);

                            return true;
                        }),
                ]),
            ]);
    }

    private function copyAction(): Action
    {
        return Action::make('copy')
            ->label(__('Von Mietobjekt übernehmen'))
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->color('gray')
            ->visible(fn (): bool => static::actor()->can('update', $this->property()))
            ->modalHeading(__('Checkliste übernehmen'))
            ->modalDescription(__('Kopiert alle Punkte samt Fotos. Danach kannst du sie hier anpassen.'))
            ->schema([
                Select::make('source_id')
                    ->label(__('Von'))
                    ->options(fn () => Property::query()
                        ->where('company_id', $this->property()->company_id)
                        ->whereKeyNot($this->property()->getKey())
                        ->whereHas('checklistItems')
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->required(),
                Toggle::make('replace')->label(__('Bisherige Punkte ersetzen')),
            ])
            ->action(function (array $data): void {
                $source = Property::query()->where('company_id', $this->property()->company_id)->findOrFail((int) $data['source_id']);
                $count = app(ChecklistService::class)->copyFrom(static::actor(), $this->property(), $source, (bool) ($data['replace'] ?? false));
                Notification::make()->title(__(':count Punkte übernommen', ['count' => $count]))->success()->send();
            });
    }

    private function importAction(): Action
    {
        return Action::make('import')
            ->label(__('Importieren'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->visible(fn (): bool => static::actor()->can('update', $this->property()))
            ->modalHeading(__('Checkliste importieren'))
            ->modalDescription(new HtmlString(e(__('Textdatei mit einem Punkt je Zeile, „# Abschnitt“ für Überschriften. Fotos: als ZIP mit Textdatei und Bildern, im Punkt „| foto: datei.jpg“. Details im Handbuch.'))))
            ->schema([
                FileUpload::make('file')
                    ->label(__('Datei (.txt oder .zip)'))
                    ->storeFiles(false)
                    ->acceptedFileTypes(['text/plain', 'text/markdown', 'application/zip', 'application/x-zip-compressed'])
                    ->maxSize((int) config('klarschiff.checklists.import_max_kb'))
                    ->required(),
                Toggle::make('replace')->label(__('Bisherige Punkte ersetzen')),
            ])
            ->action(function (array $data): void {
                $file = $data['file'];

                if (! $file instanceof TemporaryUploadedFile) {
                    throw ValidationException::withMessages(['file' => __('Bitte wähle eine Datei.')]);
                }

                try {
                    $rows = app(ChecklistImporter::class)->fromFile($file->getRealPath(), $file->getClientOriginalName());
                    $count = app(ChecklistService::class)->import(static::actor(), $this->property(), $rows, (bool) ($data['replace'] ?? false));
                } catch (ValidationException $e) {
                    Notification::make()->title(__('Import fehlgeschlagen'))->body(collect($e->errors())->flatten()->first())->danger()->send();

                    return;
                } finally {
                    $file->delete();
                }

                Notification::make()->title(__(':count Punkte importiert', ['count' => $count]))->success()->send();
            });
    }

    /**
     * @return array<int, string>
     */
    private function sections(): array
    {
        return $this->property()->checklistItems()->reorder()->whereNotNull('section')->distinct()->orderBy('section')->pluck('section')->all();
    }

    private function property(): Property
    {
        /** @var Property $property */
        $property = $this->getOwnerRecord();

        return $property;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return static::actor()->can('update', $ownerRecord);
    }
}
