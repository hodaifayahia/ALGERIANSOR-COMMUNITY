<?php

use App\Actions\Account\ExportPersonalData;
use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\NotificationCategory;
use App\Enums\Role;
use App\Filament\Admin\Resources\Agreements\AgreementResource;
use App\Filament\Admin\Resources\Badges\BadgeResource;
use App\Filament\Admin\Resources\Certificates\CertificateResource;
use App\Filament\Admin\Resources\News\NewsPostResource;
use App\Filament\Admin\Resources\Newsletter\NewsletterIssueResource;
use App\Filament\Admin\Resources\PointEntries\PointEntryResource;
use App\Filament\Partner\Pages\MyAgreements;
use App\Filament\Shared\Pages\Certificates\MyCertificates;
use App\Filament\Shared\Pages\Notifications\NotificationSettings;
use App\Filament\Shared\Pages\Recognition\LeaderboardPage;
use App\Filament\Shared\Pages\Recognition\MyAchievements;
use App\Filament\Shared\Pages\Talents\MyTalentProfile;
use App\Filament\Shared\Pages\Talents\TalentDirectory;
use App\Filament\Shared\Pages\Talents\TalentProfileView;
use App\Filament\Shared\Widgets\RecognitionSummary;
use App\Models\Certificate;
use App\Models\NewsletterIssue;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Role as RoleModel;
use Tests\Feature\Outreach\Support\OutreachWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Phase 8 access (contract §5.3, §8, §10): permissions and the matrix, every member page and admin resource (200
 * allowed, 403 wrong panel/role/flag off, 404 other institution), routes and limiters, and the privacy wiring.
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
});

it('gives the outreach permissions to administrators and the media cell its news subset', function (): void {
    $groups = config('asr-permissions.groups');
    $permissions = fn (Role $role) => RoleModel::findByName($role->value)->permissions->pluck('name');
    $phase8 = array_merge($groups['talents'], $groups['partnerships'], $groups['news'], $groups['recognition']);

    expect($groups['talents'])->toBe(['ViewAny:TalentProfile', 'Update:TalentProfile'])
        ->and($groups['partnerships'])->toHaveCount(8)
        ->and($groups['news'])->toHaveCount(14)->toContain('Send:NewsletterIssue')
        ->and($groups['recognition'])->toHaveCount(16)->toContain('Award:Badge', 'Revoke:Certificate')
        ->and($permissions(Role::Admin))->toContain(...$phase8)
        ->and($permissions(Role::InstitutionAdmin)->intersect($phase8)->sort()->values()->all())->toBe(collect([
            'ViewAny:TalentProfile', 'Update:TalentProfile', 'ViewAny:Agreement', 'View:Agreement', 'ViewAny:Badge',
            'View:Badge', 'Award:Badge', 'ViewAny:PointEntry', 'View:PointEntry', 'Create:PointEntry',
            'ViewAny:Certificate', 'View:Certificate', 'Create:Certificate', 'Revoke:Certificate',
        ])->sort()->values()->all())
        ->and($permissions(Role::MediaCell)->intersect($phase8)->sort()->values()->all())->toBe(collect([
            'ViewAny:NewsPost', 'View:NewsPost', 'Create:NewsPost', 'Update:NewsPost', 'Delete:NewsPost',
            'Restore:NewsPost', 'DeleteAny:NewsPost',
        ])->sort()->values()->all());

    foreach ([Role::Teacher, Role::Student, Role::Partner] as $role) {
        expect($permissions($role)->intersect($phase8))->toBeEmpty();
    }

    expect(config('filament-shield.resources.manage'))->toHaveKeys([AgreementResource::class, NewsPostResource::class, NewsletterIssueResource::class, BadgeResource::class, PointEntryResource::class, CertificateResource::class])
        ->and(config('filament-shield.pages.exclude'))->toContain(MyTalentProfile::class, TalentDirectory::class, TalentProfileView::class, MyCertificates::class, MyAchievements::class, LeaderboardPage::class, MyAgreements::class)
        ->and(config('filament-shield.widgets.exclude'))->toContain(RecognitionSummary::class)
        ->and(config('filament-shield.custom_permissions'))->toHaveKeys(['ViewAny:TalentProfile', 'Update:TalentProfile', 'Send:NewsletterIssue', 'Award:Badge', 'Revoke:Certificate'])
        ->and(Artisan::call('asr:permissions-matrix', ['--check' => true]))->toBe(0);

    foreach (['ar', 'fr', 'en'] as $locale) {
        foreach (['view_any_talent_profile', 'update_talent_profile', 'send_newsletter_issue', 'award_badge', 'revoke_certificate'] as $key) {
            expect(__("asr.permission_labels.{$key}", [], $locale))->not->toBe("asr.permission_labels.{$key}");
        }
    }
});

it('uses the contract URLs, route names and limiters', function (): void {
    $uuid = '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d';

    expect(MyTalentProfile::getUrl(panel: 'student'))->toEndWith('/student/talent-profile')
        ->and(TalentDirectory::getUrl(panel: 'partner'))->toEndWith('/partner/talents')
        ->and(TalentProfileView::getUrl(['profile' => $uuid], panel: 'teacher'))->toEndWith('/teacher/talents/'.$uuid)
        ->and(MyCertificates::getUrl(panel: 'teacher'))->toEndWith('/teacher/certificates')
        ->and(MyAchievements::getUrl(panel: 'student'))->toEndWith('/student/achievements')
        ->and(LeaderboardPage::getUrl(panel: 'admin'))->toEndWith('/admin/leaderboard')
        ->and(MyAgreements::getUrl(panel: 'partner'))->toEndWith('/partner/agreements')
        ->and(route('talents.index'))->toEndWith('/talents')
        ->and(route('fr.talents.index'))->toEndWith('/fr/talents')
        ->and(route('news.index'))->toEndWith('/news')
        ->and(route('en.news.show', 'launch'))->toEndWith('/en/news/launch')
        ->and(route('certificates.verify.form'))->toEndWith('/verify')
        ->and(route('fr.certificates.verify', 'ASR-7K3M-Q9XZ'))->toEndWith('/fr/verify/ASR-7K3M-Q9XZ')
        ->and(route('talents.files.show', $uuid))->toEndWith('/talents/files/'.$uuid)
        ->and(route('agreements.files.show', $uuid))->toEndWith('/agreements/files/'.$uuid)
        ->and(route('certificates.print', $uuid))->toEndWith('/certificates/'.$uuid.'/print')
        ->and(config('asr.public_site.module_routes.talents'))->toBe('talents.index')
        ->and(config('asr.public_site.module_routes.news'))->toBe('news.index');

    foreach (['talent-files', 'agreement-files', 'certificate-verify'] as $limiter) {
        expect(RateLimiter::limiter($limiter))->not->toBeNull();
    }
});

it('serves the member pages to the members they are for', function (): void {
    $w = $this->world;

    actingAs($w->owner['a']);
    get(MyTalentProfile::getUrl(panel: 'student'))->assertOk();
    get(TalentDirectory::getUrl(panel: 'student'))->assertOk();
    get(TalentProfileView::getUrl(['profile' => $w->ownerProfile['a']->uuid], panel: 'student'))->assertOk();
    get(MyCertificates::getUrl(panel: 'student'))->assertOk();
    get(MyAchievements::getUrl(panel: 'student'))->assertOk();
    get(LeaderboardPage::getUrl(panel: 'student'))->assertOk();

    actingAs($w->teacher['a']);
    get(TalentDirectory::getUrl(panel: 'teacher'))->assertOk();
    get(TalentProfileView::getUrl(['profile' => $w->ownerProfile['a']->uuid], panel: 'teacher'))->assertOk();
    get(MyCertificates::getUrl(panel: 'teacher'))->assertOk();
    get(MyAchievements::getUrl(panel: 'teacher'))->assertOk();
    get(LeaderboardPage::getUrl(panel: 'teacher'))->assertOk();

    actingAs($w->partner);
    get(TalentDirectory::getUrl(panel: 'partner'))->assertOk();
    get(TalentProfileView::getUrl(['profile' => $w->publicProfile['b']->uuid], panel: 'partner'))->assertOk();
    get(MyAgreements::getUrl(panel: 'partner'))->assertOk();

    actingAs($w->admin['a']);
    get(TalentDirectory::getUrl(panel: 'admin'))->assertOk();
    get(LeaderboardPage::getUrl(panel: 'admin'))->assertOk();
});

it('serves the admin resources to the administrators they are for', function (): void {
    $w = $this->world;
    $issue = NewsletterIssue::factory()->create();
    [$certificateA, $certificateB] = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
        Certificate::factory()->forUser($w->owner['a'])->create(),
        Certificate::factory()->forUser($w->owner['b'])->create(),
    ]);

    actingAs($w->national);
    get(AgreementResource::getUrl(panel: 'admin'))->assertOk();
    get(AgreementResource::getUrl('create', panel: 'admin'))->assertOk();
    get(AgreementResource::getUrl('view', ['record' => $w->otherAgreement->uuid], panel: 'admin'))->assertOk();
    get(AgreementResource::getUrl('edit', ['record' => $w->otherAgreement->uuid], panel: 'admin'))->assertOk();
    get(NewsPostResource::getUrl(panel: 'admin'))->assertOk();
    get(NewsPostResource::getUrl('edit', ['record' => $w->publishedPost->uuid], panel: 'admin'))->assertOk();
    get(NewsletterIssueResource::getUrl(panel: 'admin'))->assertOk();
    get(NewsletterIssueResource::getUrl('view', ['record' => $issue->uuid], panel: 'admin'))->assertOk();
    get(NewsletterIssueResource::getUrl('edit', ['record' => $issue->uuid], panel: 'admin'))->assertOk();
    get(BadgeResource::getUrl(panel: 'admin'))->assertOk();
    get(BadgeResource::getUrl('create', panel: 'admin'))->assertOk();
    get(PointEntryResource::getUrl(panel: 'admin'))->assertOk();
    get(CertificateResource::getUrl(panel: 'admin'))->assertOk();
    get(CertificateResource::getUrl('view', ['record' => $certificateB->uuid], panel: 'admin'))->assertOk();

    actingAs($w->admin['a']);
    get(AgreementResource::getUrl(panel: 'admin'))->assertOk();
    get(AgreementResource::getUrl('view', ['record' => $w->partnerAgreement->uuid], panel: 'admin'))->assertOk();
    get(AgreementResource::getUrl('view', ['record' => $w->otherAgreement->uuid], panel: 'admin'))->assertNotFound();
    get(AgreementResource::getUrl('create', panel: 'admin'))->assertForbidden();
    get(BadgeResource::getUrl(panel: 'admin'))->assertOk();
    get(PointEntryResource::getUrl(panel: 'admin'))->assertOk();
    get(CertificateResource::getUrl(panel: 'admin'))->assertOk();
    get(CertificateResource::getUrl('view', ['record' => $certificateA->uuid], panel: 'admin'))->assertOk();
    get(CertificateResource::getUrl('view', ['record' => $certificateB->uuid], panel: 'admin'))->assertNotFound();
    get(NewsPostResource::getUrl(panel: 'admin'))->assertForbidden();
    get(NewsletterIssueResource::getUrl(panel: 'admin'))->assertForbidden();

    actingAs($w->mediaCell);
    get(NewsPostResource::getUrl(panel: 'admin'))->assertOk();
    get(NewsPostResource::getUrl('create', panel: 'admin'))->assertOk();
    get(NewsletterIssueResource::getUrl(panel: 'admin'))->assertForbidden();
    get(AgreementResource::getUrl(panel: 'admin'))->assertForbidden();
    get(CertificateResource::getUrl(panel: 'admin'))->assertForbidden();
    get(TalentDirectory::getUrl(panel: 'admin'))->assertForbidden();
});

it('refuses the pages of the wrong panel or role', function (): void {
    $w = $this->world;

    actingAs($w->admin['a']);
    get(MyTalentProfile::getUrl(panel: 'admin'))->assertForbidden();
    get(MyCertificates::getUrl(panel: 'admin'))->assertForbidden();
    get(MyAchievements::getUrl(panel: 'admin'))->assertForbidden();

    actingAs($w->teacher['a']);
    get(MyTalentProfile::getUrl(panel: 'teacher'))->assertForbidden();

    actingAs($w->partner);
    get(MyTalentProfile::getUrl(panel: 'partner'))->assertForbidden();
    get(MyCertificates::getUrl(panel: 'partner'))->assertForbidden();
    get(MyAchievements::getUrl(panel: 'partner'))->assertForbidden();
    get(LeaderboardPage::getUrl(panel: 'partner'))->assertForbidden();
});

it('refuses the pages and resources when their module is off', function (): void {
    $w = $this->world;

    foreach (['talents', 'gamification', 'agreements'] as $feature) {
        OutreachWorld::moduleOff($feature);
    }

    actingAs($w->owner['a']);
    foreach ([MyTalentProfile::class, TalentDirectory::class, MyAchievements::class, LeaderboardPage::class] as $page) {
        get($page::getUrl(panel: 'student'))->assertForbidden();
    }
    get(TalentProfileView::getUrl(['profile' => $w->ownerProfile['a']->uuid], panel: 'student'))->assertForbidden();
    get(MyCertificates::getUrl(panel: 'student'))->assertOk();

    actingAs($w->partner);
    get(MyAgreements::getUrl(panel: 'partner'))->assertForbidden();
    get(TalentDirectory::getUrl(panel: 'partner'))->assertForbidden();

    actingAs($w->admin['a']);
    get(BadgeResource::getUrl(panel: 'admin'))->assertForbidden();
    get(PointEntryResource::getUrl(panel: 'admin'))->assertForbidden();
    get(LeaderboardPage::getUrl(panel: 'admin'))->assertForbidden();
});

it('answers 404 for profiles of another institution or that the member cannot see', function (): void {
    $w = $this->world;

    actingAs($w->outsider['a']);
    get(TalentProfileView::getUrl(['profile' => $w->ownerProfile['b']->uuid], panel: 'student'))->assertNotFound();
    get(TalentProfileView::getUrl(['profile' => $w->privateProfile['a']->uuid], panel: 'student'))->assertNotFound();
    get(TalentProfileView::getUrl(['profile' => 'not-a-uuid'], panel: 'student'))->assertNotFound();

    actingAs($w->partner);
    get(TalentProfileView::getUrl(['profile' => $w->ownerProfile['a']->uuid], panel: 'partner'))->assertNotFound();
});

it('serves the public pages and hides the private files', function (): void {
    // Arabic (unprefixed) first: visiting a prefixed locale remembers it and redirects the unprefixed pages.
    get(route('talents.index'))->assertOk();
    get(route('news.index'))->assertOk();
    get(route('certificates.verify.form'))->assertOk();
    get(route('certificates.verify', 'ASR-7K3M-Q9XZ'))->assertOk()->assertHeader('X-Robots-Tag');
    get(route('fr.talents.index'))->assertOk();
    get(route('en.news.index'))->assertOk();

    OutreachWorld::moduleOff('talents');
    get(route('en.talents.index'))->assertNotFound();

    actingAs($this->world->owner['a']);
    $uuid = '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d';
    get(route('talents.files.show', $uuid))->assertNotFound();
    get(route('agreements.files.show', $uuid))->assertNotFound();
    get(route('certificates.print', $uuid))->assertNotFound();
});

it('offers the recognition notification category in the settings page', function (): void {
    actingAs($this->world->owner['a']);

    get(NotificationSettings::getUrl(panel: 'student'))->assertOk()->assertSee(NotificationCategory::Recognition->getLabel());
});

it('exports and purges the outreach data of a member', function (): void {
    $student = $this->world->owner['a'];

    expect(app(ExportPersonalData::class)->handle($student))->toHaveKeys(['talents', 'recognition', 'certificates']);

    $student->delete();
    app(PurgeDeletedAccount::class)->handle($student);

    expect(User::withTrashed()->whereKey($student->id)->exists())->toBeFalse();
});
