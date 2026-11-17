<?php

namespace App\Filament\Teacher\Pages;

use App\Actions\Account\BuildProfileChecklist;
use App\Enums\PostType;
use App\Enums\Role;
use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Filament\Shared\Pages\Privacy;
use App\Filament\Shared\Pages\Security;
use App\Filament\Shared\Widgets\ActiveAnnouncements;
use App\Filament\Shared\Widgets\RecognitionSummary;
use App\Filament\Shared\Widgets\UpcomingEvents;
use App\Filament\Shared\Widgets\VolunteerHoursStat;
use App\Filament\Teacher\Pages\Community\Feed;
use App\Filament\Teacher\Pages\Community\Spaces;
use App\Http\Middleware\EnsureTwoFactorIsConfigured;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use LogicException;

/**
 * Teacher panel home: greeting, faculty and department, profile completion (academic details included),
 * next steps that exist today and a preview of the teaching tools of the coming releases.
 */
class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.teacher.pages.dashboard';

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.teacher_dashboard');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.teacher_dashboard');
    }

    /**
     * The greeting hero renders the page heading.
     */
    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    /**
     * The workspace replaces the default account widget.
     *
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [
            ActiveAnnouncements::class,
            UpcomingEvents::class,
            VolunteerHoursStat::class,
            RecognitionSummary::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $member = $this->getMember();
        $member->loadMissing(['profile.faculty', 'profile.department', 'causes', 'media']);

        $checklist = app(BuildProfileChecklist::class)->handle($member, includeAcademicDetails: true);
        $profile = $member->profile;

        return [
            'member' => $member,
            'subtitle' => collect([
                $profile?->faculty !== null ? (string) $profile->faculty->name : null,
                $profile?->department !== null ? (string) $profile->department->name : null,
            ])->filter(fn (?string $part): bool => filled($part))->implode(' · '),
            'roleLabel' => Role::Teacher->getLabel(),
            'today' => now()->isoFormat('dddd D MMMM YYYY'),
            'checklist' => $checklist,
            'faculty' => $profile?->faculty !== null ? [
                'name' => (string) $profile->faculty->name,
                'short_name' => filled($profile->faculty->short_name) ? (string) $profile->faculty->short_name : null,
            ] : null,
            'department' => $profile?->department !== null ? (string) $profile->department->name : null,
            'employeeId' => $profile?->employee_id,
            'memberSince' => $member->created_at?->isoFormat('MMMM YYYY'),
            'nextSteps' => $this->getNextSteps($member, $checklist['percentage']),
            'tools' => [
                ['key' => 'spaces', 'icon' => Heroicon::OutlinedUserGroup, 'color' => 'primary', 'url' => Spaces::canAccess() ? Spaces::getUrl() : null],
                ['key' => 'reflections', 'icon' => Heroicon::OutlinedPencilSquare, 'color' => 'secondary', 'url' => Feed::canAccess() ? Feed::getUrl(['type' => PostType::Reflection->value]) : null],
                ['key' => 'announcements', 'icon' => Heroicon::OutlinedMegaphone, 'color' => 'accent'],
                ['key' => 'events', 'icon' => Heroicon::OutlinedCalendarDays, 'color' => 'primary'],
                ['key' => 'hours', 'icon' => Heroicon::OutlinedClipboardDocumentCheck, 'color' => 'secondary'],
                ['key' => 'reviews', 'icon' => Heroicon::OutlinedDocumentCheck, 'color' => 'accent'],
            ],
            'profileUrl' => EditProfile::getUrl(),
        ];
    }

    /**
     * Next steps that exist today (translated, for <x-asr.next-steps>).
     *
     * @return list<array{icon: Heroicon, title: string, description: string, cta: string, url: string}>
     */
    protected function getNextSteps(User $member, int $completion): array
    {
        $steps = [];

        if ($completion < 100) {
            $steps['profile_teacher'] = [Heroicon::OutlinedIdentification, EditProfile::getUrl()];
        }

        if (! EnsureTwoFactorIsConfigured::hasConfirmedTwoFactor($member)) {
            $steps['security'] = [Heroicon::OutlinedShieldCheck, Security::getUrl()];
        }

        $steps['privacy'] = [Heroicon::OutlinedLockClosed, Privacy::getUrl()];
        $steps['programme'] = [Heroicon::OutlinedSparkles, '#programme'];

        $items = [];

        foreach ($steps as $key => [$icon, $url]) {
            $items[] = [
                'icon' => $icon,
                'title' => __("dashboard.next.items.{$key}.title"),
                'description' => __("dashboard.next.items.{$key}.description"),
                'cta' => __("dashboard.next.items.{$key}.cta"),
                'url' => $url,
            ];
        }

        return $items;
    }

    protected function getMember(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('The workspace needs a signed-in member.');
        }

        return $user;
    }
}
