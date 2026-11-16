<?php

namespace App\Filament\Partner\Pages;

use App\Filament\Admin\Resources\Organizations\Schemas\OrganizationForm;
use App\Filament\Partner\Support\PartnerContext;
use App\Models\Organization;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;

/**
 * The partner's own organisation page (`/partner/organization`): names and description in Arabic (required),
 * French and English, contact details, social media links and the logo. Type, display tier, public listing and
 * activation are decided by the platform administrators and shown read-only.
 *
 * The organisation is always the signed-in partner's primary organisation (never a record id from the page state),
 * access is checked again on every request (OrganizationPolicy::update) and only the attributes of
 * OrganizationForm::PARTNER_EDITABLE are saved, so forged Livewire state cannot change anything else.
 *
 * @property-read Schema $form
 */
class OrganizationProfile extends Page
{
    protected static ?string $slug = 'organization';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::BuildingOffice2;

    protected static ?int $navigationSort = 1;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $partner = PartnerContext::partner();
        $organization = $partner?->primaryOrganization();

        return $partner !== null && $organization !== null && $partner->can('update', $organization);
    }

    public static function getNavigationLabel(): string
    {
        return __('partners.profile.navigation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('partners.profile.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('partners.profile.subheading');
    }

    public function mount(): void
    {
        $organization = $this->getOrganization();

        $this->form->fill([
            'name' => $organization->getTranslations('name'),
            'short_name' => $organization->getTranslations('short_name'),
            'description' => $organization->getTranslations('description'),
            'website' => $organization->website,
            'email' => $organization->email,
            'phone' => $organization->phone,
            'city' => $organization->city,
            'social_links' => $organization->social_links ?? [],
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->operation('edit')
            ->model($this->getOrganization())
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('partners.profile.sections.status'))
                    ->description(__('partners.profile.sections.status_help'))
                    ->icon(Heroicon::OutlinedInformationCircle)
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                    ->schema($this->getStatusEntries()),
                Section::make(__('partners.organizations.sections.translations'))
                    ->description(__('partners.organizations.sections.translations_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        OrganizationForm::translationFields(),
                    ]),
                Section::make(__('partners.organizations.sections.contact'))
                    ->icon(Heroicon::OutlinedAtSymbol)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema(OrganizationForm::contactFields()),
                Section::make(__('partners.organizations.sections.social'))
                    ->description(__('partners.organizations.sections.social_help'))
                    ->icon(Heroicon::OutlinedShare)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema(OrganizationForm::socialLinkFields()),
                Section::make(__('partners.organizations.sections.logo'))
                    ->description(__('partners.profile.sections.logo_help'))
                    ->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        OrganizationForm::logoField(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getFormContentComponent(),
            ]);
    }

    public function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([
                    Action::make('save')
                        ->label(__('partners.profile.save'))
                        ->submit('save')
                        ->keyBindings(['mod+s']),
                ])->key('form-actions'),
            ]);
    }

    /**
     * Validates the form, stores the logo (saved with the form's relationships) and updates the editable attributes.
     */
    public function save(): void
    {
        $organization = $this->getOrganization();

        abort_unless(PartnerContext::partner()?->can('update', $organization) ?? false, 403);

        DB::transaction(function () use ($organization): void {
            $data = $this->form->getState();

            $attributes = array_intersect_key($data, array_flip(OrganizationForm::PARTNER_EDITABLE));
            $attributes['social_links'] = OrganizationForm::normalizeSocialLinks($data['social_links'] ?? null);

            $organization->update($attributes);
        });

        Notification::make()
            ->success()
            ->title(__('partners.profile.saved'))
            ->send();
    }

    /**
     * What the administrators decide, shown but never editable here.
     *
     * @return list<TextEntry|IconEntry>
     */
    protected function getStatusEntries(): array
    {
        $organization = $this->getOrganization();

        return [
            TextEntry::make('status_type')
                ->label(__('models.attributes.type'))
                ->state(fn (): string => $organization->type->getLabel())
                ->badge()
                ->color('gray'),
            TextEntry::make('status_tier')
                ->label(__('models.attributes.tier'))
                ->state(fn (): ?string => $organization->tier?->getLabel())
                ->badge()
                ->color(fn (): ?string => $organization->tier?->getColor())
                ->placeholder(__('partners.organizations.fields.no_tier')),
            IconEntry::make('status_public')
                ->label(__('models.attributes.is_public'))
                ->state(fn (): bool => $organization->is_public)
                ->boolean()
                ->falseColor('gray'),
            TextEntry::make('status_started')
                ->label(__('models.attributes.partnership_started_at'))
                ->state(fn (): ?string => $organization->partnership_started_at?->isoFormat('LL'))
                ->placeholder(__('partners.common.not_set')),
        ];
    }

    protected function getOrganization(): Organization
    {
        $organization = PartnerContext::organization();

        abort_if($organization === null, 403);

        return $organization;
    }
}
