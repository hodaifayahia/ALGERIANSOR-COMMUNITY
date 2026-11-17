<?php

use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\LeaderboardPeriod;
use App\Enums\Locale;
use App\Enums\NewsCategory;
use App\Enums\PointSource;
use App\Enums\ProjectStatus;
use App\Enums\TalentVisibility;
use App\Filament\Partner\Pages\MyAgreements;
use App\Filament\Shared\Pages\Talents\TalentDirectory as TalentDirectoryPage;
use App\Filament\Shared\Pages\Talents\TalentProfileView;
use App\Models\Agreement;
use App\Models\Badge;
use App\Models\Certificate;
use App\Models\Comment;
use App\Models\EventRegistration;
use App\Models\InitiativeVolunteer;
use App\Models\NewsletterIssue;
use App\Models\PointEntry;
use App\Models\Post;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Models\TalentProfile;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\VolunteerHour;
use App\Notifications\Certificates\CertificateIssued;
use App\Notifications\Recognition\BadgeEarned;
use App\Support\Certificates\CertificateIssuer;
use App\Support\Community\CommentService;
use App\Support\Events\RegistrationService;
use App\Support\Institutions\CurrentInstitution;
use App\Support\News\NewsService;
use App\Support\Newsletter\NewsletterSender;
use App\Support\Partners\AgreementRegistry;
use App\Support\Projects\ProjectWorkflow;
use App\Support\Recognition\Leaderboard;
use App\Support\Recognition\PointsLedger;
use App\Support\Talents\TalentDirectory;
use App\Support\Talents\TalentProfileService;
use App\Support\Volunteering\VolunteerHoursService;
use Database\Seeders\DemoAgreementSeeder;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Outreach\Support\OutreachWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Cross-track Phase 8 journeys (contract §13, integrator): a talent profile from its owner to a partner and /talents,
 * campus activity to points, badge and leaderboard, bulk certificates to /verify, news to /news and the home page, a
 * newsletter with its RFC 8058 headers, the partner's signed copy, the ASR agreement on the About page and the purge
 * of a student, through the real services. Public URLs are requested in Arabic (unprefixed) first.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = OutreachWorld::create();
});

/**
 * Runs a service call the way a panel page does: signed in as the actor, in the actor's institution context.
 */
function outreachJourneyAs(User $actor, Closure $callback): mixed
{
    actingAs($actor);
    CurrentInstitution::instance()->resolveFor($actor);

    return $callback();
}

/**
 * The Inertia props of a public page as unescaped JSON, to look for Arabic text.
 */
function outreachJourneyProps(string $url): string
{
    $page = get($url)->assertOk()->viewData('page');

    return (string) json_encode($page['props'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

it('publishes a talent profile that a partner finds in the directory and the public sees on /talents', function (): void {
    $w = $this->world;
    $student = $w->outsider['a'];

    $profile = outreachJourneyAs($student, fn (): TalentProfile => app(TalentProfileService::class)->save($student, [
        'headline' => 'مصمّمة واجهات ومتطوعة في محو الأمية الرقمية',
        'bio' => 'أحب تبسيط التقنية لكبار السن.',
        'categories' => ['design'],
        'skills' => ['تصميم الواجهات', 'Figma'],
        'links' => [],
        'is_open_to_opportunities' => true,
        'visibility' => TalentVisibility::Public->value,
        'public_consent' => true,
    ]));

    expect($profile->isPublic())->toBeTrue();

    $found = outreachJourneyAs($w->partner, fn (): array => app(TalentDirectory::class)
        ->search($w->partner, ['q' => 'Figma'])->pluck('uuid')->all());
    // Factory profiles may carry the same skill: the new profile is among the results, never a private one.
    expect($found)->toContain($profile->uuid)
        ->not->toContain($w->privateProfile['a']->uuid, $w->privateProfile['b']->uuid);

    get(TalentDirectoryPage::getUrl(panel: 'partner'))->assertOk()->assertSee('مصمّمة واجهات');
    get(TalentProfileView::getUrl(['profile' => $profile->uuid], panel: 'partner'))->assertOk()->assertDontSee($student->email);

    auth()->logout();

    get('/talents')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('talents/Index')
            ->where('talents', fn ($cards): bool => collect($cards)->contains('uuid', $profile->uuid)));

    outreachJourneyAs($student, fn () => app(TalentProfileService::class)->save($student, [
        'headline' => $profile->headline,
        'visibility' => TalentVisibility::Institution->value,
    ]));
    auth()->logout();

    expect((string) get('/talents')->getContent())->not->toContain($profile->uuid);
});

it('turns a check-in, approved hours and an accepted project into points, a badge, a notification and a rank', function (): void {
    $w = $this->world;
    $student = $w->publicStudent['a'];

    $registration = EventRegistration::factory()->create(['event_id' => $w->event['a']->getKey(), 'user_id' => $student->getKey()]);
    outreachJourneyAs($w->teacher['a'], fn () => app(RegistrationService::class)->checkIn($w->teacher['a'], $w->event['a'], $registration->ticket_code));

    InitiativeVolunteer::factory()->create(['initiative_id' => $w->initiative['a']->getKey(), 'user_id' => $student->getKey()]);
    $hour = VolunteerHour::factory()->create([
        'institution_id' => $w->a->getKey(),
        'initiative_id' => $w->initiative['a']->getKey(),
        'user_id' => $student->getKey(),
        'hours' => 3,
    ]);
    outreachJourneyAs($w->teacher['a'], fn () => app(VolunteerHoursService::class)->approve($w->teacher['a'], $hour));

    $project = Project::factory()->forInstitution($w->a)->withTeam($student)->underReview()->create();
    ProjectReview::factory()->submitted()->create(['project_id' => $project->getKey(), 'reviewer_id' => $w->teacher['a']->getKey()]);
    outreachJourneyAs($w->admin['a'], fn () => app(ProjectWorkflow::class)->decide($w->admin['a'], $project, ProjectStatus::Accepted, null));

    $sources = PointEntry::withoutInstitutionScope()->where('user_id', $student->getKey())->pluck('points', 'source')->all();
    expect($sources)->toEqual([
        PointSource::EventAttended->value => 10,
        PointSource::VolunteerHours->value => 15,
        PointSource::ProjectAccepted->value => 50,
    ])->and(app(PointsLedger::class)->total($student))->toBe(75);

    $initiator = Badge::query()->where('key', 'initiator')->sole();
    expect(UserBadge::query()->where('user_id', $student->getKey())->where('badge_id', $initiator->getKey())->exists())->toBeTrue();
    Notification::assertSentTo($student, BadgeEarned::class);

    $top = app(Leaderboard::class)->top($w->a->getKey(), LeaderboardPeriod::AllTime, 20);
    expect($top[0]['user_id'])->toBe($student->getKey())
        ->and($top[0]['points'])->toBe(75)
        ->and($top[0]['rank'])->toBe(1)
        ->and(collect($top)->pluck('user_id'))->not->toContain($w->owner['b']->getKey())
        ->and(app(Leaderboard::class)->rankOf($student, LeaderboardPeriod::AllTime))->toBe(1);
});

it('awards best-answer points through the community service and reverses them when the best answer is cleared', function (): void {
    $w = $this->world;
    $author = $w->teacher['a'];
    [$post, $comment] = CurrentInstitution::instance()->runUnrestricted(function () use ($w, $author): array {
        $post = Post::factory()->question()->create(['institution_id' => $w->a->getKey(), 'user_id' => $author->getKey()]);

        return [$post, Comment::factory()->create(['post_id' => $post->getKey(), 'institution_id' => $w->a->getKey(), 'user_id' => $w->owner['a']->getKey()])];
    });
    $bestAnswerEntries = fn (): int => PointEntry::withoutInstitutionScope()
        ->where('user_id', $w->owner['a']->getKey())
        ->where('source', PointSource::BestAnswer->value)
        ->count();

    outreachJourneyAs($author, fn () => app(CommentService::class)->markBestAnswer($author, $comment));
    expect($bestAnswerEntries())->toBe(1);

    outreachJourneyAs($author, fn () => app(CommentService::class)->clearBestAnswer($author, $post));
    expect($bestAnswerEntries())->toBe(0)
        ->and($comment->refresh()->best_answer_at)->toBeNull();
});

it('issues certificates in bulk, prints one and verifies it before and after its revocation', function (): void {
    $w = $this->world;
    $holder = $w->owner['a'];

    $issued = outreachJourneyAs($w->admin['a'], fn (): int => app(CertificateIssuer::class)->issueForEvent($w->admin['a'], $w->event['a']));
    expect($issued)->toBe(1);
    Notification::assertSentTo($holder, CertificateIssued::class);

    $certificate = Certificate::withoutInstitutionScope()->where('user_id', $holder->getKey())->sole();

    actingAs($holder);
    get(route('certificates.print', $certificate->uuid))->assertOk()->assertSee($certificate->code);
    actingAs($w->owner['b']);
    get(route('certificates.print', $certificate->uuid))->assertNotFound();
    auth()->logout();

    get('/verify/'.$certificate->code)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('verify/Show')
            ->where('result.status', 'valid')
            ->missing('result.holder_email'));

    outreachJourneyAs($w->admin['a'], fn () => app(CertificateIssuer::class)->revoke($w->admin['a'], $certificate, 'أُصدرت لحدث خاطئ'));
    auth()->logout();

    get('/verify/'.$certificate->code)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('result.status', 'revoked'));
});

it('publishes an article that appears on /news, its page and the news_social section of the home page', function (): void {
    $this->seed(PublicSiteSeeder::class);
    $w = $this->world;
    $news = app(NewsService::class);

    $post = outreachJourneyAs($w->mediaCell, fn () => $news->save($w->mediaCell, null, [
        'title' => ['ar' => 'قافلة تضامنية إلى القصور', 'fr' => 'Caravane solidaire vers les ksour'],
        'excerpt' => ['ar' => 'توزيع لوازم مدرسية على تلاميذ القصور.'],
        'body' => ['ar' => '<p>شارك ثلاثون طالبًا.</p><script>alert(1)</script>'],
        'slug' => '',
        'category' => NewsCategory::EventRecap->value,
        'is_featured' => true,
    ]));
    expect($post->isPublished())->toBeFalse();

    outreachJourneyAs($w->mediaCell, fn () => $news->publish($w->mediaCell, $post));
    auth()->logout();

    get('/news')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('news/Index')
            ->where('articles', fn ($articles): bool => collect($articles)->contains('slug', $post->slug)));

    expect(outreachJourneyProps('/news/'.$post->slug))->toContain('شارك ثلاثون طالبًا')->not->toContain('<script')
        ->and(outreachJourneyProps('/'))->toContain('/news/'.$post->slug);
});

it('sends a newsletter issue to the Arabic subscribers only, with the unsubscribe link and RFC 8058 headers', function (): void {
    $w = $this->world;
    [$arabic, $french, $unconfirmed] = $w->subscribers;
    $issue = NewsletterIssue::factory()->create(['locale' => Locale::Ar]);

    outreachJourneyAs($w->national, fn () => app(NewsletterSender::class)->send($w->national, $issue));

    $messages = collect(app('mail.manager')->mailer()->getSymfonyTransport()->messages())
        ->map(fn ($sent) => $sent->getOriginalMessage());
    $recipients = $messages->flatMap(fn ($message): array => array_map(fn ($address): string => $address->getAddress(), $message->getTo()))->all();

    expect($recipients)->toBe([$arabic->email])
        ->and($recipients)->not->toContain($french->email, $unconfirmed->email);

    $message = $messages->sole();
    expect($message->getHeaders()->get('List-Unsubscribe')?->getBodyAsString())->toBe('<'.$arabic->unsubscribeUrl().'>')
        ->and($message->getHeaders()->get('List-Unsubscribe-Post')?->getBodyAsString())->toBe('List-Unsubscribe=One-Click')
        ->and((string) $message->getHtmlBody())->toContain(e($arabic->unsubscribeUrl()));

    expect($issue->refresh()->sent_count)->toBe(1);
});

it('lets a partner list its agreements and download its own signed copy, never another one', function (): void {
    $w = $this->world;
    $own = (string) $w->partnerAgreement->addMediaFromString(DemoAgreementSeeder::demoPdf('OWN'))
        ->usingFileName('signed.pdf')->toMediaCollection(Agreement::DOCUMENT_COLLECTION)->uuid;
    $other = (string) $w->otherAgreement->addMediaFromString(DemoAgreementSeeder::demoPdf('OTHER'))
        ->usingFileName('other.pdf')->toMediaCollection(Agreement::DOCUMENT_COLLECTION)->uuid;

    actingAs($w->partner);
    get(MyAgreements::getUrl(panel: 'partner'))
        ->assertOk()
        ->assertSee($w->partnerAgreement->getTranslation('title', 'ar'))
        ->assertDontSee('مسؤول المتابعة');

    $download = get(route('agreements.files.show', $own))->assertOk();
    expect($download->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    get(route('agreements.files.show', $other))->assertNotFound();
});

it('shows the primary agreement of the registry on the public About page, and follows a new primary', function (): void {
    $this->seed(PublicSiteSeeder::class);
    $w = $this->world;
    $primaryTitle = $w->primaryAgreement->getTranslation('title', 'ar');

    expect(app(AgreementRegistry::class)->primary()?->is($w->primaryAgreement))->toBeTrue()
        ->and(outreachJourneyProps('/about'))->toContain($primaryTitle);

    $w->otherAgreement->replaceTranslations('title', ['ar' => 'اتفاقية الشراكة الجديدة'])->save();
    outreachJourneyAs($w->national, fn () => app(AgreementRegistry::class)->markPrimary($w->national, $w->otherAgreement));
    auth()->logout();

    expect(outreachJourneyProps('/about'))->toContain('اتفاقية الشراكة الجديدة')->not->toContain($primaryTitle);
});

it('purges a student with their talent profile, points, badges and certificates, leaving others untouched', function (): void {
    $w = $this->world;
    $student = $w->owner['a'];

    $ledger = app(PointsLedger::class);
    $ledger->award($student, PointSource::ProjectAccepted, $w->project['a']);
    $ledger->award($w->owner['b'], PointSource::ProjectAccepted, $w->project['b']);
    outreachJourneyAs($w->admin['a'], fn (): int => app(CertificateIssuer::class)->issueForEvent($w->admin['a'], $w->event['a']));
    $code = Certificate::withoutInstitutionScope()->where('user_id', $student->getKey())->value('code');
    auth()->logout();

    $student->delete();
    app(PurgeDeletedAccount::class)->handle($student);

    expect(TalentProfile::withoutInstitutionScope()->withTrashed()->where('user_id', $student->getKey())->exists())->toBeFalse()
        ->and(PointEntry::withoutInstitutionScope()->where('user_id', $student->getKey())->exists())->toBeFalse()
        ->and(UserBadge::query()->where('user_id', $student->getKey())->exists())->toBeFalse()
        ->and(Certificate::withoutInstitutionScope()->where('user_id', $student->getKey())->exists())->toBeFalse()
        ->and(PointEntry::withoutInstitutionScope()->where('user_id', $w->owner['b']->getKey())->exists())->toBeTrue()
        ->and(TalentProfile::withoutInstitutionScope()->whereKey($w->ownerProfile['b']->getKey())->exists())->toBeTrue();

    get('/verify/'.$code)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('result.status', 'not_found'));
});
