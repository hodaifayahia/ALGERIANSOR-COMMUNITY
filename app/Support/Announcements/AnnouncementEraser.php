<?php

namespace App\Support\Announcements;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Law 18-07 (ADR P56-M): erases a member's announcement reads (authored announcements stay, with a null author) and
 * exports the titles they acknowledged. Both run unrestricted (PurgeDeletedAccount, ExportPersonalData).
 */
final class AnnouncementEraser
{
    public function eraseMember(User $user): void
    {
        $userId = (int) $user->getKey();

        DB::transaction(function () use ($userId): void {
            AnnouncementRead::query()->where('user_id', $userId)->delete();

            Announcement::withoutInstitutionScope()
                ->withTrashed()
                ->where('author_id', $userId)
                ->update(['author_id' => null]);
        });
    }

    /**
     * @return array{acknowledged: list<array{title: string|null, acknowledged_at: string|null}>, read_count: int}
     */
    public function exportMember(User $user): array
    {
        $reads = AnnouncementRead::query()
            ->with(['announcement' => fn ($query) => $query->withoutGlobalScopes()])
            ->where('user_id', $user->getKey())
            ->orderBy('id')
            ->get();

        return [
            'acknowledged' => $reads
                ->filter(fn (AnnouncementRead $read): bool => $read->acknowledged_at !== null)
                ->map(fn (AnnouncementRead $read): array => [
                    'title' => $read->announcement?->title,
                    'acknowledged_at' => $read->acknowledged_at?->format(DATE_ATOM),
                ])
                ->values()
                ->all(),
            'read_count' => $reads->count(),
        ];
    }
}
