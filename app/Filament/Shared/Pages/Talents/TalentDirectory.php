<?php

namespace App\Filament\Shared\Pages\Talents;

use App\Enums\TalentCategory;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\TalentProfile;
use App\Support\Talents\TalentDirectory as TalentDirectoryQuery;
use App\Support\Talents\TalentProfileService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * The talent directory (Phase 8 contract §8.1, ADR P8-B): search (headline, skills, name), category and "open to
 * opportunities" filters, cards within the viewer's visibility (TalentDirectory::search → TalentProfile::visibleTo),
 * 12 per page; holders of `Update:TalentProfile` hide or show a profile (re-resolved by UUID and authorised on every
 * call). In the student, teacher, admin (administrators only) and partner panels.
 */
class TalentDirectory extends Page
{
    use CampusPage;
    use WithPagination;

    protected static ?string $slug = 'talents';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 16;

    protected string $view = 'filament.talents.talent-directory';

    #[Url]
    public string $q = '';

    #[Url]
    public ?string $category = null;

    #[Url]
    public bool $open = false;

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        if ($user === null || ! $user->can('viewAny', TalentProfile::class)) {
            return false;
        }

        return static::inPanel('student', 'teacher', 'partner') || static::isAdminPanelMember($user);
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.talent_directory');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.talent_directory');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedOpen(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, TalentProfile>
     */
    public function profiles(): LengthAwarePaginator
    {
        return app(TalentDirectoryQuery::class)
            ->search($this->getMember(), [
                'q' => Str::limit($this->q, 100, ''),
                'category' => TalentCategory::tryFrom((string) $this->category)->value ?? '',
                'open' => $this->open,
            ])
            ->paginate((int) config('asr.talents.per_page', 12));
    }

    /**
     * @return array<string, string>
     */
    public function categoryOptions(): array
    {
        $options = [];

        foreach (TalentCategory::cases() as $case) {
            $options[$case->value] = (string) $case->getLabel();
        }

        return $options;
    }

    public function toggleHidden(string $uuid): void
    {
        $service = app(TalentProfileService::class);

        abort_unless(static::canAccess() && Str::isUuid($uuid), 404);

        $profile = TalentProfile::query()->visibleTo($this->getMember())->where('uuid', $uuid)->first();

        abort_if($profile === null || ! $this->getMember()->can('hide', $profile), 404);

        $service->hide($this->getMember(), $profile, ! $profile->isHidden());

        Notification::make()
            ->success()
            ->title($profile->isHidden() ? __('talents.directory.hidden_done') : __('talents.directory.shown_done'))
            ->send();
    }
}
