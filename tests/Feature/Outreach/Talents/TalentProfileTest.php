<?php

use App\Enums\TalentVisibility;
use App\Filament\Shared\Pages\Talents\MyTalentProfile;
use App\Models\TalentProfile;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Talents\TalentProfileService;
use App\Support\Talents\TalentsException;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Outreach\Support\OutreachWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

/*
 * Talent profiles (Phase 8 contract §8.1, §13 p8-talents): the student's own form (limits, https links, public consent),
 * the service normalisation, and the portfolio file route (authorised, 404 otherwise).
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
    Filament::setCurrentPanel('student');
});

/**
 * @return array<string, mixed>
 */
function talentFormData(array $overrides = []): array
{
    return [
        'headline' => 'مطوّرة تطبيقات ويب',
        'bio' => 'أحب بناء أدوات تخدم الجمعيات.',
        'categories' => ['programming', 'design'],
        'skills' => ['Laravel', 'Vue.js'],
        'links' => [['label' => 'GitHub', 'url' => 'https://github.com/example']],
        'is_open_to_opportunities' => true,
        'visibility' => 'institution',
        ...$overrides,
    ];
}

it('lets a student create their profile from the page', function (): void {
    $student = $this->world->outsider['a'];
    actingAs($student);

    livewire(MyTalentProfile::class)
        ->fillForm(talentFormData())
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified(__('talents.form.saved'));

    $profile = TalentProfile::query()->where('user_id', $student->getKey())->firstOrFail();

    expect($profile->headline)->toBe('مطوّرة تطبيقات ويب')
        ->and($profile->institution_id)->toBe($student->institution_id)
        ->and($profile->skills)->toBe(['Laravel', 'Vue.js'])
        ->and($profile->categories)->toBe(['programming', 'design'])
        ->and($profile->visibility)->toBe(TalentVisibility::Institution)
        ->and($profile->public_consent_at)->toBeNull();
});

it('stores portfolio files on the private disk with the profile', function (): void {
    Storage::fake('local');
    $student = $this->world->outsider['a'];
    actingAs($student);

    livewire(MyTalentProfile::class)
        ->fillForm(talentFormData([
            'portfolio' => [UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")],
        ]))
        ->call('save')
        ->assertHasNoFormErrors();

    $media = TalentProfile::query()->where('user_id', $student->getKey())->firstOrFail()->getMedia(TalentProfile::PORTFOLIO_COLLECTION);

    expect($media)->toHaveCount(1)
        ->and($media->first()->disk)->toBe('local');
});

it('updates the existing profile and fills the form with it', function (): void {
    actingAs($this->world->owner['a']);

    livewire(MyTalentProfile::class)
        ->assertSchemaStateSet(['headline' => $this->world->ownerProfile['a']->headline], 'form')
        ->fillForm(talentFormData(['headline' => 'عنوان جديد']))
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->world->ownerProfile['a']->refresh()->headline)->toBe('عنوان جديد')
        ->and(TalentProfile::query()->where('user_id', $this->world->owner['a']->getKey())->count())->toBe(1);
});

it('validates the skills, links and headline limits', function (array $data, string $field): void {
    actingAs($this->world->outsider['a']);

    livewire(MyTalentProfile::class)
        ->fillForm(talentFormData($data))
        ->call('save')
        ->assertHasFormErrors([$field]);

    expect(TalentProfile::query()->where('user_id', $this->world->outsider['a']->getKey())->exists())->toBeFalse();
})->with([
    'sixteen skills' => [['skills' => array_map(fn (int $i): string => 'مهارة '.$i, range(1, 16))], 'skills'],
    'a skill too long' => [['skills' => [str_repeat('أ', 41)]], 'skills.0'],
    'an http link' => [['links' => [['label' => 'موقعي', 'url' => 'http://example.org']]], 'links.0.url'],
    'six links' => [['links' => array_map(fn (int $i): array => ['label' => 'رابط '.$i, 'url' => 'https://example.org/'.$i], range(1, 6))], 'links'],
    'no headline' => [['headline' => ''], 'headline'],
]);

it('requires the consent for a public profile and withdraws it when leaving public', function (): void {
    $student = $this->world->outsider['a'];
    actingAs($student);

    livewire(MyTalentProfile::class)
        ->fillForm(talentFormData(['visibility' => 'public', 'public_consent' => false]))
        ->call('save')
        ->assertHasFormErrors(['public_consent']);

    livewire(MyTalentProfile::class)
        ->fillForm(talentFormData(['visibility' => 'public', 'public_consent' => true]))
        ->call('save')
        ->assertHasNoFormErrors();

    $profile = TalentProfile::query()->where('user_id', $student->getKey())->firstOrFail();
    expect($profile->visibility)->toBe(TalentVisibility::Public)
        ->and($profile->public_consent_at)->not->toBeNull()
        ->and($profile->isPublic())->toBeTrue();

    livewire(MyTalentProfile::class)
        ->fillForm(talentFormData(['visibility' => 'partners']))
        ->call('save')
        ->assertHasNoFormErrors();

    expect($profile->refresh()->public_consent_at)->toBeNull()
        ->and($profile->isPublic())->toBeFalse();
});

it('normalises the input in the service whatever the form sent', function (): void {
    $student = $this->world->outsider['b'];

    $profile = CurrentInstitution::instance()->runUnrestricted(fn (): TalentProfile => app(TalentProfileService::class)->save($student, [
        'headline' => '  مصمم  ',
        'categories' => ['design', 'unknown', 'design'],
        'skills' => [' Figma ', 'figma', '<b>Photoshop</b>', '', ...array_map(fn (int $i): string => 's'.$i, range(1, 20))],
        'links' => [
            ['label' => 'آمن', 'url' => 'https://example.org/a'],
            ['label' => 'غير آمن', 'url' => 'http://example.org/b'],
            ['label' => 'جافاسكربت', 'url' => 'javascript:alert(1)'],
        ],
        'visibility' => 'public',
        'public_consent' => true,
    ]));

    expect($profile->headline)->toBe('مصمم')
        ->and($profile->categories)->toBe(['design'])
        ->and($profile->skills)->toHaveCount(15)
        ->and(array_slice($profile->skills, 0, 2))->toBe(['Figma', 'Photoshop'])
        ->and($profile->links)->toBe([['label' => 'آمن', 'url' => 'https://example.org/a']])
        ->and($profile->institution_id)->toBe($student->institution_id);

    expect(fn () => app(TalentProfileService::class)->save($student, ['headline' => 'x', 'visibility' => 'public']))
        ->toThrow(TalentsException::class, __('talents.errors.consent_required'));
});

it('refuses the form to teachers, partners and when the module is off', function (): void {
    actingAs($this->world->teacher['a']);
    Filament::setCurrentPanel('teacher');
    expect(MyTalentProfile::canAccess())->toBeFalse();

    Filament::setCurrentPanel('student');
    actingAs($this->world->owner['a']);
    OutreachWorld::moduleOff('talents');
    get(MyTalentProfile::getUrl(panel: 'student'))->assertForbidden();
});

it('serves portfolio files only to viewers allowed to see the profile', function (): void {
    Storage::fake('local');
    $profile = $this->world->ownerProfile['a'];
    $media = CurrentInstitution::instance()->runUnrestricted(fn () => $profile
        ->addMedia(UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"))
        ->toMediaCollection(TalentProfile::PORTFOLIO_COLLECTION));
    $url = route('talents.files.show', $media->uuid);

    actingAs($this->world->owner['a']);
    get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

    actingAs($this->world->teacher['a']);
    get($url)->assertOk();

    actingAs($this->world->owner['b']);
    get($url)->assertNotFound();

    actingAs($this->world->partner);
    get($url)->assertNotFound();

    $this->world->ownerProfile['a']->forceFill(['visibility' => TalentVisibility::Partners])->save();
    get($url)->assertOk();

    get(route('talents.files.show', (string) Str::uuid()))->assertNotFound();
});

it('sends guests of the portfolio route to the login', function (): void {
    get(route('talents.files.show', (string) Str::uuid()))->assertRedirect();
});
