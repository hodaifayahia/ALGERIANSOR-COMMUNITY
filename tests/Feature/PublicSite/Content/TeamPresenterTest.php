<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionSource;
use App\Enums\SectionType;
use App\Enums\TeamGroup;
use App\Models\TeamMember;
use App\Support\PublicSite\Sections\Presenters\TeamPresenter;
use App\Support\PublicSite\Sections\SectionPayload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * Team section presenter (contract §3.2): published members only, grouped community then university, the photo only
 * with recorded consent, names in their own script, LinkedIn links on linkedin.com only.
 */

function presentTeam(?array $options = null, PublicPageKey $page = PublicPageKey::About, Locale $locale = Locale::Ar): SectionPayload
{
    return app(TeamPresenter::class)->present(
        ContentFixtures::section(SectionType::Team, $options ?? ['groups' => TeamGroup::values()], $page),
        ContentFixtures::context($page, $locale),
    );
}

it('shows published members grouped in the group order', function (): void {
    $coordinator = TeamMember::factory()->published()->group(TeamGroup::University)->create();
    $second = TeamMember::factory()->published()->group(TeamGroup::Community)->create(['sort_order' => 2]);
    $first = TeamMember::factory()->published()->group(TeamGroup::Community)->create(['sort_order' => 1]);
    TeamMember::factory()->group(TeamGroup::Community)->create();

    $payload = presentTeam();

    expect($payload->source)->toBe(SectionSource::Live)
        ->and(array_column($payload->data['groups'], 'group'))->toBe(['community', 'university'])
        ->and(array_column($payload->data['groups'][0]['items'], 'id'))->toBe([$first->uuid, $second->uuid])
        ->and($payload->data['groups'][1]['items'][0]['id'])->toBe($coordinator->uuid);
});

it('limits the groups to those chosen for the section', function (): void {
    TeamMember::factory()->published()->group(TeamGroup::Community)->create();
    TeamMember::factory()->published()->group(TeamGroup::University)->create();

    expect(array_column(presentTeam(['groups' => ['university']])->data['groups'], 'group'))->toBe(['university']);
});

it('leads with the name in the page script and marks the other spelling', function (): void {
    TeamMember::factory()->published()->create(['name_ar' => 'أمينة قاسمي', 'name_latin' => 'Amina Kacemi']);

    $arabic = presentTeam()->data['groups'][0]['items'][0];
    $english = presentTeam(page: PublicPageKey::Home, locale: Locale::En)->data['groups'][0]['items'][0];

    expect($arabic)->toMatchArray(['name' => 'أمينة قاسمي', 'name_lang' => null, 'other_name' => 'Amina Kacemi', 'other_name_lang' => 'fr'])
        ->and($english)->toMatchArray(['name' => 'Amina Kacemi', 'name_lang' => null, 'other_name' => 'أمينة قاسمي', 'other_name_lang' => 'ar', 'initials' => 'AK']);
});

it('publishes a photo only once photo consent is recorded', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $consented = TeamMember::factory()->published()->withPhotoConsent()->create(['sort_order' => 1]);
    $notConsented = TeamMember::factory()->published()->create(['sort_order' => 2]);

    foreach ([$consented, $notConsented] as $member) {
        $member->addMedia(UploadedFile::fake()->image('face.jpg', 500, 500))->toMediaCollection(TeamMember::PHOTO_COLLECTION);
    }

    [$withPhoto, $withoutPhoto] = presentTeam()->data['groups'][0]['items'];

    expect($withPhoto['photo']['src'])->toEndWith('.webp')
        ->and($withoutPhoto['photo'])->toBeNull();
});

it('keeps LinkedIn links on linkedin.com only', function (?string $url, ?string $expected): void {
    TeamMember::factory()->published()->create(['linkedin_url' => $url]);

    expect(presentTeam()->data['groups'][0]['items'][0]['linkedin_url'])->toBe($expected);
})->with([
    'profile' => ['https://www.linkedin.com/in/amina', 'https://www.linkedin.com/in/amina'],
    'other host' => ['https://evil.example.test/in/amina', null],
    'script' => ['javascript:alert(1)', null],
    'none' => [null, null],
]);

it('skips placeholder members in production and is empty without published members', function (): void {
    ContentFixtures::productionMode();
    TeamMember::factory()->published()->create(['name_ar' => '[TO FILL: الاسم]', 'name_latin' => '[TO FILL: name]']);
    TeamMember::factory()->create();

    $payload = presentTeam();

    expect($payload->source)->toBe(SectionSource::Empty)
        ->and($payload->data['groups'])->toBe([]);
});
