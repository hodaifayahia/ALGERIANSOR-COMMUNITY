<?php

namespace App\Filament\Admin\Resources\Testimonials\Tables;

use App\Enums\TestimonialAudience;
use App\Enums\TestimonialStatus;
use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Filament\Admin\Resources\Testimonials\Actions\TestimonialActions;
use App\Models\Testimonial;
use App\Support\PublicSite\ContentVersion;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Testimonials to review and order: featured first, then the public order. Drag and drop reorders them; reordering
 * writes `sort_order` without model events, so it bumps the public content version itself.
 */
class TestimonialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('media'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id'))
            ->reorderable('sort_order')
            ->afterReordering(function (): void {
                ContentVersion::bump();
            })
            ->columns([
                ImageColumn::make('photo')
                    ->label(__('models.attributes.photo'))
                    ->state(fn (Testimonial $record): ?string => self::photoUrl($record))
                    ->circular()
                    ->imageSize(40)
                    ->toggleable(),
                TextColumn::make('author_name')
                    ->label(__('models.attributes.author_name'))
                    ->description(fn (Testimonial $record): ?string => filled($record->author_role) ? $record->author_role : null)
                    ->weight(FontWeight::Medium)
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableSearch::apply($query, ['author_name', 'quote'], $search))
                    ->wrap(),
                TextColumn::make('quote')
                    ->label(__('models.attributes.quote'))
                    ->limit(80)
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('audience')
                    ->label(__('models.attributes.audience'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('models.attributes.status'))
                    ->badge()
                    ->sortable(),
                IconColumn::make('consent_given_at')
                    ->label(__('site-content.testimonials.fields.consent'))
                    ->state(fn (Testimonial $record): bool => $record->hasConsent())
                    ->boolean()
                    ->falseColor('danger')
                    ->alignCenter(),
                IconColumn::make('is_featured')
                    ->label(__('models.attributes.is_featured'))
                    ->boolean()
                    ->falseColor('gray')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('models.attributes.updated_at'))
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('models.attributes.status'))
                    ->options(TestimonialStatus::class),
                SelectFilter::make('audience')
                    ->label(__('models.attributes.audience'))
                    ->options(TestimonialAudience::class),
                TernaryFilter::make('consent_given_at')
                    ->label(__('site-content.testimonials.fields.consent'))
                    ->nullable(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    TestimonialActions::approve(),
                    TestimonialActions::reject(),
                    TestimonialActions::archive(),
                    TestimonialActions::withdrawConsent(),
                    TestimonialActions::downloadConsentDocument(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ])
                    ->label(__('site-content.common.more_actions'))
                    ->tooltip(__('site-content.common.more_actions')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedChatBubbleBottomCenterText)
            ->emptyStateHeading(__('site-content.testimonials.empty_state.heading'))
            ->emptyStateDescription(__('site-content.testimonials.empty_state.description'));
    }

    protected static function photoUrl(Testimonial $record): ?string
    {
        $media = $record->getFirstMedia(Testimonial::PHOTO_COLLECTION);

        return $media !== null && $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : null;
    }
}
