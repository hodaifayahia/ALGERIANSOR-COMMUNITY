<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\Users\Actions\UserActions;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Accounts awaiting approval, oldest first, with approve / reject right in the row.
 * Shown to members who may list accounts and approve them.
 */
class PendingApprovals extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && $user->can('viewAny', User::class)
            && $user->checkPermissionTo('Approve:User');
    }

    protected function makeTable(): Table
    {
        return parent::makeTable()->heading(__('admin.widgets.pending_approvals.heading'));
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => User::query()->pending()->with(['roles', 'media', 'profile.faculty']))
            ->heading(__('admin.widgets.pending_approvals.heading'))
            ->description(__('admin.widgets.pending_approvals.description'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('created_at')->orderBy('id'))
            ->columns([
                ImageColumn::make('avatar')
                    ->label(__('models.attributes.avatar'))
                    ->state(fn (User $record): string => Filament::getUserAvatarUrl($record))
                    ->alt(fn (User $record): string => __('admin.users.columns.avatar_alt', ['name' => $record->display_name]))
                    ->circular()
                    ->imageSize(36),
                TextColumn::make('display_name')
                    ->label(__('models.attributes.display_name'))
                    ->state(fn (User $record): string => $record->display_name)
                    ->description(fn (User $record): string => $record->email),
                TextColumn::make('profile.member_type')
                    ->label(__('models.attributes.member_type'))
                    ->badge(),
                TextColumn::make('profile.faculty.name')->visibleFrom('md')
                    ->label(__('models.attributes.faculty'))
                    ->placeholder(__('admin.common.not_set'))
                    ->wrap(),
                TextColumn::make('created_at')->visibleFrom('md')
                    ->label(__('admin.widgets.pending_approvals.waiting_since'))
                    ->since()
                    ->isoDateTimeTooltip(),
            ])
            ->recordActions([
                UserActions::approve()->iconButton(),
                UserActions::reject()->iconButton(),
                Action::make('view')
                    ->label(__('admin.widgets.pending_approvals.open'))
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->color('gray')
                    ->authorize('view')
                    ->url(fn (User $record): string => UserResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateIcon(Heroicon::OutlinedCheckBadge)
            ->emptyStateHeading(__('admin.widgets.pending_approvals.empty_heading'))
            ->emptyStateDescription(__('admin.widgets.pending_approvals.empty_description'));
    }
}
