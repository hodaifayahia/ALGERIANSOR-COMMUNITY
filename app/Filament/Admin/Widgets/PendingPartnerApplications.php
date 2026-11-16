<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\PartnerApplications\Actions\PartnerApplicationActions;
use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use App\Models\PartnerApplication;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Partner applications awaiting a decision, oldest first, for the administrators who review them
 * (Approve:PartnerApplication). Applications are platform-level, so the list never depends on an institution view.
 */
class PendingPartnerApplications extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && $user->checkPermissionTo('Approve:PartnerApplication')
            && $user->can('viewAny', PartnerApplication::class);
    }

    protected function makeTable(): Table
    {
        return parent::makeTable()->heading(__('partners.widgets.pending.heading'));
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => PartnerApplication::query()->pending())
            ->heading(__('partners.widgets.pending.heading'))
            ->description(__('partners.widgets.pending.description'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('created_at')->orderBy('id'))
            ->columns([
                TextColumn::make('organization_name')
                    ->label(__('models.attributes.organization_name'))
                    ->description(fn (PartnerApplication $record): string => $record->organization_type->getLabel())
                    ->wrap(),
                TextColumn::make('contact_name')
                    ->label(__('models.attributes.contact_name'))
                    ->description(fn (PartnerApplication $record): string => $record->contact_email),
                TextColumn::make('created_at')
                    ->label(__('partners.widgets.pending.waiting_since'))
                    ->since()
                    ->isoDateTimeTooltip(),
            ])
            ->recordActions([
                PartnerApplicationActions::approve()->iconButton(),
                PartnerApplicationActions::reject()->iconButton(),
                Action::make('view')
                    ->label(__('partners.widgets.pending.open'))
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->color('gray')
                    ->authorize('view')
                    ->url(fn (PartnerApplication $record): string => PartnerApplicationResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateIcon(Heroicon::OutlinedInboxArrowDown)
            ->emptyStateHeading(__('partners.widgets.pending.empty_heading'))
            ->emptyStateDescription(__('partners.widgets.pending.empty_description'));
    }
}
