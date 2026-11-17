<?php

namespace App\Settings;

use App\Enums\ReviewCriterion;

/**
 * Project settings (group `projects`, Phase 7 contract §3), edited by national administrators on
 * ManageProjectSettings: the team size cap, the SRFP rubric weights (0 = criterion not scored), whether support
 * voting is enabled and the maximum attachment size.
 */
class ProjectSettings extends AsrSettings
{
    public int $max_team_size;

    /** @var array<string, int> */
    public array $rubric_weights;

    public bool $voting_enabled;

    public int $attachment_max_kb;

    public static function group(): string
    {
        return 'projects';
    }

    /**
     * @return array{max_team_size: int, rubric_weights: array<string, int>, voting_enabled: bool, attachment_max_kb: int}
     */
    public static function defaults(): array
    {
        return [
            'max_team_size' => 6,
            'rubric_weights' => [
                'relevance' => 20,
                'feasibility' => 20,
                'impact' => 25,
                'innovation' => 15,
                'sustainability' => 20,
            ],
            'voting_enabled' => true,
            'attachment_max_kb' => 10240,
        ];
    }

    /**
     * Team size cap, lead included (2–10).
     */
    public static function maxTeamSize(): int
    {
        return min(10, max(2, (int) static::valueOrDefault('max_team_size')));
    }

    /**
     * The weight of every criterion (0–100), in criterion order; a missing or invalid weight is 0.
     *
     * @return array<string, int>
     */
    public static function rubricWeights(): array
    {
        $stored = static::valueOrDefault('rubric_weights');
        $stored = is_array($stored) ? $stored : [];
        $weights = [];

        foreach (ReviewCriterion::cases() as $criterion) {
            $value = $stored[$criterion->value] ?? 0;
            $weights[$criterion->value] = is_numeric($value) ? min(100, max(0, (int) $value)) : 0;
        }

        if (array_sum($weights) === 0) {
            return static::defaults()['rubric_weights'];
        }

        return $weights;
    }

    public static function votingEnabled(): bool
    {
        return (bool) static::valueOrDefault('voting_enabled');
    }

    /**
     * Maximum size of one attachment in kilobytes (512–20480).
     */
    public static function attachmentMaxKb(): int
    {
        return min(20480, max(512, (int) static::valueOrDefault('attachment_max_kb')));
    }
}
