<?php

use App\Actions\Account\DeleteAccount;
use App\Actions\Account\ExportPersonalData;
use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\Role;
use App\Enums\TestimonialStatus;
use App\Models\Activity;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Testimonial;
use App\Notifications\PublicSite\NewContactMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/*
 * Law 18-07 follow-through of the public site (Phase 3 contract §8.5): deleting an account archives the member's
 * testimonials and deletes their photos; the purge erases the testimonials (with their consent documents), the
 * contact messages and the newsletter address linked by account or e-mail; the personal data export includes them.
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
});

it('archives the member testimonials and deletes their photos when the account is deleted', function (): void {
    $student = createUser(Role::Student);
    $testimonial = Testimonial::factory()->approved()->create(['user_id' => $student->id, 'is_featured' => true]);
    $testimonial->addMedia(UploadedFile::fake()->image('photo.jpg', 600, 600))->toMediaCollection(Testimonial::PHOTO_COLLECTION);
    $other = Testimonial::factory()->approved()->create();

    app(DeleteAccount::class)->handle($student);

    $testimonial->refresh();

    expect($testimonial->status)->toBe(TestimonialStatus::Archived)
        ->and($testimonial->is_featured)->toBeFalse()
        ->and($testimonial->getMedia(Testimonial::PHOTO_COLLECTION))->toHaveCount(0)
        ->and($other->fresh()->status)->toBe(TestimonialStatus::Approved);

    $entry = Activity::query()->withoutGlobalScopes()
        ->where('subject_type', $testimonial->getMorphClass())
        ->where('subject_id', $testimonial->id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($entry)->not->toBeNull()
        ->and($entry->institution_id)->toBeNull();
});

it('erases the member testimonials, contact messages and newsletter address when the account is purged', function (): void {
    $admin = createUser(Role::Admin);
    $student = createUser(Role::Student, ['email' => 'leaving.member@example.com']);

    $testimonial = Testimonial::factory()->approved()->create(['user_id' => $student->id]);
    $testimonial->addMedia(UploadedFile::fake()->createWithContent('consent.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n"))
        ->toMediaCollection(Testimonial::CONSENT_DOCUMENT_COLLECTION);
    $byAccount = ContactMessage::factory()->create(['user_id' => $student->id, 'email' => 'other@example.com']);
    $byEmail = ContactMessage::factory()->create(['email' => 'Leaving.Member@example.com']);
    $admin->notify(new NewContactMessage($byEmail));
    $someoneElse = ContactMessage::factory()->create(['email' => 'stranger@example.com']);
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'leaving.member@example.com']);
    NewsletterSubscriber::factory()->create(['email' => 'other.address@example.com', 'user_id' => $student->id]);
    $otherSubscriber = NewsletterSubscriber::factory()->create(['email' => 'stranger@example.com']);

    app(DeleteAccount::class)->handle($student);
    app(PurgeDeletedAccount::class)->handle($student->fresh());

    expect(Testimonial::withTrashed()->whereKey($testimonial->id)->exists())->toBeFalse()
        ->and(DB::table('media')->where('model_type', $testimonial->getMorphClass())->where('model_id', $testimonial->id)->exists())->toBeFalse()
        ->and(Activity::query()->withoutGlobalScopes()->where('subject_type', $testimonial->getMorphClass())->where('subject_id', $testimonial->id)->exists())->toBeFalse()
        ->and(ContactMessage::withTrashed()->whereKey([$byAccount->id, $byEmail->id])->count())->toBe(0)
        ->and(ContactMessage::query()->whereKey($someoneElse->id)->exists())->toBeTrue()
        ->and(NewsletterSubscriber::query()->pluck('id')->all())->toBe([$otherSubscriber->id])
        ->and(DB::table('notifications')->where('type', NewContactMessage::class)->count())->toBe(0);
});

it('includes the contact messages, the newsletter subscription and the testimonials in the personal data export', function (): void {
    $student = createUser(Role::Student, ['email' => 'curious.member@example.com']);

    ContactMessage::factory()->create(['user_id' => $student->id, 'subject' => 'Question signée', 'admin_note' => 'Note interne']);
    ContactMessage::factory()->create(['email' => 'CURIOUS.member@example.com', 'subject' => 'Question invitée']);
    ContactMessage::factory()->create(['email' => 'stranger@example.com', 'subject' => 'Autre personne']);
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'curious.member@example.com']);
    Testimonial::factory()->approved()->withConsent()->create([
        'user_id' => $student->id,
        'quote' => ['ar' => 'تجربة رائعة', 'fr' => 'Une belle expérience'],
    ]);

    $export = app(ExportPersonalData::class)->handle($student);

    expect($export['contact_messages'])->toHaveCount(2)
        ->and(collect($export['contact_messages'])->pluck('subject')->all())->toBe(['Question signée', 'Question invitée'])
        ->and(json_encode($export['contact_messages'], JSON_UNESCAPED_UNICODE))->not->toContain('Note interne')
        ->and($export['newsletter_subscriptions'])->toHaveCount(1)
        ->and($export['newsletter_subscriptions'][0])->toMatchArray(['email' => 'curious.member@example.com', 'status' => 'confirmed'])
        ->and($export['testimonials'])->toHaveCount(1)
        ->and($export['testimonials'][0]['quote'])->toBe(['ar' => 'تجربة رائعة', 'fr' => 'Une belle expérience'])
        ->and($export['testimonials'][0]['status'])->toBe('approved')
        ->and($export['testimonials'][0]['consent_given_at'])->not->toBeNull();
});

it('exports every newsletter subscription linked to the account or to its current e-mail address', function (): void {
    $student = createUser(Role::Student, ['email' => 'new.address@example.com']);

    // Subscribed while signed in under the previous account address, then the current address as a guest.
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'old.address@example.com', 'user_id' => $student->id]);
    NewsletterSubscriber::factory()->create(['email' => 'new.address@example.com']);
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'stranger@example.com']);

    $subscriptions = app(ExportPersonalData::class)->handle($student)['newsletter_subscriptions'];

    expect($subscriptions)->toHaveCount(2)
        ->and(array_column($subscriptions, 'email'))->toBe(['old.address@example.com', 'new.address@example.com'])
        ->and(array_column($subscriptions, 'status'))->toBe(['confirmed', 'pending'])
        ->and($subscriptions[0]['confirmed_at'])->not->toBeNull()
        ->and($subscriptions[1]['confirmed_at'])->toBeNull();
});

it('exports no subscription when the member never subscribed', function (): void {
    $student = createUser(Role::Student);

    $export = app(ExportPersonalData::class)->handle($student);

    expect($export['newsletter_subscriptions'])->toBe([])
        ->and($export['contact_messages'])->toBe([])
        ->and($export['testimonials'])->toBe([]);
});
