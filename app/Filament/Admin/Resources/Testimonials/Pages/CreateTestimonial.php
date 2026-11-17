<?php

namespace App\Filament\Admin\Resources\Testimonials\Pages;

use App\Enums\TestimonialStatus;
use App\Filament\Admin\Resources\Testimonials\TestimonialResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

/**
 * A new testimonial always starts pending: it is published only through the review action, once consent is recorded.
 */
class CreateTestimonial extends CreateRecord
{
    protected static string $resource = TestimonialResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = TestimonialStatus::Pending;

        if (filled($data['consent_given_at'] ?? null)) {
            $data['consent_recorded_by'] = Filament::auth()->id();
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
