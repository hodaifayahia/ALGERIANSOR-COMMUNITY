<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Models\AppRelease;
use App\Settings\CompanyProfileSettings;
use Database\Seeders\CauseSeeder;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\PublicSite\Sections\Narrative\Support\NarrativeSections;

/*
 * audiences, how_it_works, page_hero, use_cases, benefits and final_cta (contract §3.2): data shapes in ar and fr,
 * localized and safe hrefs, `<key>_lang` fallbacks, the explainer video only from a YouTube id.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
    $this->audiences = json_decode((string) file_get_contents(database_path('data/landing/for-audiences.json')), true);
});

it('presents the audience cards with images and localized links', function (): void {
    $section = NarrativeSections::section(SectionType::Audiences);
    $ar = NarrativeSections::present($section, Locale::Ar);
    $fr = collect(NarrativeSections::present($section, Locale::Fr)->data['cards'])->keyBy('key');

    expect($ar->source->value)->toBe('static')
        ->and($ar->data['cards'])->toHaveCount(4)
        ->and($ar->data['cards'][0])->toHaveKeys(['key', 'icon', 'image', 'title', 'value', 'cta', 'cta_href', 'more_href'])
        ->and($fr['students']['more_href'])->toBe('/fr/for-students')
        ->and($fr['students']['cta_href'])->toBe('/register')
        ->and($fr['partners']['cta_href'])->toBe('/fr/for-partners#apply')
        ->and($fr['students']['image']['src'])->toEndWith('/images/site/placeholder-education.svg');
});

it('turns unsafe card links into null', function (): void {
    $section = NarrativeSections::section(SectionType::Audiences);
    $cards = $section->content['cards'];
    $cards[0]['cta_href'] = 'javascript:alert(1)';
    $cards[0]['more_href'] = '//evil.test/x';
    NarrativeSections::setContent($section, ['cards' => $cards]);

    $first = NarrativeSections::present($section)->data['cards'][0];

    expect($first['cta_href'])->toBeNull()
        ->and($first['more_href'])->toBeNull();
});

it('presents the home steps with the explainer video only when a YouTube link is set', function (): void {
    $section = NarrativeSections::section(SectionType::HowItWorks);
    $payload = NarrativeSections::present($section, Locale::Fr);

    expect($payload->data['steps'])->toHaveCount(4)
        ->and($payload->data['steps'][0])->toHaveKeys(['key', 'icon', 'title', 'text'])
        ->and($payload->data['video'])->toBeNull()
        ->and($payload->data['video_pending'])->toBeTrue();

    CompanyProfileSettings::fake(['explainer_video_url' => 'https://youtu.be/dQw4w9WgXcQ?t=3']);

    expect(NarrativeSections::present($section, Locale::Fr)->data['video'])
        ->toMatchArray(['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'])
        ->toHaveKey('poster');

    CompanyProfileSettings::fake(['explainer_video_url' => 'https://evil.test/watch?v=dQw4w9WgXcQ']);

    expect(NarrativeSections::present($section)->data['video'])->toBeNull();
});

it('presents the audience page steps without video', function (): void {
    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::HowItWorks, PublicPageKey::ForStudents), Locale::En);

    expect($payload->data['steps'])->toHaveCount(4)
        ->and($payload->data['steps'][0]['key'])->toBe('step_1')
        ->and($payload->data['video'])->toBeNull()
        ->and($payload->data['video_pending'])->toBeFalse();
});

it('presents the page header of an audience page with its buttons, image and note', function (): void {
    $students = NarrativeSections::present(NarrativeSections::section(SectionType::PageHero, PublicPageKey::ForStudents), Locale::Fr);
    $teachers = NarrativeSections::present(NarrativeSections::section(SectionType::PageHero, PublicPageKey::ForTeachers), Locale::Ar);
    $partners = NarrativeSections::present(NarrativeSections::section(SectionType::PageHero, PublicPageKey::ForPartners), Locale::En);

    expect($students->source->value)->toBe('static')
        ->and($students->data)->toHaveKeys(['primary_cta', 'primary_href', 'secondary_cta', 'secondary_href', 'image', 'note'])
        ->and($students->data['primary_cta'])->toBe($this->audiences['students']['hero']['primary_cta']['fr'])
        ->and($students->data['primary_href'])->toBe('/register')
        ->and($students->data['image']['src'])->toEndWith('/images/site/placeholder-solidarity.svg')
        ->and($teachers->data['note'])->toBe($this->audiences['teachers']['hero']['approval_note']['ar'])
        ->and($teachers->data['secondary_href'])->toBe('/#faq-teachers')
        ->and($partners->data['primary_href'])->toBe('#apply')
        ->and($partners->data['secondary_href'])->toBe('/en/contact');
});

it('presents a page header without content as a static header', function (): void {
    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::PageHero, PublicPageKey::About));

    expect($payload->source->value)->toBe('static')
        ->and($payload->data['primary_cta'])->toBeNull()
        ->and($payload->data['image'])->toBeNull();
});

it('presents the use cases with their cause names', function (): void {
    $this->seed(CauseSeeder::class);

    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::UseCases, PublicPageKey::ForStudents), Locale::Fr);
    $items = collect($payload->data['items'])->keyBy('key');

    expect($payload->data['items'])->toHaveCount(5)
        ->and($items['twiza_cleanup'])->toHaveKeys(['key', 'icon', 'image', 'cause', 'title', 'text'])
        ->and($items['twiza_cleanup']['cause']['slug'])->toBe('twiza-social-solidarity')
        ->and($items['twiza_cleanup']['cause']['name'])->toBeString()->not->toBeEmpty()
        ->and($items['talent_profile']['cause'])->toBeNull()
        ->and($items['twiza_cleanup']['image']['src'])->toEndWith('/images/site/placeholder-palms.svg');
});

it('presents the use cases, with a text filled only in Arabic marked on the French page', function (): void {
    $section = NarrativeSections::section(SectionType::UseCases, PublicPageKey::ForTeachers);
    $items = $section->content['items'];
    $items[0]['text'] = ['ar' => 'نص عربي فقط'];
    NarrativeSections::setContent($section, ['items' => $items]);

    $first = NarrativeSections::present($section, Locale::Fr)->data['items'][0];

    expect($first['text'])->toBe('نص عربي فقط')
        ->and($first['text_lang'])->toBe('ar')
        ->and($first['cause'])->toBeNull();
});

it('presents the benefits of each audience page', function (PublicPageKey $page): void {
    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::Benefits, $page), Locale::Fr);

    expect($payload->source->value)->toBe('static')
        ->and($payload->data['items'])->not->toBeEmpty()
        ->and($payload->data['items'][0])->toHaveKeys(['key', 'icon', 'title', 'text'])
        ->and($payload->data['items'][0])->not->toHaveKey('text_lang');
})->with([PublicPageKey::ForStudents, PublicPageKey::ForTeachers, PublicPageKey::ForPartners]);

it('returns nothing for benefits without items', function (): void {
    $section = NarrativeSections::section(SectionType::Benefits, PublicPageKey::ForStudents);
    NarrativeSections::setContent($section, ['items' => []]);

    expect(NarrativeSections::present($section))->toBeNull();
});

it('presents the home closing invitation with app and contact buttons', function (): void {
    Storage::fake('local');
    $section = NarrativeSections::section(SectionType::FinalCta);
    $fr = NarrativeSections::present($section, Locale::Fr);

    expect($fr->source->value)->toBe('static')
        ->and($fr->data)->toHaveKeys(['text', 'join', 'primary_href', 'secondary_label', 'secondary_href', 'download', 'app_href', 'app_status', 'contact', 'contact_href'])
        ->and($fr->data['primary_href'])->toBe('/register')
        ->and($fr->data['secondary_label'])->toBeNull()
        ->and($fr->data['app_status'])->toBe('prerelease')
        ->and($fr->data['app_href'])->toBe('/fr/app')
        ->and($fr->data['contact_href'])->toBe('/fr/contact');

    AppRelease::factory()->published()->withApk()->create();

    expect(NarrativeSections::present($section, Locale::Fr)->data['app_status'])->toBe('available');
});

it('presents the audience closing invitation with its secondary link', function (): void {
    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::FinalCta, PublicPageKey::ForPartners), Locale::En);

    expect($payload->data['primary_href'])->toBe('#apply')
        ->and($payload->data['secondary_href'])->toBe('/en/media-kit')
        ->and($payload->data['download'])->toBeNull()
        ->and($payload->data['contact'])->toBeNull();
});

it('drops a javascript primary link of the closing invitation', function (): void {
    $section = NarrativeSections::section(SectionType::FinalCta);
    NarrativeSections::setContent($section, ['primary_href' => 'JaVaScRiPt:alert(1)']);

    expect(NarrativeSections::present($section)->data['primary_href'])->toBeNull();
});
