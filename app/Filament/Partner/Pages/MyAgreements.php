<?php

namespace App\Filament\Partner\Pages;

use App\Filament\Admin\Resources\Agreements\Schemas\AgreementInfolist;
use App\Filament\Partner\Support\PartnerContext;
use App\Models\Agreement;
use App\Policies\AgreementPolicy;
use App\Support\Campus\CampusParticipation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The agreements of the partner's organisation (Phase 8 contract §8.1, ADR P8-C): read-only list, details in a
 * slide-over and the signed copy through the authorised download route, never the responsible persons; while the
 * `agreements` module is on. Agreements are platform-level, so the query is limited to the organisation explicitly.
 */
class MyAgreements extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'agreements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.partner.agreements.my-agreements';

    public static function canAccess(): bool
    {
        $partner = PartnerContext::partner();

        return $partner !== null
            && $partner->isActive()
            && CampusParticipation::featureOn(AgreementPolicy::FEATURE)
            && PartnerContext::organization() !== null;
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.my_agreements');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.my_agreements');
    }

    public function getSubheading(): string
    {
        return __('agreements.partner.subheading');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Agreement::query()
                ->forOrganization((int) PartnerContext::organization()?->getKey())
                ->with('media'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('start_date')->orderByDesc('id'))
            ->columns([
                TextColumn::make('title')
                    ->label(__('agreements.fields.title'))
                    ->weight('medium')
                    ->wrap(),
                TextColumn::make('type')->visibleFrom('md')
                    ->label(__('agreements.fields.type'))
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label(__('agreements.fields.status'))
                    ->badge(),
                TextColumn::make('start_date')->visibleFrom('md')
                    ->label(__('agreements.fields.start_date'))
                    ->isoDate('LL')
                    ->placeholder('—'),
                TextColumn::make('end_date')->visibleFrom('md')
                    ->label(__('agreements.fields.end_date'))
                    ->isoDate('LL')
                    ->placeholder('—'),
                TextColumn::make('reference')->visibleFrom('md')
                    ->label(__('agreements.fields.reference'))
                    ->placeholder('—')
                    ->toggleable(),
                IconColumn::make('has_document')->visibleFrom('md')
                    ->label(__('agreements.fields.document'))
                    ->state(fn (Agreement $record): bool => $record->hasDocument())
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedPaperClip)
                    ->falseIcon(Heroicon::OutlinedMinus)
                    ->falseColor('gray')
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('view')
                    ->label(__('agreements.actions.view'))
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->slideOver()
                    ->modalHeading(fn (Agreement $record): string => (string) $record->title)
                    ->modalSubmitAction(false)
                    ->authorize(fn (Agreement $record): bool => auth()->user()?->can('viewOwn', $record) ?? false)
                    ->schema([
                        Section::make(__('agreements.sections.details'))
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                TextEntry::make('status')->label(__('agreements.fields.status'))->badge(),
                                TextEntry::make('type')->label(__('agreements.fields.type'))->badge()->placeholder('—'),
                                TextEntry::make('reference')->label(__('agreements.fields.reference'))->placeholder('—'),
                                TextEntry::make('signed_at')->label(__('agreements.fields.signed_at'))->isoDate('LL')->placeholder('—'),
                                TextEntry::make('start_date')->label(__('agreements.fields.start_date'))->isoDate('LL')->placeholder('—'),
                                TextEntry::make('end_date')->label(__('agreements.fields.end_date'))->isoDate('LL')->placeholder('—'),
                                TextEntry::make('objectives')
                                    ->label(__('agreements.fields.objectives'))
                                    ->placeholder('—')
                                    ->columnSpanFull(),
                            ]),
                        ...AgreementInfolist::details(withInternal: false),
                    ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedDocumentText)
            ->emptyStateHeading(__('agreements.partner.empty.heading'))
            ->emptyStateDescription(__('agreements.partner.empty.description'));
    }
}
