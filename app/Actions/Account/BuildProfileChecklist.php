<?php

namespace App\Actions\Account;

use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Filament\Shared\Pages\Security;
use App\Http\Middleware\EnsureTwoFactorIsConfigured;
use App\Models\User;
use App\Models\UserProfile;

/**
 * The profile-completion checklist shown on the member hubs (labels in the current locale, links to
 * the pages of the current panel). Required items make up the completion percentage; optional items
 * (two-factor authentication) are suggested without counting.
 *
 * Alumni (ADR-045) get the same steps as students: their level and student number are history, never a step.
 */
class BuildProfileChecklist
{
    /**
     * @return array{items: list<array{key: string, label: string, description: string, done: bool, optional: bool, url: string, action: string}>, completed: int, total: int, percentage: int}
     */
    public function handle(User $user, bool $includeAcademicDetails = false): array
    {
        $user->loadMissing(['profile', 'causes', 'media']);
        $profile = $user->profile;
        $bio = $profile?->bio;
        $skills = $profile?->skills;

        $checks = [
            'photo' => [$user->getFirstMedia(User::AVATAR_COLLECTION) !== null, false],
            'interests' => [$user->causes->isNotEmpty(), false],
            'about' => [filled($bio) && filled($skills), false],
        ];

        if ($includeAcademicDetails) {
            $checks['academic'] = [$this->hasAcademicDetails($profile), false];
        }

        $checks['two_factor'] = [EnsureTwoFactorIsConfigured::hasConfirmedTwoFactor($user), true];

        $items = [];

        foreach ($checks as $key => [$isDone, $isOptional]) {
            $items[] = [
                'key' => $key,
                'label' => __("dashboard.checklist.items.{$key}.label"),
                'description' => __("dashboard.checklist.items.{$key}.description"),
                'done' => $isDone,
                'optional' => $isOptional,
                'url' => $key === 'two_factor' ? Security::getUrl() : EditProfile::getUrl(),
                'action' => __("dashboard.checklist.items.{$key}.action"),
            ];
        }

        $required = array_filter($items, static fn (array $item): bool => ! $item['optional']);
        $completed = count(array_filter($required, static fn (array $item): bool => $item['done']));
        $total = count($required);

        return [
            'items' => $items,
            'completed' => $completed,
            'total' => $total,
            'percentage' => $total > 0 ? (int) round($completed / $total * 100) : 100,
        ];
    }

    /**
     * Alumni keep their faculty and department as history: those are all they are asked for. A current level or
     * student number is never requested from them, whatever the profile's completeness rules for students say.
     */
    protected function hasAcademicDetails(?UserProfile $profile): bool
    {
        if ($profile === null) {
            return false;
        }

        if ($profile->isAlumni()) {
            return $profile->faculty_id !== null && $profile->department_id !== null;
        }

        return $profile->isComplete();
    }
}
