<?php

use App\Enums\AccountStatus;
use App\Enums\PartnershipInterest;
use App\Enums\Role;
use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use App\Models\PartnerApplication;
use App\Notifications\Partners\NewPartnerApplication;
use App\Notifications\Partners\PartnerApplicationReceived;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\PartnerApplications\Support\PartnerApplicationPayload;

/*
 * The two e-mails of a new partner application (Phase 2 contract §7.5): the applicant's acknowledgment with a working
 * withdrawal link, and the reviewers' notice. Reviewers are the active national administrators: never institution
 * administrators, even when the role editor gave them the approval permission (D3, D11).
 */

it('notifies the applicant and the active national administrators only', function (): void {
    Notification::fake();

    $national = createUser(Role::Admin);
    $otherNational = createUser(Role::Admin);
    $suspendedNational = createUser(Role::Admin, ['status' => AccountStatus::Suspended]);
    $institutionAdmin = createUser(Role::InstitutionAdmin);
    $institutionAdmin->roles->first()?->givePermissionTo('Approve:PartnerApplication');
    $otherInstitutionAdmin = createUser(Role::InstitutionAdmin, ['institution_id' => createInstitution()->id]);
    $teacher = createUser(Role::Teacher);
    $partner = createUser(Role::Partner);

    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid())
        ->assertSessionHasNoErrors();

    $application = PartnerApplication::sole();

    Notification::assertSentTo($application, PartnerApplicationReceived::class);
    Notification::assertSentTo(
        [$national, $otherNational],
        NewPartnerApplication::class,
        fn (NewPartnerApplication $notification, array $channels): bool => $notification->application->is($application)
            && $channels === ['database', 'mail'],
    );

    foreach ([$suspendedNational, $institutionAdmin, $otherInstitutionAdmin, $teacher, $partner] as $user) {
        Notification::assertNotSentTo($user, NewPartnerApplication::class);
    }
});

it('reaches the reviewers whoever submits the form', function (): void {
    Notification::fake();

    $national = createUser(Role::Admin);
    asInstitutionAdmin();

    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid())
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($national, NewPartnerApplication::class);
});

it('queues both notifications after the transaction commits', function (): void {
    expect(new PartnerApplicationReceived)
        ->toBeInstanceOf(ShouldQueue::class)
        ->afterCommit->toBeTrue()
        ->and(new NewPartnerApplication(PartnerApplication::factory()->create()))
        ->toBeInstanceOf(ShouldQueue::class)
        ->afterCommit->toBeTrue();
});

it('mails the acknowledgment to the contact address in the applicant language', function (): void {
    $application = PartnerApplication::factory()->create([
        'locale' => 'fr',
        'contact_email' => 'samira.test@example.com',
        'organization_name' => 'Coopérative de démonstration',
    ]);

    expect($application->routeNotificationForMail())->toBe('samira.test@example.com')
        ->and($application->preferredLocale())->toBe('fr')
        ->and((new PartnerApplicationReceived)->via($application))->toBe(['mail']);

    app()->setLocale('fr');
    $mail = (new PartnerApplicationReceived)->toMail($application);

    expect($mail->subject)->toBe(__('become-partner.mail.received.subject', [], 'fr'))
        ->and($mail->greeting)->toBe(__('become-partner.mail.greeting', ['name' => $application->contact_name], 'fr'))
        ->and(implode(' ', $mail->introLines))->toContain('Coopérative de démonstration')
        ->and($mail->actionText)->toBe(__('become-partner.mail.received.withdraw_action', [], 'fr'));
});

it('puts a working withdrawal link in the acknowledgment', function (): void {
    $application = PartnerApplication::factory()->create();

    $url = (string) (new PartnerApplicationReceived)->toMail($application)->actionUrl;

    expect($url)->toContain('/partners/applications/'.$application->uuid.'/withdraw')
        ->toContain('signature=')
        ->toContain('expires=');

    $this->get($url)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('partners/Withdraw')
            ->where('state', 'pending'));

    $this->travel((int) config('asr.partners.withdraw_link_days') + 1)->days();

    $this->get($url)->assertForbidden();
});

it('tells the reviewers about the organisation, not about the contact person', function (): void {
    $admin = createUser(Role::Admin);
    $application = PartnerApplication::factory()->create([
        'organization_name' => 'Coopérative de démonstration',
        'organization_type' => 'cooperative',
        'interests' => [PartnershipInterest::Sponsor, PartnershipInterest::Expertise],
        'contact_email' => 'samira.test@example.com',
        'contact_phone' => '+213 29 88 12 34',
    ]);

    app()->setLocale('en');
    $notification = new NewPartnerApplication($application);
    $mail = $notification->toMail($admin);
    $mailText = implode(' ', [...$mail->introLines, ...$mail->outroLines, (string) $mail->subject]);

    expect($mail->subject)->toBe(__('become-partner.mail.new.subject', ['organization' => 'Coopérative de démonstration']))
        ->and($mail->actionUrl)->toBe(PartnerApplicationResource::getUrl('index', panel: 'admin'))
        ->and($mailText)->toContain(__('enums.organization_type.cooperative'))
        ->toContain(__('enums.partnership_interest.sponsor'))
        ->toContain(__('enums.partnership_interest.expertise'))
        ->not->toContain('samira.test@example.com')
        ->not->toContain('+213');

    $database = $notification->toDatabase($admin);

    expect($database['title'])->toBe(__('become-partner.notifications.new.title'))
        ->and($database['body'])->toContain('Coopérative de démonstration')
        ->and($database['actions'][0]['url'])->toBe(PartnerApplicationResource::getUrl('index', panel: 'admin'))
        ->and($database['viewData'])->toBe(['partner_application_uuid' => $application->uuid, 'category' => 'administration']);
});

it('escapes an organisation name written as HTML, which the notification drawer renders as sanitised HTML', function (): void {
    $application = PartnerApplication::factory()->create([
        'organization_name' => '<a href="https://e.example/x" style="position:fixed;inset:0">Coop</a>',
    ]);

    $body = (string) (new NewPartnerApplication($application))->toDatabase(createUser(Role::Admin))['body'];

    expect($body)->toContain('&lt;a href=&quot;https://e.example/x&quot;')->not->toContain('<a ')
        ->and((string) str($body)->sanitizeHtml())->not->toContain('<a ');
});
