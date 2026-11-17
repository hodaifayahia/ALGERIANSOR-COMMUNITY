<?php

namespace App\Filament\Admin\Resources\Testimonials\Pages;

use App\Enums\Locale;
use App\Enums\TestimonialStatus;
use App\Filament\Admin\Resources\Testimonials\Actions\TestimonialActions;
use App\Filament\Admin\Resources\Testimonials\TestimonialResource;
use App\Models\Testimonial;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Livewire\Attributes\Locked;

/**
 * Edit page of a testimonial, with the review and privacy actions in the header. Changing what the public reads (the
 * quote, the author's name, role or context, or the photo) of an approved testimonial sends it back to pending, so it
 * is reviewed again before it reappears (the change is in the audit trail). Recording a consent date stores who
 * recorded it.
 */
class EditTestimonial extends EditRecord
{
    protected static string $resource = TestimonialResource::class;

    /**
     * Translatable attributes whose change requires a new review.
     *
     * @var list<string>
     */
    public const array REVIEWED_ATTRIBUTES = ['author_name', 'author_role', 'context', 'quote'];

    protected bool $returnedToPending = false;

    /**
     * Media uuids of the photo when the form was filled.
     *
     * @var list<string>
     */
    #[Locked]
    public array $photoAtFill = [];

    protected function getHeaderActions(): array
    {
        return [
            $this->refreshing(TestimonialActions::approve()),
            $this->refreshing(TestimonialActions::reject()),
            ActionGroup::make([
                $this->refreshing(TestimonialActions::archive()),
                $this->refreshing(TestimonialActions::withdrawConsent()),
                TestimonialActions::downloadConsentDocument(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
                ->label(__('site-content.common.more_actions'))
                ->tooltip(__('site-content.common.more_actions')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();

        if (! $record instanceof Testimonial) {
            return $data;
        }

        if ($this->consentDateChanged($record, $data['consent_given_at'] ?? null)) {
            $data['consent_recorded_by'] = filled($data['consent_given_at'] ?? null) ? Filament::auth()->id() : null;
        }

        $this->returnedToPending = $record->status === TestimonialStatus::Approved
            && ($this->publicTextChanged($record, $data) || $this->photoChanged($record));

        if ($this->returnedToPending) {
            $data['status'] = TestimonialStatus::Pending;
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->afterFill();

        if ($this->returnedToPending) {
            Notification::make()
                ->warning()
                ->title(__('site-content.testimonials.returned_to_pending'))
                ->send();

            $this->returnedToPending = false;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function publicTextChanged(Testimonial $record, array $data): bool
    {
        foreach (self::REVIEWED_ATTRIBUTES as $attribute) {
            if (! array_key_exists($attribute, $data)) {
                continue;
            }

            if (self::normalized($data[$attribute]) !== self::normalized($record->getTranslations($attribute))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Remembers the photo shown when the form was filled.
     */
    protected function afterFill(): void
    {
        $record = $this->getRecord();

        $this->photoAtFill = $record instanceof Testimonial ? self::photoUuids($record) : [];
    }

    /**
     * A new upload or the removal of the photo since the form was filled. Filament stores a new upload while it reads
     * the form state, before mutateFormDataBeforeSave(), so the stored photos are compared with those at fill time.
     */
    protected function photoChanged(Testimonial $record): bool
    {
        $now = self::photoUuids($record);

        sort($now);
        $before = $this->photoAtFill;
        sort($before);

        return $now !== $before;
    }

    /**
     * @return list<string>
     */
    protected static function photoUuids(Testimonial $record): array
    {
        return $record->media()
            ->where('collection_name', Testimonial::PHOTO_COLLECTION)
            ->pluck('uuid')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->values()
            ->all();
    }

    protected function consentDateChanged(Testimonial $record, mixed $value): bool
    {
        $new = filled($value) ? CarbonImmutable::parse((string) $value)->format('Y-m-d H:i') : null;
        $old = $record->consent_given_at?->format('Y-m-d H:i');

        return $new !== $old;
    }

    /**
     * Filled translations, trimmed and in locale order, for comparison.
     *
     * @return array<string, string>
     */
    protected static function normalized(mixed $translations): array
    {
        $normalized = [];

        foreach (Locale::cases() as $locale) {
            $text = is_array($translations) ? ($translations[$locale->value] ?? null) : null;

            if (is_string($text) && trim($text) !== '') {
                $normalized[$locale->value] = trim($text);
            }
        }

        return $normalized;
    }

    /**
     * Reloads the record and the form after a transition, so the page shows the new status.
     */
    protected function refreshing(Action $action): Action
    {
        return $action->after(function (): void {
            $this->getRecord()->refresh();
            $this->fillForm();
        });
    }
}
