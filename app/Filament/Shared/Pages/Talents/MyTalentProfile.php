<?php

namespace App\Filament\Shared\Pages\Talents;

use App\Enums\Role;
use App\Enums\TalentCategory;
use App\Enums\TalentVisibility;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\TalentProfile;
use App\Policies\TalentProfilePolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Talents\TalentProfileService;
use App\Support\Talents\TalentsException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * The student's own talent profile (Phase 8 contract §8.1, ADR P8-B): headline, bio, categories, skills (≤ 15), links
 * (≤ 5, https), portfolio files (≤ 5, private disk), "open to opportunities" and visibility (the consent checkbox is
 * required for `public`). The profile is always the signed-in student's own (never an id from the page state);
 * TalentProfileService normalises and authorises every save.
 *
 * @property-read Schema $form
 */
class MyTalentProfile extends Page
{
    use CampusPage;

    protected static ?string $slug = 'talent-profile';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 15;

    protected string $view = 'filament.talents.my-talent-profile';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('student')
            && $user->primaryRole() === Role::Student
            && CampusParticipation::isParticipant($user, TalentProfilePolicy::FEATURE);
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.my_talent_profile');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.my_talent_profile');
    }

    public function getSubheading(): ?string
    {
        return __('talents.form.subheading');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $profile = $this->profile();

        $this->form->fill($profile === null ? [
            'visibility' => TalentVisibility::Institution->value,
            'categories' => [],
            'skills' => [],
            'links' => [],
            'is_open_to_opportunities' => false,
        ] : [
            'headline' => $profile->headline,
            'bio' => $profile->bio,
            'categories' => $profile->categories,
            'skills' => $profile->skills,
            'links' => $profile->links,
            'is_open_to_opportunities' => $profile->is_open_to_opportunities,
            'visibility' => $profile->visibility->value,
            'public_consent' => $profile->public_consent_at !== null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $maxFiles = (int) config('asr.talents.portfolio_max_files', 5);
        $maxKilobytes = (int) config('asr.talents.portfolio_max_kb', 5120);

        return $schema
            ->model($this->profile() ?? TalentProfile::class)
            ->statePath('data')
            ->components([
                Section::make(__('talents.form.sections.about'))
                    ->icon(Heroicon::OutlinedUser)
                    ->schema([
                        TextInput::make('headline')
                            ->label(__('talents.form.headline'))
                            ->helperText(__('talents.form.headline_help'))
                            ->required()
                            ->maxLength((int) config('asr.talents.headline_max', 120)),
                        Textarea::make('bio')
                            ->label(__('talents.form.bio'))
                            ->rows(5)
                            ->maxLength((int) config('asr.talents.bio_max', 2000)),
                        CheckboxList::make('categories')
                            ->label(__('talents.form.categories'))
                            ->options(TalentCategory::class)
                            ->columns(['default' => 1, 'sm' => 2, 'lg' => 3]),
                        TagsInput::make('skills')
                            ->label(__('talents.form.skills'))
                            ->helperText(__('talents.form.skills_help', ['count' => (int) config('asr.talents.skills_max', 15)]))
                            ->splitKeys(['Enter', ','])
                            ->rules(['array', 'max:'.(int) config('asr.talents.skills_max', 15)])
                            ->nestedRecursiveRules(['string', 'max:'.(int) config('asr.talents.skill_max', 40)]),
                    ]),
                Section::make(__('talents.form.sections.portfolio'))
                    ->icon(Heroicon::OutlinedBriefcase)
                    ->schema([
                        Repeater::make('links')
                            ->label(__('talents.form.links'))
                            ->helperText(__('talents.form.links_help', ['count' => (int) config('asr.talents.links_max', 5)]))
                            ->maxItems((int) config('asr.talents.links_max', 5))
                            ->defaultItems(0)
                            ->addActionLabel(__('talents.form.add_link'))
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextInput::make('label')
                                    ->label(__('talents.form.link_label'))
                                    ->required()
                                    ->maxLength((int) config('asr.talents.link_label_max', 60)),
                                TextInput::make('url')
                                    ->label(__('talents.form.link_url'))
                                    ->required()
                                    ->url()
                                    ->startsWith(['https://'])
                                    ->validationMessages(['starts_with' => __('talents.form.https_only')])
                                    ->maxLength((int) config('asr.talents.link_url_max', 255)),
                            ]),
                        SpatieMediaLibraryFileUpload::make('portfolio')
                            ->label(__('talents.form.files'))
                            ->collection(TalentProfile::PORTFOLIO_COLLECTION)
                            ->disk('local')
                            ->visibility('private')
                            ->multiple()
                            ->maxFiles($maxFiles)
                            ->maxSize($maxKilobytes)
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                            ->helperText(__('talents.form.files_help', [
                                'count' => $maxFiles,
                                'size' => (int) round($maxKilobytes / 1024),
                            ])),
                    ]),
                Section::make(__('talents.form.sections.visibility'))
                    ->icon(Heroicon::OutlinedEye)
                    ->schema([
                        Toggle::make('is_open_to_opportunities')
                            ->label(__('talents.form.open'))
                            ->helperText(__('talents.form.open_help')),
                        Radio::make('visibility')
                            ->label(__('talents.form.visibility'))
                            ->options(TalentVisibility::class)
                            ->descriptions(collect(TalentVisibility::cases())
                                ->mapWithKeys(fn (TalentVisibility $case): array => [$case->value => __('talents.visibility_help.'.$case->value)])
                                ->all())
                            ->required()
                            ->live(),
                        Checkbox::make('public_consent')
                            ->label(__('talents.form.public_consent'))
                            ->helperText(__('talents.form.public_consent_help'))
                            ->visible(fn (Get $get): bool => self::visibilityValue($get('visibility')) === TalentVisibility::Public->value)
                            ->rules(['accepted'])
                            ->validationMessages(['accepted' => __('talents.errors.consent_required')]),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        $profile = $this->profile();

        return [
            Action::make('preview')
                ->label(__('talents.form.preview'))
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->visible($profile !== null && filled($profile->headline))
                ->url(fn (): ?string => $profile !== null ? TalentProfileView::getUrl(['profile' => $profile->uuid]) : null),
        ];
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $service = app(TalentProfileService::class);

        try {
            DB::transaction(function () use ($service): void {
                $data = $this->form->getState();
                $profile = $service->save($this->getMember(), $data);

                $this->form->model($profile)->saveRelationships();
            });
        } catch (TalentsException|AuthorizationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(__('talents.form.saved'))->send();
    }

    private function profile(): ?TalentProfile
    {
        $user = static::campusUser();

        return $user === null ? null : TalentProfile::query()->where('user_id', $user->getKey())->first();
    }

    private static function visibilityValue(mixed $value): ?string
    {
        return $value instanceof TalentVisibility ? $value->value : (is_string($value) ? $value : null);
    }
}
