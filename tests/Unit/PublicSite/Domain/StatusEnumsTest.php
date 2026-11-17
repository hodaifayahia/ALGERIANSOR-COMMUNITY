<?php

use App\Enums\AgreementStatus;
use App\Enums\ContactMessageStatus;
use App\Enums\ConversionEventType;
use App\Enums\MediaMentionKind;
use App\Enums\TeamGroup;
use App\Enums\TestimonialStatus;

/*
 * Business helpers of the Phase 3 status enums (contract §2.1).
 */

test('only approved testimonials are public', function (): void {
    foreach (TestimonialStatus::cases() as $status) {
        expect($status->isPublic())->toBe($status === TestimonialStatus::Approved);
    }
});

test('new and in-progress contact messages are open', function (): void {
    foreach (ContactMessageStatus::cases() as $status) {
        expect($status->isOpen())->toBe(in_array($status, [ContactMessageStatus::New, ContactMessageStatus::InProgress], true));
    }
});

test('signed and active agreements require their signing details', function (): void {
    foreach (AgreementStatus::cases() as $status) {
        expect($status->requiresSigningDetails())->toBe(in_array($status, [AgreementStatus::Signed, AgreementStatus::Active], true));
    }
});

test('the browser may report only page views, hero impressions and CTA clicks', function (): void {
    foreach (ConversionEventType::cases() as $type) {
        $expected = $type === ConversionEventType::PageView
            || $type === ConversionEventType::HeroImpression
            || str_starts_with($type->value, 'cta_');

        expect($type->isClientReportable())->toBe($expected, $type->value);
    }
});

test('media mention kinds map to the icons of the catalogue', function (): void {
    expect(array_map(fn (MediaMentionKind $kind): string => $kind->icon(), MediaMentionKind::cases()))
        ->toBe(['newspaper', 'globe', 'presentation', 'radio-tower', 'message-circle']);
});

test('the company team comes before the university coordinators', function (): void {
    expect(TeamGroup::Community->order())->toBeLessThan(TeamGroup::University->order());
});
