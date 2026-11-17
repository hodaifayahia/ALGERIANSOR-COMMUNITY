<?php

namespace App\Filament\Admin\Resources\Agreements\Schemas;

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use App\Filament\Admin\Resources\Support\Translations;
use App\Filament\Support\TranslatableFieldset;
use App\Models\Agreement;
use App\Models\Institution;
use App\Models\Organization;
use App\Support\Institutions\CurrentInstitution;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * The agreement form (Phase 8 contract §3, §8.2): translatable title and objectives (one tab per language), partner
 * organisation and linked institution, type, status, reference and dates, parties, commitments and signatories
 * (the Phase 3 `agreement_*` shapes), internal responsible persons and the signed PDF on the private disk. Signing
 * details (signing date, start date, at least one signatory) are required while the status is signed or active.
 */
class AgreementForm
{
    /**
     * Commitment and signatory parties of the ASR agreement (stored keys, as the Phase 3 settings).
     *
     * @var list<string>
     */
    public const array PARTIES = ['university', 'algeriansor'];

    public static function configure(Schema $schema): Schema
    {
        $signing = fn (Get $get): bool => self::requiresSigningDetails($get('status'));

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('agreements.sections.details'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('status')
                            ->label(__('agreements.fields.status'))
                            ->options(AgreementStatus::class)
                            ->default(AgreementStatus::Proposed->value)
                            ->required()
                            ->live()
                            ->native(false),
                        Select::make('type')
                            ->label(__('agreements.fields.type'))
                            ->options(AgreementType::class)
                            ->native(false),
                        Select::make('organization_id')
                            ->label(__('agreements.fields.organization'))
                            ->options(fn (): array => self::organizationOptions())
                            ->in(fn (): array => array_keys(self::organizationOptions()))
                            ->searchable(),
                        Select::make('institution_id')
                            ->label(__('agreements.fields.institution'))
                            ->helperText(__('agreements.helpers.institution'))
                            ->options(fn (): array => self::institutionOptions())
                            ->in(fn (): array => array_keys(self::institutionOptions()))
                            ->searchable(),
                        TextInput::make('reference')
                            ->label(__('agreements.fields.reference'))
                            ->maxLength(100)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        DatePicker::make('signed_at')
                            ->label(__('agreements.fields.signed_at'))
                            ->required($signing),
                        DatePicker::make('start_date')
                            ->label(__('agreements.fields.start_date'))
                            ->required($signing),
                        DatePicker::make('end_date')
                            ->label(__('agreements.fields.end_date'))
                            ->afterOrEqual('start_date'),
                    ]),
                Section::make(__('agreements.sections.texts'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        Translations::form(fn (string $locale, bool $isRequired): array => [
                            TextInput::make('title')
                                ->label(__('agreements.fields.title'))
                                ->required($isRequired)
                                ->maxLength(200),
                            Textarea::make('objectives')
                                ->label(__('agreements.fields.objectives'))
                                ->rows(4)
                                ->maxLength(1000),
                        ]),
                    ]),
                Section::make(__('agreements.sections.parties'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->collapsible()
                    ->schema([
                        self::repeater('parties', [
                            TranslatableFieldset::make('name', __('agreements.fields.party_name'), 200),
                            TranslatableFieldset::make('represented_by', __('agreements.fields.represented_by'), 300, required: false),
                        ], max: 6),
                        self::repeater('commitments', [
                            self::partySelect(),
                            TranslatableFieldset::make('text', __('agreements.fields.commitment_text'), 400, multiline: true),
                            TextInput::make('progress')
                                ->label(__('agreements.fields.progress'))
                                ->integer()
                                ->minValue(0)
                                ->maxValue(100)
                                ->suffix('%')
                                ->default(0),
                        ], max: 12),
                        self::repeater('signatories', [
                            self::partySelect(),
                            TextInput::make('name')
                                ->label(__('agreements.fields.signatory_name'))
                                ->required()
                                ->maxLength(150),
                            TranslatableFieldset::make('title', __('agreements.fields.signatory_title'), 200, required: false),
                        ], max: 6)
                            ->required($signing)
                            ->helperText(__('agreements.helpers.signing')),
                    ]),
                Section::make(__('agreements.sections.internal'))
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->schema([
                        Textarea::make('responsible_persons')
                            ->label(__('agreements.fields.responsible_persons'))
                            ->helperText(__('agreements.helpers.responsible_persons'))
                            ->rows(2)
                            ->maxLength(255),
                        SpatieMediaLibraryFileUpload::make('signed_document')
                            ->label(__('agreements.fields.document'))
                            ->helperText(__('agreements.helpers.document', [
                                'size' => (string) round(self::documentMaxKilobytes() / 1024, 1),
                            ]))
                            ->collection(Agreement::DOCUMENT_COLLECTION)
                            ->disk('local')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(self::documentMaxKilobytes())
                            ->downloadable(false)
                            ->openable(false),
                    ]),
            ]);
    }

    /**
     * Typed repeater items (parties limited to PARTIES, progress 0-100, blank texts as null) before a save.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        $party = fn (mixed $value): ?string => in_array($value, self::PARTIES, true) ? $value : null;
        $items = fn (string $key): array => array_values(array_filter(is_array($data[$key] ?? null) ? $data[$key] : [], is_array(...)));

        $data['commitments'] = array_map(fn (array $item): array => [
            'party' => $party($item['party'] ?? null),
            'text' => $item['text'] ?? null,
            'progress' => max(0, min(100, (int) ($item['progress'] ?? 0))),
        ], $items('commitments'));

        $data['signatories'] = array_map(fn (array $item): array => [
            'party' => $party($item['party'] ?? null),
            'name' => is_string($item['name'] ?? null) && trim($item['name']) !== '' ? trim($item['name']) : null,
            'title' => $item['title'] ?? null,
        ], $items('signatories'));

        $data['parties'] = array_map(fn (array $item): array => [
            'name' => $item['name'] ?? null,
            'represented_by' => $item['represented_by'] ?? null,
        ], $items('parties'));

        return $data;
    }

    public static function requiresSigningDetails(mixed $status): bool
    {
        $status = $status instanceof AgreementStatus ? $status : AgreementStatus::tryFrom((string) $status);

        return $status?->requiresSigningDetails() ?? false;
    }

    public static function documentMaxKilobytes(): int
    {
        return max(1, (int) config('asr.agreements.agreement_document_max_kb', 10240));
    }

    /**
     * Partner organisations (national, trashed excluded), by name.
     *
     * @return array<int, string>
     */
    public static function organizationOptions(): array
    {
        return Organization::query()
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (Organization $organization): array => [$organization->id => (string) $organization->name])
            ->all();
    }

    /**
     * Every institution (unrestricted: the registry is national), by name.
     *
     * @return array<int, string>
     */
    public static function institutionOptions(): array
    {
        return CurrentInstitution::instance()->runUnrestricted(fn (): array => Institution::query()
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (Institution $institution): array => [$institution->id => (string) $institution->name])
            ->all());
    }

    /**
     * @param  array<int, mixed>  $schema
     */
    protected static function repeater(string $name, array $schema, int $max): Repeater
    {
        return Repeater::make($name)
            ->label(__("agreements.fields.{$name}"))
            ->schema($schema)
            ->maxItems($max)
            ->defaultItems(0)
            ->reorderableWithButtons()
            ->collapsible();
    }

    protected static function partySelect(): Select
    {
        $options = [];

        foreach (self::PARTIES as $party) {
            $options[$party] = __("agreements.parties.{$party}");
        }

        return Select::make('party')
            ->label(__('agreements.fields.party'))
            ->options($options)
            ->in(self::PARTIES)
            ->native(false);
    }
}
