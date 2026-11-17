<?php

namespace App\Support\Projects;

use App\Enums\PitchCriterion;
use App\Enums\ReviewCriterion;
use App\Settings\ProjectSettings;

/**
 * Rubric totals (Phase 7 contract §6, ADR P7-E). Scores are integers 1–5. SRFP total = Σ(score/5 × weight) / Σweights
 * × 100 over the criteria with a weight above 0 (ProjectSettings::rubric_weights); pitch total = mean(score) / 5 × 100.
 * Two decimals.
 */
final class RubricScorer
{
    public const int MIN_SCORE = 1;

    public const int MAX_SCORE = 5;

    /**
     * The SRFP criteria with a weight above 0, in enum order.
     *
     * @return list<ReviewCriterion>
     */
    public function activeCriteria(): array
    {
        $weights = ProjectSettings::rubricWeights();

        return array_values(array_filter(
            ReviewCriterion::cases(),
            fn (ReviewCriterion $criterion): bool => ($weights[$criterion->value] ?? 0) > 0,
        ));
    }

    /**
     * @param  array<string, int>  $scores  criterion value => 1..5 (criteria with weight 0 are ignored)
     *
     * @throws ProjectsException when an active criterion is missing or out of range
     */
    public function projectTotal(array $scores): float
    {
        $weights = ProjectSettings::rubricWeights();
        $weighted = 0.0;
        $weightSum = 0;

        foreach ($this->activeCriteria() as $criterion) {
            $score = $this->validScore($scores, $criterion->value);
            $weight = $weights[$criterion->value];
            $weighted += $score / self::MAX_SCORE * $weight;
            $weightSum += $weight;
        }

        if ($weightSum === 0) {
            return 0.0;
        }

        return round($weighted / $weightSum * 100, 2);
    }

    /**
     * @param  array<string, int>  $scores  criterion value => 1..5, every PitchCriterion
     *
     * @throws ProjectsException when a criterion is missing or out of range
     */
    public function pitchTotal(array $scores): float
    {
        $sum = 0;

        foreach (PitchCriterion::cases() as $criterion) {
            $sum += $this->validScore($scores, $criterion->value);
        }

        return round($sum / count(PitchCriterion::cases()) / self::MAX_SCORE * 100, 2);
    }

    /**
     * @param  array<string, mixed>  $scores
     */
    private function validScore(array $scores, string $criterion): int
    {
        $score = $scores[$criterion] ?? null;

        if (is_string($score) && ctype_digit($score)) {
            $score = (int) $score;
        }

        if (! is_int($score) || $score < self::MIN_SCORE || $score > self::MAX_SCORE) {
            throw new ProjectsException(__('projects.errors.invalid_scores'));
        }

        return $score;
    }
}
