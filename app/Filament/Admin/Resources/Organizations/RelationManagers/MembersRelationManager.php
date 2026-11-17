<?php

namespace App\Filament\Admin\Resources\Organizations\RelationManagers;

use App\Enums\OrganizationMemberRole;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Partner accounts of the organisation: a read-only list (name, e-mail, role in the organisation, last sign-in).
 * Shown to national administrators only: partner accounts are institution-less and managed nationally
 * (User::canManageAccountOf). Inviting more members to an organisation is a later phase.
 */
class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedUsers;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->canAccessAllInstitutions();
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('partners.organizations.members.title');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (User $record): string => $record->display_name)
            ->columns([
                TextColumn::make('display_name')
                    ->label(__('models.attributes.display_name'))
                    ->state(fn (User $record): string => $record->display_name)
                    ->weight(FontWeight::Medium),
                TextColumn::make('email')->visibleFrom('md')
                    ->label(__('models.attributes.email'))
                    ->copyable()
                    ->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('role')
                    ->label(__('partners.organizations.members.role'))
                    ->state(fn (User $record): ?OrganizationMemberRole => OrganizationMemberRole::tryFrom((string) $record->getAttribute('role')))
                    ->badge(),
                TextColumn::make('status')
                    ->label(__('models.attributes.status'))
                    ->badge(),
                TextColumn::make('last_login_at')->visibleFrom('md')
                    ->label(__('models.attributes.last_login_at'))
                    ->since()
                    ->isoDateTimeTooltip()
                    ->placeholder(__('partners.organizations.members.never_signed_in')),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading(__('partners.organizations.members.empty_heading'))
            ->emptyStateDescription(__('partners.organizations.members.empty_description'));
    }
}
