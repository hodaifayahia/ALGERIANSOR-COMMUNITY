<?php

use App\Actions\Account\ExportPersonalData;
use App\Filament\Admin\Resources\Certificates\CertificateResource;
use App\Filament\Admin\Resources\Certificates\Pages\ListCertificates;
use App\Filament\Admin\Resources\Certificates\Pages\ViewCertificate;
use App\Filament\Shared\Pages\Certificates\MyCertificates;
use App\Models\Certificate;
use App\Models\TalentProfile;
use App\Support\Certificates\CertificateEraser;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Talents\TalentEraser;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Outreach\Support\OutreachWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

/*
 * Certificate pages (Phase 8 contract §8, §10, §12, §13 p8-talents, ADR P8-K): the printable page, public verification,
 * the admin resource actions, MyCertificates and the erasers.
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
    [$this->valid, $this->revoked, $this->other] = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
        Certificate::factory()->forUser($this->world->owner['a'])->forEvent($this->world->event['a'])->create(),
        Certificate::factory()->forUser($this->world->owner['a'])->revoked()->create(),
        Certificate::factory()->forUser($this->world->owner['b'])->create(),
    ]);
});

it('prints the certificate for its holder and administrators, in each language', function (string $lang, string $dir): void {
    actingAs($this->world->owner['a']);

    get(route('certificates.print', $this->valid->uuid).'?lang='.$lang)
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<html lang="'.$lang.'" dir="'.$dir.'">', false)
        ->assertSee('<svg', false)
        ->assertSee('size: A4 landscape', false)
        ->assertSee($this->valid->code)
        ->assertSee($this->valid->holder_name)
        ->assertSee($this->valid->getTranslation('title', $lang))
        ->assertSee('/verify/'.$this->valid->code, false);
})->with([['ar', 'rtl'], ['fr', 'ltr'], ['en', 'ltr']]);

it('refuses the print page to other members', function (): void {
    $url = route('certificates.print', $this->valid->uuid);

    actingAs($this->world->admin['a']);
    get($url)->assertOk();

    actingAs($this->world->national);
    get($url)->assertOk();

    foreach ([$this->world->owner['b'], $this->world->outsider['a'], $this->world->teacher['a'], $this->world->admin['b'], $this->world->partner] as $member) {
        actingAs($member);
        get($url)->assertNotFound();
    }

    get(route('certificates.print', (string) Str::uuid()))->assertNotFound();
});

it('verifies valid, revoked and unknown codes with the holder name and title only', function (): void {
    get('/verify/'.$this->valid->code)
        ->assertOk()
        ->assertHeader('X-Robots-Tag')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('verify/Show')
            ->where('result', [
                'status' => 'valid',
                'holder_name' => $this->valid->holder_name,
                'title' => $this->valid->getTranslation('title', 'ar'),
            ]));

    get('/fr/verify/'.strtolower(str_replace('-', ' ', $this->revoked->code)))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('code', $this->revoked->code)
            ->where('result.status', 'revoked')
            ->where('result.title', $this->revoked->getTranslation('title', 'fr'))
            ->missing('result.reason')
            ->missing('result.revocation_reason'));

    get('/en/verify/ASR-0000-0000')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('result', ['status' => 'not_found']));

    expect((string) get('/verify/'.$this->revoked->code)->getContent())->not->toContain('صدرت عن طريق الخطأ');
});

it('marks the verification pages noindex and shows the empty form', function (): void {
    expect(get('/verify')->assertOk()->headers->get('X-Robots-Tag'))->toContain('noindex')
        ->and(get('/verify/'.$this->valid->code)->headers->get('X-Robots-Tag'))->toContain('noindex');

    get('/fr/verify')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('verify/Show')
        ->where('result', null)
        ->where('formUrl', fn (string $url): bool => str_ends_with($url, '/fr/verify')));
});

it('throttles the code verification', function (): void {
    RateLimiter::clear('certificate-verify');
    $limit = (int) config('asr.certificates.verify_per_minute');

    for ($i = 0; $i < $limit; $i++) {
        get('/verify/ASR-0000-0000')->assertOk();
    }

    get('/verify/ASR-0000-0000')->assertTooManyRequests();
});

it('lists the holder certificates on MyCertificates with print and verify links', function (): void {
    actingAs($this->world->owner['a']);

    get(MyCertificates::getUrl(panel: 'student'))
        ->assertOk()
        ->assertSee($this->valid->getTranslation('title', 'ar'))
        ->assertSee($this->valid->printUrl(), false)
        ->assertSee($this->revoked->code)
        ->assertDontSee($this->other->code);
});

it('issues and revokes from the admin resource', function (): void {
    Notification::fake();
    actingAs($this->world->admin['a']);
    Filament::setCurrentPanel('admin');
    CurrentInstitution::instance()->resolveFor($this->world->admin['a']);

    livewire(ListCertificates::class)
        ->assertCanSeeTableRecords([$this->valid, $this->revoked])
        ->assertCanNotSeeTableRecords([$this->other])
        ->callAction('issueForInitiative', ['initiative_id' => $this->world->initiative['a']->getKey()])
        ->assertHasNoActionErrors()
        ->assertNotified(trans_choice('certificates.admin.notifications.issued', 1, ['count' => 1]))
        ->callAction('issueManual', ['user_id' => $this->world->teacher['a']->getKey(), 'title' => ['ar' => 'شهادة تقدير', 'fr' => '', 'en' => '']])
        ->assertHasNoActionErrors();

    expect(Certificate::query()->where('user_id', $this->world->teacher['a']->getKey())->count())->toBe(1)
        ->and(Certificate::query()->where('user_id', $this->world->owner['a']->getKey())->where('type', 'volunteer_hours')->count())->toBe(1);

    livewire(ListCertificates::class)
        ->callTableAction('revoke', $this->valid, ['reason' => 'خطأ'])
        ->assertHasNoTableActionErrors();

    expect($this->valid->refresh()->isRevoked())->toBeTrue();

    livewire(ViewCertificate::class, ['record' => $this->revoked->uuid])
        ->assertActionHidden('revoke')
        ->assertSee('data-certificate-qr', false);

    actingAs($this->world->admin['b']);
    get(CertificateResource::getUrl('view', ['record' => $this->valid->uuid], panel: 'admin'))->assertNotFound();
});

it('erases and exports the certificates and the talent profile of a member', function (): void {
    $owner = $this->world->owner['a'];

    $export = app(CertificateEraser::class)->export($owner);
    expect($export)->toHaveCount(2)
        ->and($export[0])->toHaveKeys(['code', 'title', 'type', 'issued_at', 'status'])
        ->and(collect($export)->pluck('status')->sort()->values()->all())->toBe(['revoked', 'valid'])
        ->and(app(TalentEraser::class)->export($owner))->toMatchArray(['headline' => $this->world->ownerProfile['a']->headline])
        ->and(app(ExportPersonalData::class)->handle($owner))->toHaveKeys(['talents', 'certificates']);

    app(CertificateEraser::class)->erase($owner);
    app(TalentEraser::class)->erase($owner);

    expect(Certificate::withoutInstitutionScope()->where('user_id', $owner->getKey())->exists())->toBeFalse()
        ->and(Certificate::withoutInstitutionScope()->whereKey($this->other->getKey())->exists())->toBeTrue()
        ->and(TalentProfile::withoutInstitutionScope()->withTrashed()->where('user_id', $owner->getKey())->exists())->toBeFalse()
        ->and(app(TalentEraser::class)->export($owner))->toBe([]);

    get('/verify/'.$this->valid->code)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('result.status', 'not_found'));
});
