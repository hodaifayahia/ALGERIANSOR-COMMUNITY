<?php

namespace App\Filament\Student\Widgets;

use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * Alumni card of the student hub (ADR-045), shown to graduated members only: the class they belong to, the academic
 * history kept on their profile, and what alumni will be able to do in a later version (mentoring, posting
 * opportunities, alumni spaces). Platform mechanics only, no dates promised (contract §7.7).
 *
 * Rendered by the hub view (App\Filament\Student\Pages\Dashboard), not through the dashboard's widget grid.
 */
class AlumniCard extends Widget
{
    protected static ?int $sort = 0;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var view-string
     */
    protected string $view = 'filament.student.widgets.alumni-card';

    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->isAlumni();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $member = Filament::auth()->user();
        $profile = null;

        if ($member instanceof User) {
            $member->loadMissing(['profile.faculty', 'profile.department']);
            $profile = $member->profile;
        }

        $history = [
            ['label' => __('models.attributes.faculty'), 'value' => $profile?->faculty?->name],
            ['label' => __('models.attributes.department'), 'value' => $profile?->department?->name],
            ['label' => __('alumni.card.history.level'), 'value' => $profile?->level?->getLabel()],
        ];

        return [
            'graduationYear' => $profile?->graduation_year,
            'history' => array_values(array_filter($history, fn (array $item): bool => filled($item['value']))),
            'upcoming' => [
                ['key' => 'mentoring', 'icon' => Heroicon::OutlinedChatBubbleLeftRight],
                ['key' => 'opportunities', 'icon' => Heroicon::OutlinedBriefcase],
                ['key' => 'spaces', 'icon' => Heroicon::OutlinedUserGroup],
            ],
            'profileUrl' => EditProfile::getUrl(),
        ];
    }
}
