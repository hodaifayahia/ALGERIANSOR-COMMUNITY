<?php

namespace App\Filament\Admin\Resources\PublicPages\RelationManagers;

use App\Enums\Locale;
use App\Enums\SectionType;
use App\Filament\Admin\Resources\PublicPages\Pages\PreviewPublicPage;
use App\Filament\Admin\Resources\PublicPages\PublicPageResource;
use App\Filament\Admin\Resources\PublicPages\Schemas\PublicPageForm;
use App\Filament\Admin\Resources\PublicPages\Sections\GenericSectionForm;
use App\Filament\Admin\Resources\PublicPages\Sections\SectionForm;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Support\PublicSite\ContentVersion;
use App\Support\PublicSite\Sections\SectionRegistry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * The sections of a public page (contract §3.1, §9.2): the section builder.
 *
 * - Reorder by drag and drop (Filament's `reorderTable`) or with the visible Move up / Move down buttons (the WCAG
 *   2.5.7 single-pointer alternative; they call `reorderTable` too). `reorderTable` writes `sort_order` with one query
 *   (no model events), so `afterReordering` renormalises in a transaction (pinned types → 0, the others → 1..n in the
 *   submitted order: a crafted call can never move the hero), sets `updated_by`, bumps ContentVersion and writes one
 *   `reordered` activity entry (log `website`, subject the page).
 * - Show/hide with a toggle (disabled for pinned types), edit in a slide-over (generic fields, eyebrow, then the
 *   type's own form), add a section of an allowed type not yet on the page (repeatable types always), delete (never
 *   a pinned section). Every action is authorized by PageSectionPolicy.
 */
class SectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sections';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedQueueList;

    /**
     * addableTypes() of the current request (null until computed).
     *
     * @var array<string, string>|null
     */
    protected ?array $cachedAddableTypes = null;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('pages.sections.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(fn (?Model $record): array => self::formComponents($record instanceof PageSection ? $record : null));
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('pages.sections.model'))
            ->pluralModelLabel(__('pages.sections.plural'))
            ->recordTitle(fn (PageSection $record): string => (string) $record->type->getLabel())
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->reorder()->orderBy('sort_order')->orderBy('id'))
            ->paginated(false)
            ->reorderable('sort_order')
            ->authorizeReorder(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
            ->afterReordering(fn (array $order) => $this->renormalise($order))
            ->columns([
                TextColumn::make('type')
                    ->label(__('pages.sections.columns.type'))
                    ->formatStateUsing(fn (PageSection $record): string => (string) $record->type->getLabel())
                    ->description(fn (PageSection $record): string => (string) __('website.hints.'.$record->type->value))
                    ->badge(fn (PageSection $record): bool => $record->type->isPinned())
                    ->weight(FontWeight::Medium)
                    ->wrap(),
                TextColumn::make('heading')
                    ->label(__('pages.sections.columns.heading'))
                    ->placeholder(__('pages.sections.columns.no_heading'))
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('anchor')
                    ->label(__('pages.sections.columns.anchor'))
                    ->prefix('#')
                    ->fontFamily('mono')
                    ->toggleable(),
                ToggleColumn::make('is_visible')
                    ->label(__('pages.sections.columns.visible'))
                    ->disabled(fn (PageSection $record): bool => ! Gate::allows('toggleVisibility', $record)),
            ])
            ->headerActions([
                $this->addSectionAction(),
                Action::make('preview')
                    ->label(__('pages.resource.actions.preview'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
                    ->url(fn (): string => PublicPageResource::getUrl('preview', ['record' => $this->getOwnerRecord()])),
            ])
            ->recordActions([
                $this->moveAction('moveUp', -1),
                $this->moveAction('moveDown', 1),
                Action::make('previewSection')
                    ->label(__('pages.sections.actions.preview'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->iconButton()
                    ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
                    ->url(fn (PageSection $record): string => PreviewPublicPage::signedUrl($this->ownerPage(), Locale::default())
                        .($record->anchor !== null ? '#'.$record->anchor : ''), shouldOpenInNewTab: true),
                EditAction::make()
                    ->slideOver()
                    ->modalWidth(Width::FourExtraLarge)
                    ->mutateDataUsing(fn (array $data, PageSection $record): array => self::mergeSectionData($data, $record)),
                DeleteAction::make()
                    ->after(function (): void {
                        $this->cachedAddableTypes = null;
                    }),
            ]);
    }

    /**
     * Fields of the edit slide-over: the generic fields, then the type's own form (when its owner added one). The
     * eyebrow (`content.eyebrow`, a CMS key of every type) is added to the generic fields when the type form does
     * not edit it itself.
     *
     * @return list<Section>
     */
    public static function formComponents(?PageSection $record): array
    {
        $formClass = $record !== null ? app(SectionRegistry::class)->formFor($record->type) : GenericSectionForm::class;
        $typeComponents = $formClass !== GenericSectionForm::class ? $formClass::components() : [];

        $generic = GenericSectionForm::components();

        if (! self::definesPath($typeComponents, 'content.eyebrow')) {
            array_unshift($generic, SectionForm::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false));
        }

        $components = [
            Section::make(__('pages.sections.form.general'))
                ->key('general', isInheritable: false)
                ->schema($generic),
        ];

        if ($record !== null && $typeComponents !== []) {
            $components[] = Section::make(__('pages.sections.form.content', ['type' => $record->type->getLabel()]))
                ->key('content', isInheritable: false)
                ->schema($typeComponents);
        }

        return $components;
    }

    /**
     * Whether a field of the components (searched recursively) has the state path or one under it.
     *
     * @param  array<mixed>  $components
     */
    public static function definesPath(array $components, string $path): bool
    {
        foreach ($components as $component) {
            if ($component instanceof Field) {
                $name = $component->getName();

                if ($name === $path || str_starts_with($name, $path.'.')) {
                    return true;
                }

                continue;
            }

            if ($component instanceof Component) {
                $children = $component->getDefaultChildComponents();

                if (is_array($children) && self::definesPath($children, $path)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The submitted values merged into the stored ones: `content` and `options` keep the keys the form does not edit
     * (top-level replace), blank translations are dropped, `updated_by` records the editor.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function mergeSectionData(array $data, PageSection $record): array
    {
        foreach (['heading', 'intro', 'seo_summary'] as $attribute) {
            if (array_key_exists($attribute, $data)) {
                $data[$attribute] = PublicPageForm::translations($data[$attribute]);
            }
        }

        foreach (['content', 'options'] as $attribute) {
            if (array_key_exists($attribute, $data)) {
                $submitted = is_array($data[$attribute]) ? $data[$attribute] : [];
                $merged = array_replace($record->{$attribute} ?? [], $submitted);
                $data[$attribute] = $merged === [] ? null : $merged;
            }
        }

        unset($data['type'], $data['public_page_id'], $data['sort_order']);
        $data['updated_by'] = Auth::id();

        return $data;
    }

    /**
     * Pinned sections back to 0, the others to 1..n in the submitted order (sections missing from the order keep
     * their relative order after it), then one cache bump and one activity entry.
     *
     * @param  array<int|string>  $order
     */
    public function renormalise(array $order): void
    {
        $page = $this->ownerPage();
        $userId = Auth::id();

        $final = DB::transaction(function () use ($page, $order, $userId): array {
            /** @var Collection<int, PageSection> $sections */
            $sections = PageSection::query()
                ->where('public_page_id', $page->getKey())
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $byKey = $sections->keyBy(fn (PageSection $section): string => (string) $section->getKey());
            $submitted = array_values(array_unique(array_map('strval', $order)));
            $ordered = [];

            foreach ($submitted as $key) {
                if ($byKey->has($key)) {
                    $ordered[] = $byKey->get($key);
                }
            }

            foreach ($sections as $section) {
                if (! in_array((string) $section->getKey(), $submitted, true)) {
                    $ordered[] = $section;
                }
            }

            usort($ordered, fn (PageSection $a, PageSection $b): int => (int) $b->type->isPinned() <=> (int) $a->type->isPinned());

            $position = 0;
            $uuids = [];

            foreach ($ordered as $section) {
                $sortOrder = $section->type->isPinned() ? 0 : ++$position;

                PageSection::query()->whereKey($section->getKey())->update([
                    'sort_order' => $sortOrder,
                    'updated_by' => $userId,
                ]);

                $uuids[] = $section->uuid;
            }

            PublicPage::query()->whereKey($page->getKey())->update(['updated_by' => $userId]);

            return $uuids;
        });

        ContentVersion::bump();

        activity(PublicPage::ACTIVITY_LOG)
            ->performedOn($page)
            ->causedBy(Auth::user())
            ->event('reordered')
            ->withProperties(['page' => $page->uuid, 'order' => $final])
            ->log('reordered');

        $this->flushCachedTableRecords();
    }

    /**
     * Header action "Add section": a type allowed on the page and not present yet (repeatable types always), created
     * visible at the end with its next free anchor and seeded empty behaviour.
     */
    protected function addSectionAction(): Action
    {
        return Action::make('addSection')
            ->label(__('pages.sections.actions.add'))
            ->icon(Heroicon::OutlinedPlus)
            ->authorize(fn (): bool => $this->addableTypes() !== [])
            ->modalHeading(__('pages.sections.actions.add'))
            ->modalSubmitActionLabel(__('pages.sections.actions.add_submit'))
            ->schema([
                Select::make('type')
                    ->label(__('pages.sections.fields.type'))
                    ->options(fn (): array => $this->addableTypes())
                    ->in(fn (): array => array_keys($this->addableTypes()))
                    ->required()
                    ->native(false)
                    ->helperText(__('pages.sections.hints.type')),
            ])
            ->action(function (array $data): void {
                $type = SectionType::from((string) $data['type']);
                $page = $this->ownerPage();

                Gate::authorize('createOfType', [PageSection::class, $page, $type]);

                PageSection::query()->create([
                    'public_page_id' => $page->getKey(),
                    'type' => $type,
                    'anchor' => self::nextFreeAnchor($page, $type),
                    'sort_order' => $type->isPinned() ? 0 : ((int) $page->sections()->max('sort_order')) + 1,
                    'is_visible' => true,
                    'empty_behaviour' => $type->defaultEmptyBehaviour(),
                    'updated_by' => Auth::id(),
                ]);

                $this->cachedAddableTypes = null;

                Notification::make()
                    ->title(__('pages.sections.notifications.added', ['type' => $type->getLabel()]))
                    ->success()
                    ->send();
            });
    }

    /**
     * Allowed types the user may add to this page, as select options (value => label + description): the rule of
     * PageSectionPolicy::createOfType (create permission, type allowed on the page, repeatable or not on it yet)
     * evaluated with one query for the whole list instead of one per type. Memoised for the request (Livewire
     * keeps no protected property between requests) and reset when a section is added or deleted; adding still
     * authorizes createOfType for the chosen type.
     *
     * @return array<string, string>
     */
    public function addableTypes(): array
    {
        if ($this->cachedAddableTypes !== null) {
            return $this->cachedAddableTypes;
        }

        $page = $this->ownerPage();
        $options = [];

        if (Gate::allows('create', PageSection::class)) {
            $present = $page->sections()->pluck('type')
                ->map(fn (mixed $type): string => $type instanceof SectionType ? $type->value : (string) $type)
                ->all();

            foreach (SectionType::cases() as $type) {
                if ($type->isAllowedOn($page->key) && ($type->isRepeatable() || ! in_array($type->value, $present, true))) {
                    $options[$type->value] = $type->getLabel().' — '.__('website.types.'.$type->value);
                }
            }
        }

        return $this->cachedAddableTypes = $options;
    }

    /**
     * The type's default anchor, or the first free `<anchor>-2`, `<anchor>-3`… on the page.
     */
    public static function nextFreeAnchor(PublicPage $page, SectionType $type): string
    {
        $taken = PageSection::query()->where('public_page_id', $page->getKey())->pluck('anchor')->filter()->all();
        $base = $type->defaultAnchor();

        if (! in_array($base, $taken, true)) {
            return $base;
        }

        $suffix = 2;

        while (in_array("{$base}-{$suffix}", $taken, true)) {
            $suffix++;
        }

        return "{$base}-{$suffix}";
    }

    /**
     * Move up / Move down: swap with the neighbour (pinned sections never move and are never swapped), then the same
     * `reorderTable` path as dragging.
     */
    protected function moveAction(string $name, int $direction): Action
    {
        return Action::make($name)
            ->label(__('pages.sections.actions.'.($direction < 0 ? 'move_up' : 'move_down')))
            ->icon($direction < 0 ? Heroicon::OutlinedArrowUp : Heroicon::OutlinedArrowDown)
            ->iconButton()
            ->color('gray')
            ->authorize(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
            ->visible(fn (PageSection $record): bool => $this->movedOrder($record, $direction) !== null)
            ->action(function (PageSection $record) use ($direction): void {
                $order = $this->movedOrder($record, $direction);

                if ($order !== null) {
                    $this->reorderTable($order);
                }
            });
    }

    /**
     * The section keys in display order with the record swapped with its movable neighbour, or null when it cannot
     * move that way (pinned, or at an end).
     *
     * @return list<string>|null
     */
    public function movedOrder(PageSection $record, int $direction): ?array
    {
        if ($record->type->isPinned()) {
            return null;
        }

        $keys = $this->movableSectionKeys();
        $index = array_search((string) $record->getKey(), $keys, true);
        $target = $index === false ? null : $index + $direction;

        if ($target === null || $target < 0 || $target >= count($keys)) {
            return null;
        }

        [$keys[$index], $keys[$target]] = [$keys[$target], $keys[$index]];

        return $keys;
    }

    /**
     * Keys of the sections that can move (every type but the pinned ones), in display order. Read from the table's
     * records, which Filament loads once per request (one query for every row's Move up / Move down) and reloads
     * after each reorder (`reorderTable`, renormalise()).
     *
     * @return list<string>
     */
    protected function movableSectionKeys(): array
    {
        /** @var list<string> $keys */
        $keys = collect($this->getTableRecords()->all())
            ->filter(fn (mixed $section): bool => $section instanceof PageSection && ! $section->type->isPinned())
            ->map(fn (PageSection $section): string => (string) $section->getKey())
            ->values()
            ->all();

        return $keys;
    }

    protected function ownerPage(): PublicPage
    {
        /** @var PublicPage $page */
        $page = $this->getOwnerRecord();

        return $page;
    }
}
