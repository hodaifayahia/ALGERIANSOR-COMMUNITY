<?php

namespace App\Support\Incubator;

use App\Enums\Locale;
use App\Enums\PitchDayStatus;
use App\Models\PitchEntry;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The public incubator winners (Phase 7 contract §6, ADR P7-G): winners of closed pitch days of the institution whose
 * journey the student made public. Cards carry no personal names: venture, tagline, pitch day, rank and the social
 * enterprise badge. Most recent pitch day first, then by rank.
 */
final class PublicIncubator
{
    /**
     * @return list<array<string, mixed>>
     */
    public function winners(int $institutionId, Locale $locale, int $limit): array
    {
        /** @var Collection<int, PitchEntry> $entries */
        $entries = CurrentInstitution::instance()->runUnrestricted(fn (): Collection => PitchEntry::query()
            ->select('pitch_entries.*')
            ->join('pitch_days', 'pitch_days.id', '=', 'pitch_entries.pitch_day_id')
            ->where('pitch_entries.is_winner', true)
            ->where('pitch_days.institution_id', $institutionId)
            ->where('pitch_days.status', PitchDayStatus::Closed->value)
            ->whereNull('pitch_days.deleted_at')
            ->whereHas('journey', fn (Builder $query): Builder => $query
                ->withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where('institution_id', $institutionId)
                ->where('is_public', true))
            ->with([
                'journey' => fn ($query) => $query->withoutGlobalScopes(),
                'pitchDay' => fn ($query) => $query->withoutGlobalScopes(),
            ])
            ->orderByDesc('pitch_days.held_on')
            ->orderBy('pitch_entries.rank')
            ->orderBy('pitch_entries.id')
            ->limit(max(1, $limit))
            ->get());

        $cards = [];

        foreach ($entries as $entry) {
            $journey = $entry->journey;
            $day = $entry->pitchDay;

            if ($journey === null || $day === null) {
                continue;
            }

            $cards[] = [
                'uuid' => $entry->uuid,
                'venture' => (string) $journey->venture_name,
                'tagline' => $journey->tagline,
                'pitch_day' => $day->title,
                'held_on' => $day->held_on->locale($locale->carbonLocale())->translatedFormat('j F Y'),
                'rank' => $entry->rank,
                'is_social_enterprise' => $journey->is_social_enterprise,
            ];
        }

        return $cards;
    }
}
