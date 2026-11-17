<?php

namespace App\Support\Incubator;

use App\Enums\PitchDayStatus;
use App\Models\LeanCanvas;
use App\Models\MfiFeedback;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\PitchScore;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Erasure and export of a member's MFI data (Phase 7 contract §10, ADR P7-H), called unrestricted by
 * PurgeDeletedAccount and ExportPersonalData. Erasure force-deletes the member's journey (canvases, submissions with
 * their evidence files, feedback, pitch entries and their scores cascade) and the pitch scores they gave; feedback
 * and reviews they wrote on other journeys stay with a null author (foreign keys).
 */
final class IncubatorEraser
{
    public function eraseMember(User $user): void
    {
        $userId = (int) $user->getKey();

        $journey = MfiJourney::withoutInstitutionScope()->withTrashed()->where('user_id', $userId)->first();

        if ($journey !== null) {
            MfiStageSubmission::query()
                ->where('mfi_journey_id', $journey->getKey())
                ->get()
                ->each(fn (MfiStageSubmission $submission) => $submission->clearMediaCollection(MfiStageSubmission::EVIDENCE_COLLECTION));
        }

        DB::transaction(function () use ($userId, $journey): void {
            PitchScore::query()->where('juror_id', $userId)->delete();
            $journey?->forceDelete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function exportMember(User $user): array
    {
        $userId = (int) $user->getKey();
        $journey = MfiJourney::withoutInstitutionScope()->withTrashed()->where('user_id', $userId)->first();
        $feedbackWritten = MfiFeedback::query()->where('author_id', $userId)->count();

        if ($journey === null) {
            return ['journey' => null, 'feedback_written' => $feedbackWritten];
        }

        $canvas = LeanCanvas::query()->where('mfi_journey_id', $journey->getKey())->orderByDesc('version')->first();

        $submissions = MfiStageSubmission::query()
            ->where('mfi_journey_id', $journey->getKey())
            ->orderBy('id')
            ->get()
            ->map(fn (MfiStageSubmission $submission): array => [
                'stage' => $submission->stage->value,
                'status' => $submission->status->value,
                'notes' => $submission->notes,
                'review_note' => $submission->review_note,
                'submitted_at' => $submission->created_at?->toIso8601String(),
            ])
            ->all();

        $days = PitchDay::withoutInstitutionScope()->withTrashed()
            ->whereIn('id', PitchEntry::query()->where('mfi_journey_id', $journey->getKey())->select('pitch_day_id'))
            ->get()
            ->keyBy('id');

        $results = PitchEntry::query()
            ->where('mfi_journey_id', $journey->getKey())
            ->orderBy('id')
            ->get()
            ->filter(fn (PitchEntry $entry): bool => $days->get($entry->pitch_day_id)?->status === PitchDayStatus::Closed)
            ->map(fn (PitchEntry $entry): array => [
                'pitch_day' => $days->get($entry->pitch_day_id)?->title,
                'held_on' => $days->get($entry->pitch_day_id)?->held_on->toDateString(),
                'average_score' => $entry->average_score,
                'rank' => $entry->rank,
                'is_winner' => $entry->is_winner,
            ])
            ->values()
            ->all();

        return [
            'journey' => [
                'venture_name' => $journey->venture_name,
                'tagline' => $journey->tagline,
                'stage' => $journey->stage->value,
                'is_social_enterprise' => $journey->is_social_enterprise,
                'is_public' => $journey->is_public,
                'launched_at' => $journey->launched_at?->toIso8601String(),
                'started_at' => $journey->created_at?->toIso8601String(),
            ],
            'latest_canvas' => $canvas !== null ? ['version' => $canvas->version, ...$canvas->blocks()] : null,
            'submissions' => $submissions,
            'feedback_written' => $feedbackWritten,
            'pitch_results' => $results,
        ];
    }
}
