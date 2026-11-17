<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use App\Enums\Locale;
use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Filament\Admin\Resources\PublicPages\Sections\SectionForm;
use App\Filament\Navigation\NavigationGroup;
use App\Filament\Support\TranslatableFieldset;
use App\Models\Faculty;
use App\Models\Institution;
use App\Settings\CompanyProfileSettings;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\CompanyProfileManifest;
use App\Support\PublicSite\IconCatalog;
use App\Support\PublicSite\LocalizedValue;
use App\Support\PublicSite\ManifestField;
use App\Support\PublicSite\Placeholder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;
use UnitEnum;

/**
 * The company profile of the public site (contract §2.6, §9.2): programme, University (lead faculty only: the
 * university's name, website and logo live on its Phase 2 institution record), company facts, values and story, the
 * agreement summary, contact extras, press texts and the Law 18-07 ANPDP reference.
 *
 * Every company fact is a CMS field seeded with `[TO FILL: …]` (owner decision 0.3.7): typed fields show the
 * manifest's placeholder as their hint, and every field that still holds a placeholder (or a required value that is
 * empty) carries a "To fill" badge. URL fields accept http(s) only (videos: YouTube hosts only). Saves are logged by
 * the settings audit trail (log `settings`) and bump the public content version. Access: `View:ManageCompanyProfileSettings`.
 */
class ManageCompanyProfileSettings extends AsrSettingsPage
{
    /**
     * @var list<string>
     */
    public const array YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'];

    /**
     * Commitment and signatory parties (stored keys).
     *
     * @var list<string>
     */
    public const array PARTIES = ['university', 'algeriansor'];

    /**
     * Repeater property => its translatable item keys.
     *
     * @var array<string, list<string>>
     */
    public const array REPEATER_TRANSLATIONS = [
        'programme_concept' => ['title', 'text'],
        'company_values' => ['title', 'description'],
        'company_timeline' => ['title', 'description'],
        'company_awards' => ['title', 'issuer'],
        'agreement_parties' => ['name', 'represented_by'],
        'agreement_commitments' => ['text'],
        'agreement_signatories' => ['title'],
        'brand_colors' => ['name'],
    ];

    protected static string $settings = CompanyProfileSettings::class;

    protected static ?string $slug = 'settings/company-profile';

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 20;

    /**
     * Properties still to fill (computed once per request for the badges, reset after a save).
     *
     * @var array<string, true>|null
     */
    protected ?array $toFill = null;

    /**
     * Manifest fields by settings property.
     *
     * @var array<string, ManifestField>|null
     */
    protected ?array $manifestFields = null;

    protected static function pageKey(): string
    {
        return 'company_profile';
    }

    public static function getNavigationLabel(): string
    {
        return __('pages.company_profile.navigation');
    }

    public function getTitle(): string
    {
        return __('pages.company_profile.title');
    }

    public function getSubheading(): string
    {
        return __('pages.company_profile.subheading');
    }

    protected static function translatableProperties(): array
    {
        return [
            'programme_name', 'programme_description_short', 'programme_description_medium', 'programme_description_long',
            'company_name', 'company_legal_form', 'company_headquarters', 'company_tagline', 'company_summary',
            'company_mission', 'company_vision', 'company_founding_story', 'company_full_story', 'agreement_title',
            'agreement_objectives', 'contact_office_hours', 'contact_response_time_note', 'press_boilerplate_short',
            'press_boilerplate_long',
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->section('programme', Heroicon::OutlinedAcademicCap, [
                $this->translatable('programme_name', 150),
                $this->text('programme_short_name', 60)->required(),
                $this->translatable('programme_description_short', 300, multiline: true),
                $this->translatable('programme_description_medium', 800, multiline: true),
                $this->translatable('programme_description_long', 2000, multiline: true),
                $this->repeater('programme_concept', [
                    TranslatableFieldset::make('title', __('pages.company_profile.fields.item_title'), 80),
                    TranslatableFieldset::make('text', __('pages.company_profile.fields.item_text'), 800, multiline: true),
                ], max: 6),
            ]),

            $this->section('university', Heroicon::OutlinedBuildingLibrary, [
                $this->universityCallout(),
                $this->badge(Select::make('university_lead_faculty_id')
                    ->label(__('pages.company_profile.fields.university_lead_faculty_id'))
                    ->helperText(__('pages.company_profile.helpers.university_lead_faculty_id'))
                    ->options(fn (): array => self::leadFacultyOptions())
                    ->in(fn (): array => array_keys(self::leadFacultyOptions()))
                    ->searchable()
                    ->native(false), 'university_lead_faculty_id', placeholderHint: false),
            ]),

            $this->section('company', Heroicon::OutlinedBuildingOffice2, [
                $this->translatable('company_name', 150),
                $this->text('company_name_ar', 150)->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                $this->translatable('company_legal_form', 150, required: false),
                $this->text('company_registration_number', 120)->extraInputAttributes(['dir' => 'ltr']),
                $this->badge(TextInput::make('company_founding_year')
                    ->label(__('pages.company_profile.fields.company_founding_year'))
                    ->integer()
                    ->minValue(1900)
                    ->maxValue((int) date('Y')), 'company_founding_year'),
                $this->translatable('company_headquarters', 150, required: false),
                $this->translatable('company_tagline', 200, required: false),
                $this->translatable('company_summary', 600, multiline: true, required: false),
                $this->translatable('company_mission', 600, multiline: true, required: false),
                $this->translatable('company_vision', 600, multiline: true, required: false),
                $this->badge(SectionForm::url('company_website', __('pages.company_profile.fields.company_website'))
                    ->extraInputAttributes(['dir' => 'ltr']), 'company_website'),
            ]),

            $this->section('story', Heroicon::OutlinedBookOpen, [
                $this->repeater('company_values', [
                    Select::make('icon')
                        ->label(__('website.fields.icon'))
                        ->options(IconCatalog::options())
                        ->in(IconCatalog::NAMES)
                        ->searchable()
                        ->native(false),
                    TranslatableFieldset::make('title', __('pages.company_profile.fields.item_title'), 80),
                    TranslatableFieldset::make('description', __('pages.company_profile.fields.item_description'), 300, multiline: true, required: false),
                ], max: 5),
                $this->translatable('company_founding_story', 800, multiline: true, required: false),
                $this->translatable('company_full_story', 10000, multiline: true, required: false, helper: __('pages.company_profile.helpers.markdown')),
                $this->repeater('company_timeline', [
                    TextInput::make('date')
                        ->label(__('pages.company_profile.fields.timeline_date'))
                        ->helperText(__('pages.company_profile.helpers.timeline_date'))
                        ->maxLength(10)
                        ->regex('/^\d{4}(-\d{2}(-\d{2})?)?$/')
                        ->extraInputAttributes(['dir' => 'ltr']),
                    TranslatableFieldset::make('title', __('pages.company_profile.fields.item_title'), 150),
                    TranslatableFieldset::make('description', __('pages.company_profile.fields.item_description'), 600, multiline: true, required: false),
                ], max: 20),
                $this->repeater('company_awards', [
                    TextInput::make('year')
                        ->label(__('pages.company_profile.fields.award_year'))
                        ->integer()
                        ->minValue(1900)
                        ->maxValue((int) date('Y')),
                    TranslatableFieldset::make('title', __('pages.company_profile.fields.item_title'), 150),
                    TranslatableFieldset::make('issuer', __('pages.company_profile.fields.award_issuer'), 150, required: false),
                    SectionForm::url('url', __('pages.company_profile.fields.award_url'))->extraInputAttributes(['dir' => 'ltr']),
                ], max: 20),
            ]),

            $this->section('agreement', Heroicon::OutlinedDocumentCheck, [
                $this->translatable('agreement_title', 200),
                $this->badge(Select::make('agreement_status')
                    ->label(__('pages.company_profile.fields.agreement_status'))
                    ->options(self::enumOptions(AgreementStatus::cases()))
                    ->in(array_column(AgreementStatus::cases(), 'value'))
                    ->required()
                    ->native(false), 'agreement_status'),
                $this->badge(Select::make('agreement_type')
                    ->label(__('pages.company_profile.fields.agreement_type'))
                    ->options(self::enumOptions(AgreementType::cases()))
                    ->in(array_column(AgreementType::cases(), 'value'))
                    ->native(false), 'agreement_type'),
                $this->repeater('agreement_parties', [
                    TranslatableFieldset::make('name', __('pages.company_profile.fields.party_name'), 200),
                    TranslatableFieldset::make('represented_by', __('pages.company_profile.fields.party_represented_by'), 300, required: false),
                ], max: 6),
                $this->repeater('agreement_commitments', [
                    $this->partySelect(),
                    TranslatableFieldset::make('text', __('pages.company_profile.fields.commitment_text'), 400, multiline: true),
                    TextInput::make('progress')
                        ->label(__('pages.company_profile.fields.commitment_progress'))
                        ->integer()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->default(0),
                ], max: 12),
                $this->translatable('agreement_objectives', 1000, multiline: true, required: false),
                $this->text('agreement_reference', 120)->extraInputAttributes(['dir' => 'ltr']),
                $this->badge(DatePicker::make('agreement_signed_at')->label(__('pages.company_profile.fields.agreement_signed_at')), 'agreement_signed_at'),
                $this->badge(DatePicker::make('agreement_start_date')->label(__('pages.company_profile.fields.agreement_start_date')), 'agreement_start_date'),
                $this->badge(DatePicker::make('agreement_end_date')
                    ->label(__('pages.company_profile.fields.agreement_end_date'))
                    ->afterOrEqual('agreement_start_date'), 'agreement_end_date'),
                $this->repeater('agreement_signatories', [
                    $this->partySelect(),
                    TextInput::make('name')
                        ->label(__('pages.company_profile.fields.signatory_name'))
                        ->required()
                        ->maxLength(150),
                    TranslatableFieldset::make('title', __('pages.company_profile.fields.signatory_title'), 200, required: false),
                ], max: 6),
                $this->badge(Textarea::make('agreement_responsible_persons')
                    ->label(__('pages.company_profile.fields.agreement_responsible_persons'))
                    ->helperText(__('pages.company_profile.helpers.agreement_responsible_persons'))
                    ->rows(2)
                    ->maxLength(255), 'agreement_responsible_persons', placeholderHint: false),
            ]),

            $this->section('contact', Heroicon::OutlinedMapPin, [
                $this->generalSettingsCallout(),
                $this->badge(TextInput::make('contact_map_latitude')
                    ->label(__('pages.company_profile.fields.contact_map_latitude'))
                    ->numeric()
                    ->minValue(-90)
                    ->maxValue(90)
                    ->requiredWith('contact_map_longitude')
                    ->extraInputAttributes(['dir' => 'ltr']), 'contact_map_latitude'),
                TextInput::make('contact_map_longitude')
                    ->label(__('pages.company_profile.fields.contact_map_longitude'))
                    ->numeric()
                    ->minValue(-180)
                    ->maxValue(180)
                    ->requiredWith('contact_map_latitude')
                    ->extraInputAttributes(['dir' => 'ltr']),
                $this->translatable('contact_office_hours', 200, required: false),
                $this->translatable('contact_response_time_note', 200, required: false),
                $this->badge(TextInput::make('contact_press_email')
                    ->label(__('pages.company_profile.fields.contact_press_email'))
                    ->email()
                    ->maxLength(255)
                    ->extraInputAttributes(['dir' => 'ltr']), 'contact_press_email'),
                $this->badge(SectionForm::url('featured_video_url', __('pages.company_profile.fields.featured_video_url'), self::YOUTUBE_HOSTS)
                    ->extraInputAttributes(['dir' => 'ltr']), 'featured_video_url'),
                $this->badge(SectionForm::url('explainer_video_url', __('pages.company_profile.fields.explainer_video_url'), self::YOUTUBE_HOSTS)
                    ->extraInputAttributes(['dir' => 'ltr']), 'explainer_video_url'),
            ]),

            $this->section('press', Heroicon::OutlinedNewspaper, [
                $this->translatable('press_boilerplate_short', 600, multiline: true, required: false),
                $this->translatable('press_boilerplate_long', 2000, multiline: true, required: false),
                $this->repeater('brand_colors', [
                    TextInput::make('token')
                        ->label(__('pages.company_profile.fields.color_token'))
                        ->required()
                        ->maxLength(30)
                        ->regex('/^[a-z]+(-\d{2,3})?$/')
                        ->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('hex')
                        ->label(__('pages.company_profile.fields.color_hex'))
                        ->required()
                        ->regex('/^#[0-9A-Fa-f]{6}$/')
                        ->extraInputAttributes(['dir' => 'ltr']),
                    TranslatableFieldset::make('name', __('pages.company_profile.fields.color_name'), 60),
                ], max: 12),
            ]),

            $this->section('privacy', Heroicon::OutlinedShieldCheck, [
                $this->text('privacy_anpdp_reference', 120)->extraInputAttributes(['dir' => 'ltr']),
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);

        foreach (self::REPEATER_TRANSLATIONS as $property => $keys) {
            $items = [];

            foreach (is_array($data[$property] ?? null) ? $data[$property] : [] as $item) {
                if (! is_array($item)) {
                    continue;
                }

                foreach ($keys as $key) {
                    $item[$key] = static::normalizeTranslations($item[$key] ?? null);
                }

                $items[] = self::normalizeItem($property, $item);
            }

            $data[$property] = $items;
        }

        $data['programme_short_name'] = static::blankToNull($data['programme_short_name'] ?? null) ?? '';

        foreach (['company_name_ar', 'company_registration_number', 'company_website', 'agreement_reference', 'agreement_responsible_persons', 'contact_press_email', 'featured_video_url', 'explainer_video_url', 'privacy_anpdp_reference', 'agreement_type', 'agreement_signed_at', 'agreement_start_date', 'agreement_end_date'] as $property) {
            $data[$property] = static::blankToNull($data[$property] ?? null);
        }

        $data['agreement_status'] = AgreementStatus::tryFrom((string) ($data['agreement_status'] ?? ''))->value ?? AgreementStatus::Proposed->value;
        $data['company_founding_year'] = is_numeric($data['company_founding_year'] ?? null) ? (int) $data['company_founding_year'] : null;
        $data['university_lead_faculty_id'] = is_numeric($data['university_lead_faculty_id'] ?? null) ? (int) $data['university_lead_faculty_id'] : null;

        foreach (['contact_map_latitude', 'contact_map_longitude'] as $property) {
            $data[$property] = is_numeric($data[$property] ?? null) ? round((float) $data[$property], 7) : null;
        }

        foreach (['agreement_signed_at', 'agreement_start_date', 'agreement_end_date'] as $property) {
            if (is_string($data[$property])) {
                $data[$property] = substr($data[$property], 0, 10);
            }
        }

        return $data;
    }

    /**
     * The form schema is built (and cached for the request) before the save: the "To fill" badges are evaluated at
     * render time, so forgetting the memo makes the response of the save show the state just saved.
     */
    protected function afterSave(): void
    {
        $this->toFill = null;
    }

    /**
     * Faculties of the primary institution (loaded unscoped: the page is national), by name.
     *
     * @return array<int, string>
     */
    public static function leadFacultyOptions(): array
    {
        return CurrentInstitution::instance()->runUnrestricted(fn (): array => Faculty::withoutInstitutionScope()
            ->where('institution_id', Institution::primaryId())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (Faculty $faculty): array => [$faculty->id => "{$faculty->name} ({$faculty->code})"])
            ->all());
    }

    /**
     * Whether a property still needs the owner's input: it holds a placeholder, or it is required (always, or while
     * the agreement is signed or active) and empty.
     */
    public function needsInput(string $property): bool
    {
        return isset($this->toFillProperties()[$property]);
    }

    /**
     * @return array<string, true>
     */
    protected function toFillProperties(): array
    {
        if ($this->toFill !== null) {
            return $this->toFill;
        }

        $status = AgreementStatus::tryFrom((string) CompanyProfileSettings::valueOrDefault('agreement_status'));
        $signed = $status?->requiresSigningDetails() ?? false;
        $toFill = [];

        foreach ($this->manifestFields() as $property => $field) {
            $value = CompanyProfileSettings::valueOrDefault($property);
            $required = $field->required === true || ($field->required === 'when_signed' && $signed);

            if (Placeholder::contains($value) || ($required && self::isEmptyValue($value))) {
                $toFill[$property] = true;
            }
        }

        return $this->toFill = $toFill;
    }

    /**
     * @return array<string, ManifestField>
     */
    protected function manifestFields(): array
    {
        if ($this->manifestFields !== null) {
            return $this->manifestFields;
        }

        $fields = [];

        try {
            foreach (CompanyProfileManifest::fields() as $field) {
                if ($field->property !== null) {
                    $fields[$field->property] = $field;
                }
            }
        } catch (Throwable) {
            $fields = [];
        }

        return $this->manifestFields = $fields;
    }

    public static function isEmptyValue(mixed $value): bool
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return true;
        }

        if (LocalizedValue::isTranslations($value)) {
            return array_filter($value, fn (mixed $text): bool => is_string($text) && trim($text) !== '') === [];
        }

        return is_array($value) && $value === [];
    }

    /**
     * @param  list<Component|Field>  $components
     */
    protected function section(string $key, Heroicon $icon, array $components): Section
    {
        return Section::make(__("pages.company_profile.sections.{$key}.heading"))
            ->description(__("pages.company_profile.sections.{$key}.description"))
            ->icon($icon)
            ->key($key, isInheritable: false)
            ->columnSpanFull()
            ->collapsible()
            ->schema($components);
    }

    /**
     * Side-by-side translations; the label carries the "To fill" badge while a locale still holds a placeholder (the
     * placeholder text itself is the inputs' current value). The badge is evaluated when the label renders.
     */
    protected function translatable(string $property, int $maxLength, bool $multiline = false, bool $required = true, ?string $helper = null): Fieldset|Group
    {
        $label = __("pages.company_profile.fields.{$property}");

        $fieldset = TranslatableFieldset::make($property, $label, $maxLength, $multiline, $required)
            ->label(fn (): string => $this->needsInput($property) ? $label.' · '.__('pages.company_profile.to_fill') : $label);

        if ($helper === null) {
            return $fieldset;
        }

        return Group::make([Text::make($helper), $fieldset])->key("{$property}-group", isInheritable: false);
    }

    protected function text(string $property, int $maxLength): TextInput
    {
        return $this->badge(TextInput::make($property)
            ->label(__("pages.company_profile.fields.{$property}"))
            ->maxLength($maxLength), $property);
    }

    /**
     * Adds the "To fill" badge (and, for typed fields, the manifest's placeholder as hint) to a field still to fill.
     * Both are evaluated when the field renders, so the response of a save reflects the values just saved.
     *
     * @template TField of Field
     *
     * @param  TField  $field
     * @return TField
     */
    protected function badge(Field $field, string $property, bool $placeholderHint = true): Field
    {
        $field->hint(fn (): ?string => $this->needsInput($property) ? __('pages.company_profile.to_fill') : null)
            ->hintColor('warning')
            ->hintIcon(fn (): ?Heroicon => $this->needsInput($property) ? Heroicon::OutlinedExclamationTriangle : null);

        $placeholder = $this->manifestFields()[$property]->placeholder ?? null;

        if ($placeholderHint && $placeholder !== null) {
            $field->helperText(fn (): ?string => $this->needsInput($property) ? $placeholder : null);
        }

        return $field;
    }

    /**
     * @param  list<Component|Field>  $schema
     */
    protected function repeater(string $property, array $schema, int $max): Repeater
    {
        return $this->badge(Repeater::make($property)
            ->label(__("pages.company_profile.fields.{$property}"))
            ->schema($schema)
            ->maxItems($max)
            ->defaultItems(0)
            ->reorderable()
            ->reorderableWithButtons()
            ->collapsible()
            ->itemLabel(fn (array $state): ?string => self::itemLabel($state)), $property);
    }

    protected function partySelect(): Select
    {
        $options = [];

        foreach (self::PARTIES as $party) {
            $options[$party] = __("pages.company_profile.parties.{$party}");
        }

        return Select::make('party')
            ->label(__('pages.company_profile.fields.party'))
            ->options($options)
            ->in(self::PARTIES)
            ->native(false);
    }

    protected function universityCallout(): Callout
    {
        $name = null;
        $editUrl = null;

        try {
            $name = CompanyProfile::university()['name'];
            $editUrl = InstitutionResource::getUrl('edit', ['record' => CurrentInstitution::instance()->runUnrestricted(fn (): Institution => Institution::primary())]);
        } catch (Throwable) {
            // The primary institution exists from the Phase 2 migrations; the callout degrades to text otherwise.
        }

        return Callout::make(__('pages.company_profile.university.heading'))
            ->description(__('pages.company_profile.university.text', ['name' => $name ?? '—']))
            ->info()
            ->actions($editUrl === null ? [] : [
                Action::make('editUniversity')
                    ->label(__('pages.company_profile.university.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url($editUrl),
            ]);
    }

    protected function generalSettingsCallout(): Callout
    {
        return Callout::make(__('pages.company_profile.general_link.heading'))
            ->description(__('pages.company_profile.general_link.text'))
            ->info()
            ->actions([
                Action::make('openGeneralSettings')
                    ->label(__('pages.company_profile.general_link.action'))
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->url(fn (): string => ManageGeneralSettings::getUrl()),
            ]);
    }

    /**
     * @param  array<int, AgreementStatus|AgreementType>  $cases
     * @return array<string, string>
     */
    protected static function enumOptions(array $cases): array
    {
        $options = [];

        foreach ($cases as $case) {
            $options[$case->value] = (string) $case->getLabel();
        }

        return $options;
    }

    /**
     * Typed values of a repeater item (integers, trimmed strings, blank as null).
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected static function normalizeItem(string $property, array $item): array
    {
        return match ($property) {
            'company_values' => [...$item, 'icon' => IconCatalog::normalize(is_string($item['icon'] ?? null) ? $item['icon'] : null)],
            'company_timeline' => [...$item, 'date' => static::blankToNull($item['date'] ?? null)],
            'company_awards' => [
                ...$item,
                'year' => is_numeric($item['year'] ?? null) ? (int) $item['year'] : null,
                'url' => static::blankToNull($item['url'] ?? null),
            ],
            'agreement_commitments' => [
                ...$item,
                'party' => in_array($item['party'] ?? null, self::PARTIES, true) ? $item['party'] : null,
                'progress' => max(0, min(100, (int) ($item['progress'] ?? 0))),
            ],
            'agreement_signatories' => [
                ...$item,
                'party' => in_array($item['party'] ?? null, self::PARTIES, true) ? $item['party'] : null,
                'name' => static::blankToNull($item['name'] ?? null),
            ],
            'brand_colors' => [...$item, 'token' => static::blankToNull($item['token'] ?? null), 'hex' => strtoupper((string) static::blankToNull($item['hex'] ?? null))],
            default => $item,
        };
    }

    /**
     * The first filled text of a repeater item (Arabic first).
     *
     * @param  array<array-key, mixed>  $state
     */
    protected static function itemLabel(array $state): ?string
    {
        foreach ($state as $value) {
            if (is_array($value)) {
                foreach (Locale::cases() as $locale) {
                    if (is_string($value[$locale->value] ?? null) && trim($value[$locale->value]) !== '') {
                        return $value[$locale->value];
                    }
                }
            }
        }

        return null;
    }
}
