<?php

namespace App\Filament\Admin\Resources\Agreements;

use App\Filament\Admin\Resources\Agreements\Pages\CreateAgreement;
use App\Filament\Admin\Resources\Agreements\Pages\EditAgreement;
use App\Filament\Admin\Resources\Agreements\Pages\ListAgreements;
use App\Filament\Admin\Resources\Agreements\Pages\ViewAgreement;
use App\Filament\Admin\Resources\Agreements\Schemas\AgreementForm;
use App\Filament\Admin\Resources\Agreements\Schemas\AgreementInfolist;
use App\Filament\Admin\Resources\Agreements\Tables\AgreementsTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\Agreement;
use App\Models\User;
use App\Support\Partners\AgreementRegistry;
use App\Support\Partners\AgreementsException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * The agreements registry (Phase 8 contract §8.2, ADR P8-D): CRUD, signed PDF, the ASR (primary) agreement.
 * Authorised by AgreementPolicy (`*:Agreement`); institution administrators only see (read-only) the agreements linked
 * to their institution.
 */
class AgreementResource extends Resource
{
    protected static ?string $model = Agreement::class;

    protected static ?string $slug = 'agreements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Partnerships;

    protected static ?int $navigationSort = 20;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.agreement.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.agreement.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.agreements');
    }

    public static function form(Schema $schema): Schema
    {
        return AgreementForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AgreementInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AgreementsTable::configure($table);
    }

    /**
     * Institution administrators list only the agreements linked to their institution (ADR P8-A).
     *
     * @return Builder<Agreement>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Agreement> $query */
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user instanceof User && ! $user->canAccessAllInstitutions()) {
            $user->institution_id === null
                ? $query->whereRaw('1 = 0')
                : $query->where('institution_id', $user->institution_id);
        }

        return $query;
    }

    /**
     * Deleted agreements stay reachable for restoring them (TrashedFilter, record pages).
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * "Set as ASR agreement" (ADR P8-D): AgreementRegistry::markPrimary(), refusals shown as a danger notification.
     */
    public static function markPrimaryAction(): Action
    {
        return Action::make('markPrimary')
            ->label(__('agreements.actions.mark_primary'))
            ->icon(Heroicon::OutlinedStar)
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription(__('agreements.actions.mark_primary_confirm'))
            ->visible(fn (Agreement $record): bool => ! $record->is_primary && (auth()->user()?->can('markPrimary', $record) ?? false))
            ->action(function (Agreement $record, AgreementRegistry $registry): void {
                $user = auth()->user();

                if (! $user instanceof User) {
                    return;
                }

                try {
                    $registry->markPrimary($user, $record);
                } catch (AgreementsException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(__('agreements.actions.mark_primary_done'))->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAgreements::route('/'),
            'create' => CreateAgreement::route('/create'),
            'view' => ViewAgreement::route('/{record}'),
            'edit' => EditAgreement::route('/{record}/edit'),
        ];
    }
}
