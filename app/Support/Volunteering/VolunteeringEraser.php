<?php

namespace App\Support\Volunteering;

use App\Models\Initiative;
use App\Models\InitiativeVolunteer;
use App\Models\User;
use App\Models\VolunteerHour;
use Illuminate\Support\Facades\DB;

/**
 * Law 18-07 (ADR P56-M): erases a member's volunteer rows and hours and exports them. Both run unrestricted (called
 * by PurgeDeletedAccount and ExportPersonalData inside CurrentInstitution::runUnrestricted()). Initiatives the member
 * supervised stay, without a supervisor (foreign key), as do reviews they made (`reviewed_by` nulled).
 */
final class VolunteeringEraser
{
    public function eraseMember(User $user): void
    {
        $userId = (int) $user->getKey();

        DB::transaction(function () use ($userId): void {
            VolunteerHour::withoutInstitutionScope()->where('user_id', $userId)->delete();
            InitiativeVolunteer::query()->where('user_id', $userId)->delete();
        });
    }

    /**
     * @return array{initiatives: list<array<string, mixed>>, hours: list<array<string, mixed>>}
     */
    public function exportMember(User $user): array
    {
        $titles = Initiative::withoutInstitutionScope()->withTrashed()
            ->whereIn('id', InitiativeVolunteer::query()->where('user_id', $user->getKey())->select('initiative_id'))
            ->orWhereIn('id', VolunteerHour::withoutInstitutionScope()->where('user_id', $user->getKey())->select('initiative_id'))
            ->pluck('title', 'id');

        $initiatives = InitiativeVolunteer::query()
            ->where('user_id', $user->getKey())
            ->orderBy('id')
            ->get()
            ->map(fn (InitiativeVolunteer $volunteer): array => [
                'initiative' => $titles[$volunteer->initiative_id] ?? null,
                'status' => $volunteer->status->value,
                'joined_at' => $volunteer->joined_at->toIso8601String(),
            ])
            ->values()
            ->all();

        $hours = VolunteerHour::withoutInstitutionScope()
            ->where('user_id', $user->getKey())
            ->orderBy('worked_on')
            ->orderBy('id')
            ->get()
            ->map(fn (VolunteerHour $hour): array => [
                'initiative' => $titles[$hour->initiative_id] ?? null,
                'worked_on' => $hour->worked_on->toDateString(),
                'hours' => (float) $hour->hours,
                'description' => $hour->description,
                'status' => $hour->status->value,
                'review_note' => $hour->review_note,
            ])
            ->values()
            ->all();

        return ['initiatives' => $initiatives, 'hours' => $hours];
    }
}
