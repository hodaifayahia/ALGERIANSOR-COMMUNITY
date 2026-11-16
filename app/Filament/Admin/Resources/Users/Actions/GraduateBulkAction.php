<?php

namespace App\Filament\Admin\Resources\Users\Actions;

use App\Actions\Members\GraduateMember;
use App\Actions\Members\GraduationRefused;
use App\Models\User;
use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Graduate the selected students with one graduation year (ADR-045). Each record is authorised with
 * UserPolicy::graduate (`authorizeIndividualRecords('graduate')`): members who are not students, deleted accounts,
 * administrators and accounts of another institution are skipped, never graduated. Records are read in chunks of
 * one hundred, and the summary notification counts the graduated and skipped accounts.
 */
class GraduateBulkAction extends BulkAction
{
    public const int CHUNK_SIZE = 100;

    public static function getDefaultName(): ?string
    {
        return 'graduate';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('alumni.actions.graduate.bulk_label'))
            ->icon(Heroicon::OutlinedAcademicCap)
            ->color('primary')
            ->modalIcon(Heroicon::OutlinedAcademicCap)
            ->modalHeading(__('alumni.actions.graduate.bulk_modal_heading'))
            ->modalDescription(__('alumni.actions.graduate.bulk_modal_description'))
            ->modalSubmitActionLabel(__('alumni.actions.graduate.submit'))
            ->schema([
                GraduateAction::graduationYearField(),
            ])
            ->authorize(fn (): bool => GraduateAction::actor()->checkPermissionTo('Graduate:User'))
            ->authorizeIndividualRecords('graduate')
            ->chunkSelectedRecords(self::CHUNK_SIZE)
            ->action(function (Collection|LazyCollection $records, array $data): void {
                $graduateMember = app(GraduateMember::class);
                $actor = GraduateAction::actor();
                $graduationYear = (int) $data['graduation_year'];

                foreach ($records as $record) {
                    if (! $record instanceof User) {
                        continue;
                    }

                    try {
                        $graduateMember->handle($record, $graduationYear, $actor);
                    } catch (GraduationRefused|AuthorizationException) {
                        // Changed since the selection was authorised (e.g. graduated meanwhile): counted as skipped.
                        $this->reportBulkProcessingFailure();
                    }
                }
            })
            ->successNotificationTitle(fn (): string => __('alumni.actions.graduate.bulk_success', [
                'count' => $this->getTotalSelectedRecordsCount(),
            ]))
            ->failureNotificationTitle(fn (int $successCount, int $failureCount): string => $successCount > 0
                ? __('alumni.actions.graduate.bulk_partial', ['graduated' => $successCount, 'skipped' => $failureCount])
                : __('alumni.actions.graduate.bulk_none'))
            ->failureNotificationBody(__('alumni.actions.graduate.bulk_skipped_help'))
            ->deselectRecordsAfterCompletion();
    }
}
