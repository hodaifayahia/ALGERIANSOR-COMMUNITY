<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Enums\AccountStatus;
use App\Enums\MemberType;
use App\Filament\Admin\Resources\Users\Actions\UserActions;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Members list with quick tabs (pending approvals, teachers, students, staff, alumni, suspended accounts).
 */
class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UserActions::export(),
            CreateAction::make()
                ->icon(Heroicon::OutlinedUserPlus),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('admin.users.tabs.all')),
            'pending' => Tab::make(__('admin.users.tabs.pending'))
                ->icon(Heroicon::OutlinedClock)
                ->badge(fn (): ?int => ($count = User::query()->pending()->count()) > 0 ? $count : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', AccountStatus::Pending->value))
                ->excludeQueryWhenResolvingRecord(),
            'teachers' => Tab::make(__('admin.users.tabs.teachers'))
                ->icon(Heroicon::OutlinedPresentationChartBar)
                ->modifyQueryUsing(fn (Builder $query): Builder => static::whereMemberType($query, MemberType::Teacher)),
            'students' => Tab::make(__('admin.users.tabs.students'))
                ->icon(Heroicon::OutlinedAcademicCap)
                ->modifyQueryUsing(fn (Builder $query): Builder => static::whereMemberType($query, MemberType::Student)),
            'staff' => Tab::make(__('admin.users.tabs.staff'))
                ->icon(Heroicon::OutlinedBriefcase)
                ->modifyQueryUsing(fn (Builder $query): Builder => static::whereMemberType($query, MemberType::Staff)),
            'alumni' => Tab::make(__('admin.users.tabs.alumni'))
                ->icon(Heroicon::OutlinedCheckBadge)
                ->modifyQueryUsing(fn (Builder $query): Builder => static::whereMemberType($query, MemberType::Alumni)),
            'suspended' => Tab::make(__('admin.users.tabs.suspended'))
                ->icon(Heroicon::OutlinedNoSymbol)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', AccountStatus::Suspended->value))
                ->excludeQueryWhenResolvingRecord(),
        ];
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    protected static function whereMemberType(Builder $query, MemberType $memberType): Builder
    {
        return $query->whereHas('profile', fn (Builder $profile): Builder => $profile->where('member_type', $memberType->value));
    }
}
