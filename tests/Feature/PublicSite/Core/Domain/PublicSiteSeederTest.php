<?php

use App\Enums\PublicPageKey;
use App\Enums\SectionEmptyBehaviour;
use App\Enums\SectionType;
use App\Enums\TeamGroup;
use App\Models\Activity;
use App\Models\Faculty;
use App\Models\FaqItem;
use App\Models\Institution;
use App\Models\MediaMention;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Models\SiteImage;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\Placeholder;
use App\Support\PublicSite\SiteImageCatalog;
use Database\Seeders\FacultySeeder;
use Database\Seeders\PublicSiteSeeder;

/*
 * PublicSiteSeeder (contract §12): essential rows in every environment, idempotent, never overwriting admin edits,
 * no demo showcase rows, activity log off.
 */

/**
 * @return array<string, mixed>
 */
function landingCopy(): array
{
    return json_decode((string) file_get_contents(database_path('data/landing/landing-copy.json')), true);
}

test('it seeds one page per key with its meta and the default sections in order', function (): void {
    $this->seed(PublicSiteSeeder::class);
    $copy = landingCopy();

    expect(PublicPage::query()->count())->toBe(count(PublicPageKey::cases()));

    foreach (PublicPageKey::cases() as $key) {
        $page = PublicPage::for($key);
        $sections = $page->sections()->get();

        expect($page->getTranslation('meta_title', 'fr'))->toBe($copy['seo'][$key->value]['title']['fr'])
            ->and($page->getTranslation('meta_description', 'ar'))->toBe($copy['seo'][$key->value]['description']['ar'])
            ->and($page->is_indexable)->toBeTrue()
            ->and($sections->pluck('type')->all())->toBe($key->defaultSections())
            ->and($sections->first()->getTranslation('seo_summary', 'en'))->toBe($copy['seo'][$key->value]['description']['en'])
            ->and($sections->skip(1)->every(fn (PageSection $section): bool => $section->getTranslations('seo_summary') === []))->toBeTrue();

        foreach ($sections as $section) {
            expect($section->empty_behaviour)->toBe($section->type->defaultEmptyBehaviour())
                ->and($section->sort_order)->toBe($section->type->isPinned() ? 0 : $sections->search($section) + ($key === PublicPageKey::Home ? 0 : 1));
        }
    }
});

test('it seeds visibility, anchors and the landing copy of the sections', function (): void {
    $this->seed(PublicSiteSeeder::class);
    $copy = landingCopy();
    $audiences = json_decode((string) file_get_contents(database_path('data/landing/for-audiences.json')), true);

    $home = PublicPage::for(PublicPageKey::Home)->sections()->get()->keyBy(fn (PageSection $section): string => $section->type->value);
    $forPartners = PublicPage::for(PublicPageKey::ForPartners)->sections()->get()->keyBy(fn (PageSection $section): string => $section->type->value);
    $forStudents = PublicPage::for(PublicPageKey::ForStudents)->sections()->get()->keyBy(fn (PageSection $section): string => $section->type->value);

    expect($home['team']->is_visible)->toBeFalse()
        ->and($home['values_block']->is_visible)->toBeFalse()
        ->and($home->reject(fn (PageSection $section): bool => $section->is_visible)->keys()->sort()->values()->all())->toBe(['team', 'values_block'])
        ->and($home['hero']->sort_order)->toBe(0)
        ->and($home['hero']->anchor)->toBe('hero')
        ->and($home['hero']->contentValue('variants.a.headline.ar'))->toBe($copy['hero']['headline']['ar'])
        ->and($home['hero']->contentValue('variants.b.headline.fr'))->toBe($copy['hero']['headline_variant_b']['fr'])
        ->and($home['hero']->contentValue('variants.b.primary_cta'))->toBe($home['hero']->contentValue('variants.a.primary_cta'))
        ->and($home['hero']->option('counter_metrics'))->toBe(['members', 'verified_hours', 'initiatives_completed', 'partners'])
        ->and($home['who_we_are']->getTranslation('heading', 'fr'))->toBe($copy['who_we_are']['heading']['fr'])
        ->and($home['who_we_are']->contentValue('eyebrow.en'))->toBe($copy['who_we_are']['eyebrow']['en'])
        ->and($home['partnership']->contentValue('parties.faculty.icon'))->toBe($copy['partnership']['parties']['faculty']['icon'])
        ->and($home['audiences']->contentValue('cards.0.image'))->toBe('placeholder.'.$copy['audiences']['cards'][0]['image'])
        ->and($home['feature_tour']->option('tab_keys'))->toBeNull()
        ->and($home['live_impact']->option('show_report_link'))->toBeTrue()
        ->and($home['final_cta']->contentValue('primary_href'))->toBe('/register')
        ->and($home['faq']->option('categories'))->toBeNull()
        ->and($forStudents['feature_tour']->option('tab_keys'))->toBe(['community', 'events', 'initiatives_hours', 'projects_srfp', 'mfi', 'talents', 'badges_certificates'])
        ->and($forStudents['testimonials']->option('audiences'))->toBe(['student', 'alumni'])
        ->and($forStudents['faq']->option('categories'))->toBe(['students'])
        ->and($forStudents['how_it_works']->contentValue('steps.0.key'))->toBe('step_1')
        ->and($forStudents['how_it_works']->option('show_video'))->toBeFalse()
        ->and($forStudents['page_hero']->getTranslation('heading', 'ar'))->toBe($audiences['students']['hero']['headline']['ar'])
        ->and($forStudents['page_hero']->contentValue('image'))->toBe('placeholder.solidarity')
        ->and($forStudents['final_cta']->contentValue('secondary_href'))->toBe('/app')
        ->and($forPartners['partner_application_form']->anchor)->toBe('apply')
        ->and($forPartners['page_hero']->contentValue('primary_href'))->toBe('#apply');

    foreach (PageSection::query()->with('page')->get() as $section) {
        expect($section->type->isAllowedOn($section->page->key))->toBeTrue()
            ->and($section->empty_behaviour)->toBeInstanceOf(SectionEmptyBehaviour::class);

        foreach ((array) $section->content as $key => $value) {
            expect($value)->not->toBeNull("{$section->type->value}.{$key}");
        }
    }
});

test('every seeded image reference is a catalogue key', function (): void {
    $this->seed(PublicSiteSeeder::class);

    $images = [];

    foreach (PageSection::query()->get() as $section) {
        $content = $section->content ?? [];

        array_walk_recursive($content, function (mixed $value, string|int $key) use (&$images): void {
            if ($key === 'image' && $value !== null) {
                $images[] = $value;
            }
        });
    }

    expect($images)->not->toBeEmpty();

    foreach ($images as $image) {
        expect(SiteImageCatalog::has($image))->toBeTrue($image);
    }
});

test('it seeds the site images, the FAQ and unpublished team placeholders', function (): void {
    $this->seed(PublicSiteSeeder::class);
    $faq = json_decode((string) file_get_contents(database_path('data/landing/faq.json')), true);

    expect(SiteImage::query()->pluck('key')->sort()->values()->all())->toBe(collect(SiteImageCatalog::keys())->sort()->values()->all())
        ->and(SiteImage::query()->get()->every(fn (SiteImage $image): bool => ! $image->hasMedia(SiteImage::IMAGE_COLLECTION)))->toBeTrue()
        ->and(FaqItem::query()->count())->toBe(count($faq['items']))
        ->and(FaqItem::query()->published()->count())->toBe(count($faq['items']))
        ->and(TeamMember::query()->count())->toBe(5)
        ->and(TeamMember::query()->published()->count())->toBe(0)
        ->and(TeamMember::query()->where('group', TeamGroup::University->value)->count())->toBe(2)
        ->and(TeamMember::query()->whereNotNull('linkedin_url')->count())->toBe(0)
        ->and(Placeholder::contains(TeamMember::query()->first()?->name_ar))->toBeTrue();

    $first = FaqItem::query()->ordered()->first();

    expect($first?->getTranslation('question', 'ar'))->toBe($faq['items'][0]['question']['ar']);
});

test('it inserts no demo showcase content and writes no activity entry', function (): void {
    $this->seed(PublicSiteSeeder::class);

    expect(Testimonial::query()->count())->toBe(0)
        ->and(MediaMention::query()->count())->toBe(0)
        ->and(Activity::query()->withoutGlobalScopes()->count())->toBe(0);
});

test('it is idempotent and never overwrites admin edits', function (): void {
    $this->seed(PublicSiteSeeder::class);

    $counts = fn (): array => [
        PublicPage::query()->count(),
        PageSection::query()->count(),
        SiteImage::query()->count(),
        FaqItem::query()->count(),
        TeamMember::query()->count(),
    ];
    $before = $counts();

    $section = PublicPage::for(PublicPageKey::Home)->sections()->where('type', SectionType::WhoWeAre->value)->firstOrFail();
    $section->update(['heading' => ['ar' => 'عنوان عدّله المدير', 'fr' => 'Titre modifié', 'en' => 'Edited heading'], 'is_visible' => false]);
    PublicPage::for(PublicPageKey::Contact)->sections()->where('type', SectionType::Faq->value)->delete();
    PublicPage::for(PublicPageKey::About)->update(['meta_title' => ['ar' => 'عنوان جديد']]);
    FaqItem::query()->first()?->delete();
    TeamMember::query()->first()?->update(['name_latin' => 'Filled Name']);

    $this->seed(PublicSiteSeeder::class);
    $this->seed(PublicSiteSeeder::class);

    expect($section->refresh()->getTranslation('heading', 'fr'))->toBe('Titre modifié')
        ->and($section->is_visible)->toBeFalse()
        ->and(PublicPage::for(PublicPageKey::Contact)->sections()->where('type', SectionType::Faq->value)->exists())->toBeFalse()
        ->and(PublicPage::for(PublicPageKey::About)->getTranslation('meta_title', 'ar'))->toBe('عنوان جديد')
        ->and(FaqItem::query()->count())->toBe($before[3] - 1)
        ->and(TeamMember::query()->where('name_latin', 'Filled Name')->exists())->toBeTrue()
        ->and(PublicPage::query()->count())->toBe($before[0])
        ->and(SiteImage::query()->count())->toBe($before[2]);
});

test('it recreates a missing page with its default sections', function (): void {
    $this->seed(PublicSiteSeeder::class);
    PublicPage::for(PublicPageKey::Impact)->delete();
    SiteImage::query()->where('key', 'hero.poster')->delete();

    $this->seed(PublicSiteSeeder::class);

    expect(PublicPage::for(PublicPageKey::Impact)->sections()->pluck('type')->all())->toBe(PublicPageKey::Impact->defaultSections())
        ->and(SiteImage::forKey('hero.poster'))->not->toBeNull();
});

test('company profile placeholders come from the manifest and the lead faculty is filled once faculties exist', function (): void {
    $settings = app(CompanyProfileSettings::class);

    expect(Placeholder::contains($settings->company_legal_form))->toBeTrue()
        ->and(Placeholder::contains($settings->company_mission))->toBeTrue()
        ->and($settings->company_founding_year)->toBeNull()
        ->and($settings->agreement_status)->toBe('proposed')
        ->and($settings->university_lead_faculty_id)->toBeNull();

    $this->seed(FacultySeeder::class);
    $this->seed(PublicSiteSeeder::class);

    $faculty = Faculty::withoutInstitutionScope()->where('institution_id', Institution::primaryId())->where('code', 'FSECG')->sole();

    expect(app(CompanyProfileSettings::class)->refresh()->university_lead_faculty_id)->toBe($faculty->id);

    $settings = app(CompanyProfileSettings::class)->refresh();
    $settings->university_lead_faculty_id = Faculty::withoutInstitutionScope()->where('code', 'FST')->value('id');
    $settings->save();

    $this->seed(PublicSiteSeeder::class);

    expect(app(CompanyProfileSettings::class)->refresh()->university_lead_faculty_id)->not->toBe($faculty->id);
});
