<?php

use App\Enums\PublicPageKey;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\ContactMessage;
use App\Models\ConversionEvent;
use App\Models\FaqItem;
use App\Models\NewsletterSubscriber;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Support\Institutions\CurrentInstitution;

/*
 * Activity entries of the public site are national-only (contract ADR P3-L, §2.3): institution_id stays null whoever
 * acts — a national admin switched to institution B or a signed-in member of B — and B's institution admin never sees
 * them.
 */

beforeEach(function (): void {
    $this->institutionB = createInstitution();
});

test('a national admin switched to institution B edits a FAQ item: the entry is national-only', function (): void {
    $faq = FaqItem::factory()->create();
    $this->actingAs(createUser(Role::Admin));
    CurrentInstitution::instance()->viewAs($this->institutionB->id);

    $faq->update(['question' => ['ar' => 'سؤال معدَّل؟', 'fr' => 'Question modifiée ?', 'en' => 'Edited question?']]);

    $entry = Activity::query()->withoutGlobalScopes()->where('subject_type', $faq->getMorphClass())->where('event', 'updated')->sole();

    expect($entry->institution_id)->toBeNull()
        ->and($entry->log_name)->toBe('website');

    $this->actingAs(createUser(Role::InstitutionAdmin, ['institution_id' => $this->institutionB->id]));

    expect(Activity::query()->whereKey($entry->id)->exists())->toBeFalse();
});

test('a section edit and a section reorder entry stay national-only', function (): void {
    $page = PublicPage::factory()->forKey(PublicPageKey::Home)->create();
    $section = PageSection::factory()->for($page, 'page')->create();
    $this->actingAs(createUser(Role::Admin));
    CurrentInstitution::instance()->viewAs($this->institutionB->id);

    $section->update(['is_visible' => false]);
    activity('website')->performedOn($page)->event('reordered')->withProperties(['page' => $page->uuid])->log('reordered');

    $entries = Activity::query()->withoutGlobalScopes()->whereIn('event', ['updated', 'reordered'])->get();

    expect($entries)->toHaveCount(2)
        ->and($entries->pluck('institution_id')->unique()->all())->toBe([null]);
});

test('a contact message written by a signed-in member of B is logged without institution', function (): void {
    $student = createUser(Role::Student, ['institution_id' => $this->institutionB->id]);
    $this->actingAs($student);

    expect(CurrentInstitution::instance()->id())->toBe($this->institutionB->id);

    $message = ContactMessage::factory()->create(['user_id' => $student->id]);
    $entry = Activity::query()->withoutGlobalScopes()->where('subject_type', $message->getMorphClass())->sole();

    expect($entry->institution_id)->toBeNull()
        ->and($entry->log_name)->toBe('engagement')
        ->and($entry->attribute_changes?->toArray())->toBe(['attributes' => ['status' => 'new', 'assigned_to' => null]]);
});

test('subject-less entries of the platform logs are national-only, other logs keep the member institution', function (): void {
    $this->actingAs(createUser(Role::Student, ['institution_id' => $this->institutionB->id]));

    foreach (config('asr.activity.platform_logs') as $log) {
        activity($log)->log('platform '.$log);
    }

    activity()->log('member action');

    $entries = Activity::query()->withoutGlobalScopes()->pluck('institution_id', 'description');

    foreach (config('asr.activity.platform_logs') as $log) {
        expect($entries['platform '.$log])->toBeNull();
    }

    expect($entries['member action'])->toBe($this->institutionB->id);
});

test('contact messages never copy the message into the audit trail', function (): void {
    $this->actingAs(createUser(Role::Admin));
    $message = ContactMessage::factory()->create();

    $message->update(['message' => 'Changed text', 'admin_note' => 'Called back']);

    expect(Activity::query()->withoutGlobalScopes()->where('subject_type', $message->getMorphClass())->where('event', 'updated')->exists())->toBeFalse();
});

test('newsletter subscribers and conversion events are not logged', function (): void {
    $this->actingAs(createUser(Role::Admin));

    $subscriber = NewsletterSubscriber::factory()->create();
    $event = ConversionEvent::factory()->create();
    $subscriber->delete();

    expect(Activity::query()->withoutGlobalScopes()->whereIn('subject_type', [$subscriber->getMorphClass(), $event->getMorphClass()])->exists())->toBeFalse();
});
