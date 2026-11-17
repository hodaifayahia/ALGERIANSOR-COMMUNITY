<?php

namespace App\Filament\Student\Pages;

use App\Actions\Account\BuildProfileChecklist;
use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Filament\Shared\Pages\Privacy;
use App\Filament\Shared\Pages\Security;
use App\Filament\Shared\Widgets\ActiveAnnouncements;
use App\Filament\Shared\Widgets\RecognitionSummary;
use App\Filament\Shared\Widgets\UpcomingEvents;
use App\Filament\Shared\Widgets\VolunteerHoursStat;
use App\Filament\Student\Pages\Community\Spaces;
use App\Filament\Student\Widgets\AlumniCard;
use App\Http\Middleware\EnsureTwoFactorIsConfigured;
use App\Models\Cause;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use LogicException;

/**
 * Student panel home ("My hub"), for students and staff members: greeting, the starting level of the
 * Seed → Palm → Oasis journey (points and badges arrive with recognition, no fake numbers), profile
 * completion, interests, next steps that exist today and an honest preview of what is coming.
 * Alumni (ADR-045) keep this hub; it adds the AlumniCard below the greeting for them.
 */
class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.student.pages.dashboard';

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.student_dashboard');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.student_dashboard');
    }

    /**
     * The greeting hero renders the page heading.
     */
    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    /**
     * The hub replaces the default account widget.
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
        $member->loadMissing([
            'profile.faculty',
            'causes' => fn ($query) => $query->ordered(),
            'media',
        ]);

        $checklist = app(BuildProfileChecklist::class)->handle($member);

        return [
            'member' => $member,
            'subtitle' => $this->getSubtitle($member),
            'today' => now()->isoFormat('dddd D MMMM YYYY'),
            'checklist' => $checklist,
            'interests' => $member->causes
                ->map(fn (Cause $cause): array => [
                    'label' => filled($cause->short_name) ? (string) $cause->short_name : (string) $cause->name,
                    'color' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $cause->color) === 1 ? (string) $cause->color : '#0E7C86',
                ])
                ->values()
                ->all(),
            'nextSteps' => $this->getNextSteps($member, $checklist['percentage']),
            'teasers' => [
                ['key' => 'spaces', 'icon' => Heroicon::OutlinedUserGroup, 'color' => 'primary', 'url' => Spaces::canAccess() ? Spaces::getUrl() : null],
                ['key' => 'events', 'icon' => Heroicon::OutlinedCalendarDays, 'color' => 'accent'],
                ['key' => 'initiatives', 'icon' => Heroicon::OutlinedHandRaised, 'color' => 'secondary'],
                ['key' => 'projects', 'icon' => Heroicon::OutlinedLightBulb, 'color' => 'primary'],
            ],
            'profileUrl' => EditProfile::getUrl(),
            'showsAlumniCard' => AlumniCard::canView(),
        ];
    }

    /**
     * "Student · Licence year 3 (L3) · Faculty of …".
     */
    protected function getSubtitle(User $member): string
    {
        $profile = $member->profile;

        return collect([
            $profile?->member_type->getLabel(),
            $profile?->level?->getLabel(),
            $profile?->faculty !== null
                ? (filled($profile->faculty->short_name) ? (string) $profile->faculty->short_name : (string) $profile->faculty->name)
                : null,
        ])->filter(fn (?string $part): bool => filled($part))->implode(' · ');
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
            $steps['profile'] = [Heroicon::OutlinedIdentification, EditProfile::getUrl()];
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
            throw new LogicException('The hub needs a signed-in member.');
        }

        return $user;
    }
}
