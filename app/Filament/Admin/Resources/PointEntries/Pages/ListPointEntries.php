<?php

namespace App\Filament\Admin\Resources\PointEntries\Pages;

use App\Enums\Role;
use App\Filament\Admin\Resources\PointEntries\PointEntryResource;
use App\Models\PointEntry;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Recognition\BadgeAwarder;
use App\Support\Recognition\PointsLedger;
use App\Support\Recognition\RecognitionException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/**
 * PointEntryResource page `index` (Phase 8 contract §8.2): the ledger and the "adjust points" action (member of the
 * current institution, ± points, reason) through PointsLedger::adjust(), followed by badge evaluation.
 */
class ListPointEntries extends ListRecords
{
    protected static string $resource = PointEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('adjust')
                ->label(__('recognition.points.adjust'))
                ->icon(Heroicon::OutlinedPlusCircle)
                ->visible(fn (): bool => (bool) auth()->user()?->can('create', PointEntry::class))
                ->schema([
                    Select::make('user_id')
                        ->label(__('recognition.leaderboard.member'))
                        ->required()
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => self::members()
                            ->where(fn (Builder $query) => $query
                                ->where('users.name', 'like', '%'.$search.'%')
                                ->orWhere('users.email', 'like', '%'.$search.'%'))
                            ->orderBy('users.name')
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(fn (User $user): array => [(int) $user->getKey() => $user->display_name])
                            ->all())
                        ->getOptionLabelUsing(fn (mixed $value): ?string => self::members()->whereKey((int) $value)->first()?->display_name),
                    TextInput::make('points')
                        ->label(__('models.attributes.points'))
                        ->helperText(__('recognition.points.points_help'))
                        ->required()
                        ->integer()
                        ->minValue(-10000)
                        ->maxValue(10000)
                        ->notIn(['0']),
                    Textarea::make('reason')
                        ->label(__('recognition.reason'))
                        ->required()
                        ->maxLength((int) config('asr.recognition.reason_max', 255))
                        ->rows(2),
                ])
                ->action(function (array $data): void {
                    $actor = auth()->user();
                    $member = self::members()->whereKey((int) ($data['user_id'] ?? 0))->first();

                    if (! $actor instanceof User) {
                        return;
                    }

                    try {
                        if (! $member instanceof User) {
                            throw RecognitionException::because('invalid_member');
                        }

                        app(PointsLedger::class)->adjust($actor, $member, (int) ($data['points'] ?? 0), (string) ($data['reason'] ?? ''));
                    } catch (RecognitionException|AuthorizationException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        return;
                    }

                    app(BadgeAwarder::class)->evaluate($member);

                    Notification::make()->success()->title(__('recognition.points.adjusted'))->send();
                }),
        ];
    }

    /**
     * Active students and teachers of the current institution (every institution for a national view).
     *
     * @return Builder<User>
     */
    private static function members(): Builder
    {
        $query = User::withoutInstitutionScope()
            ->active()
            ->role([Role::Student->value, Role::Teacher->value])
            ->whereNotNull('users.institution_id');

        $institutionId = CurrentInstitution::instance()->id();

        if ($institutionId !== null) {
            $query->where('users.institution_id', $institutionId);
        }

        return $query;
    }
}
