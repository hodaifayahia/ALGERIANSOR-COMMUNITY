<?php

use App\Enums\ContactCategory;
use App\Enums\ContactMessageStatus;
use App\Enums\ConversionEventType;
use App\Enums\Locale;
use App\Enums\Role;
use App\Http\Controllers\PublicSite\ContactMessageController;
use App\Models\Activity;
use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\PublicSite\NewContactMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\PublicSite\Engagement\Support\FakeConversionRecorder;

/*
 * The public contact form (Phase 3 contract §8.1): validation, consent version, honeypot, rate limit, the admin
 * notification sent only to the members who read the inbox, and the `contact_submitted` conversion.
 */

/**
 * A complete, valid contact submission (fictional sender).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function contactPayload(array $overrides = []): array
{
    return array_merge([
        'name' => '  Amina   Test ',
        'email' => 'amina.test@example.com',
        'phone' => '0661 23 45 67',
        'organization' => 'Association de démonstration',
        'category' => ContactCategory::Partnership->value,
        'subject' => 'Une question sur le programme',
        'message' => 'Bonjour, je voudrais en savoir plus sur le programme.',
        'consent' => true,
        'hp_field' => '',
    ], $overrides);
}

beforeEach(function (): void {
    $this->recorder = FakeConversionRecorder::bind();
});

it('stores a message with the consent version and the page language, then goes back with the confirmation', function (): void {
    $this->get('/fr/contact')->assertOk();

    $this->from('/fr/contact')
        ->post('/contact', contactPayload())
        ->assertRedirect('/fr/contact')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', __('engagement.contact.success'));

    $message = ContactMessage::query()->sole();

    expect($message->name)->toBe('Amina Test')
        ->and($message->email)->toBe('amina.test@example.com')
        ->and($message->phone)->toBe('0661234567')
        ->and($message->category)->toBe(ContactCategory::Partnership)
        ->and($message->status)->toBe(ContactMessageStatus::New)
        ->and($message->consent_version)->toBe(config('asr.privacy.contact_consent_version'))
        ->and($message->consented_at)->not->toBeNull()
        ->and($message->user_id)->toBeNull()
        ->and($message->locale)->toBe(Locale::Fr)
        ->and($this->recorder->types())->toBe([ConversionEventType::ContactSubmitted]);
});

it('links the message to the signed-in member', function (): void {
    $student = createUser(Role::Student);

    $this->actingAs($student)->from('/contact')->post('/contact', contactPayload())->assertSessionHasNoErrors();

    expect(ContactMessage::query()->sole()->user_id)->toBe($student->id);
});

it('stores no IP address and no user agent', function (): void {
    $this->withHeader('User-Agent', 'Mozilla/5.0 test-agent')->from('/contact')->post('/contact', contactPayload());

    $row = (array) DB::table('contact_messages')->first();

    expect(json_encode($row))->not->toContain('127.0.0.1')->not->toContain('test-agent');
});

it('validates the form', function (array $overrides, array $errors): void {
    $this->from('/contact')->post('/contact', contactPayload($overrides))->assertSessionHasErrors($errors);

    expect(ContactMessage::query()->count())->toBe(0)
        ->and($this->recorder->events)->toBe([]);
})->with([
    'missing name' => [['name' => ''], ['name']],
    'invalid email' => [['email' => 'not-an-email'], ['email']],
    'unknown topic' => [['category' => 'gossip'], ['category']],
    'missing subject' => [['subject' => ''], ['subject']],
    'message too short' => [['message' => 'Bonjour'], ['message']],
    'message too long' => [['message' => str_repeat('a', 5001)], ['message']],
    'phone not Algerian' => [['phone' => '+33 6 12 34 56 78'], ['phone']],
    'no consent' => [['consent' => false], ['consent']],
]);

it('explains a missing consent in the visitor language', function (): void {
    $this->from('/contact')->post('/contact', contactPayload(['consent' => false]))
        ->assertSessionHasErrors(['consent' => __('engagement.contact.validation.consent')]);
});

it('drops a submission that fills the honeypot with the same answer and stores nothing', function (): void {
    Notification::fake();
    createUser(Role::Admin);

    $this->from('/contact')
        ->post('/contact', contactPayload(['hp_field' => 'https://spam.example.com', 'message' => 'x']))
        ->assertRedirect('/contact')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', __('engagement.contact.success'));

    expect(ContactMessage::query()->count())->toBe(0)
        ->and($this->recorder->events)->toBe([]);

    Notification::assertNothingSent();
});

it('goes back with the translated rate-limit error after three messages in a minute', function (): void {
    foreach (range(1, 3) as $attempt) {
        $this->from('/contact')->post('/contact', contactPayload(['email' => "sender{$attempt}@example.com"]))->assertSessionHasNoErrors();
    }

    $this->from('/contact')
        ->post('/contact', contactPayload())
        ->assertRedirect('/contact')
        ->assertSessionHasErrors(['message' => __('engagement.errors.rate_limited')]);

    expect(ContactMessage::query()->count())->toBe(3);
});

it('notifies only the active members who may read contact messages', function (): void {
    Notification::fake();

    $admin = createUser(Role::Admin);
    $inactiveAdmin = createUser(Role::Admin);
    $inactiveAdmin->delete();
    $institutionAdmin = createUser(Role::InstitutionAdmin);
    $mediaCell = createUser(Role::MediaCell);
    $teacher = createUser(Role::Teacher);

    $this->from('/contact')->post('/contact', contactPayload())->assertSessionHasNoErrors();

    $message = ContactMessage::query()->sole();

    Notification::assertSentTo($admin, NewContactMessage::class, fn (NewContactMessage $notification): bool => $notification->message->is($message));
    Notification::assertNotSentTo([$institutionAdmin, $mediaCell, $teacher, $inactiveAdmin], NewContactMessage::class);
});

it('tells the national administrator, not the institution administrator, when a student of institution B writes', function (): void {
    $admin = createUser(Role::Admin);
    $institutionB = createInstitution();
    $adminOfB = createUser(Role::InstitutionAdmin, ['institution_id' => $institutionB->id]);
    $studentOfB = createUser(Role::Student, ['institution_id' => $institutionB->id]);

    $this->actingAs($studentOfB)->from('/contact')->post('/contact', contactPayload())->assertSessionHasNoErrors();

    $message = ContactMessage::query()->sole();
    $entry = $admin->notifications()->sole();

    expect($message->user_id)->toBe($studentOfB->id)
        ->and($entry->type)->toBe(NewContactMessage::class)
        ->and(data_get($entry->data, 'viewData.'.NewContactMessage::UUID_KEY))->toBe($message->uuid)
        ->and(data_get($entry->data, 'body'))->not->toContain($message->message)
        ->and($adminOfB->notifications()->count())->toBe(0)
        ->and(ContactMessageController::recipients()->modelKeys())->toBe([$admin->id]);

    $created = Activity::query()->withoutGlobalScopes()
        ->where('subject_type', $message->getMorphClass())
        ->where('subject_id', $message->id)
        ->sole();

    expect($created->institution_id)->toBeNull()
        ->and(json_encode($created->attribute_changes))->not->toContain($message->message);
});

it('lets the members who read the inbox open the message from the notification', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->from('/contact')->post('/contact', contactPayload())->assertSessionHasNoErrors();

    $url = data_get($admin->notifications()->sole()->data, 'actions.0.url');

    expect($url)->toContain('/admin/contact-messages/'.ContactMessage::query()->sole()->uuid);
});

it('shows a name written as HTML as plain text in the administrators’ notification drawer', function (): void {
    $admin = createUser(Role::Admin);
    $name = '<img src="https://e.example/t.gif"><a href="https://e.example/x" style="position:fixed;inset:0;z-index:9999">open</a>';

    $this->from('/contact')->post('/contact', contactPayload(['name' => $name]))->assertSessionHasNoErrors();

    $body = (string) data_get($admin->notifications()->sole()->data, 'body');
    $drawerHtml = (string) str($body)->sanitizeHtml();

    expect(ContactMessage::query()->sole()->name)->toBe($name)
        ->and($body)->toContain('&lt;img')->not->toContain('<img')->not->toContain('<a ')
        ->and($drawerHtml)->not->toContain('<img')->not->toContain('<a ')->not->toContain('style="')
        ->and(html_entity_decode(strip_tags($drawerHtml), ENT_QUOTES | ENT_HTML5))->toContain($name);
});
