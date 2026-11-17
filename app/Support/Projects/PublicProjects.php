<?php

namespace App\Support\Projects;

use App\Enums\Locale;
use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Models\Cause;
use App\Models\Project;
use App\Support\Institutions\CurrentInstitution;

/**
 * The public SRFP showcase cards (Phase 7 contract §6, ADR P7-G): showcased projects whose lead consented, newest
 * decision first, with title, summary, category, causes, status, team size and — once the window closed — votes. No
 * personal names and no files.
 */
final class PublicProjects
{
    /**
     * @return list<array<string, mixed>>
     */
    public function cards(int $institutionId, Locale $locale, int $limit): array
    {
        return CurrentInstitution::instance()->runUnrestricted(fn (): array => Project::withoutInstitutionScope()
            ->where('institution_id', $institutionId)
            ->publicShowcase()
            ->with('causes')
            ->withCount(['members', 'votes'])
            ->orderByDesc('decided_at')
            ->orderByDesc('id')
            ->limit(max(1, $limit))
            ->get()
            ->map(fn (Project $project): array => [
                'uuid' => $project->uuid,
                'title' => $project->title,
                'summary' => $project->summary,
                'category' => $project->category->value,
                'category_label' => self::label(ProjectCategory::translationGroup(), $project->category->value, $locale),
                'status' => $project->status->value,
                'status_label' => self::label(ProjectStatus::translationGroup(), $project->status->value, $locale),
                'causes' => $project->causes
                    ->map(fn (Cause $cause): string => (string) $cause->getTranslation('name', $locale->value))
                    ->values()
                    ->all(),
                'team_size' => (int) $project->members_count,
                'votes' => $project->votingHasClosed() ? (int) $project->votes_count : null,
            ])
            ->values()
            ->all());
    }

    private static function label(string $group, string $value, Locale $locale): string
    {
        $label = trans('enums.'.$group.'.'.$value, [], $locale->value);

        return is_string($label) ? $label : $value;
    }
}
