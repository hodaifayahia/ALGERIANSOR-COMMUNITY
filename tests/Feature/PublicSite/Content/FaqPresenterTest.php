<?php

use App\Enums\FaqCategory;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionSource;
use App\Enums\SectionType;
use App\Models\FaqItem;
use App\Support\PublicSite\Sections\Presenters\FaqPresenter;
use App\Support\PublicSite\Sections\SectionRegistry;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * FAQ section presenter (contract §3.2, §13.1 T3): published questions grouped by category in the enum's order, each
 * group anchored `faq-<category>`, the category filter, answers rendered by SafeMarkdown only, and the contact link.
 */

it('is found by convention for the faq type', function (): void {
    expect(app(SectionRegistry::class)->presenterFor(SectionType::Faq))->toBeInstanceOf(FaqPresenter::class);
});

it('groups published questions by category in the enum order with their anchors', function (): void {
    $privacy = FaqItem::factory()->category(FaqCategory::Privacy)->create(['sort_order' => 1]);
    $generalSecond = FaqItem::factory()->category(FaqCategory::General)->create(['sort_order' => 2]);
    $generalFirst = FaqItem::factory()->category(FaqCategory::General)->create(['sort_order' => 1]);
    $students = FaqItem::factory()->category(FaqCategory::Students)->create();
    FaqItem::factory()->category(FaqCategory::General)->unpublished()->create();

    $payload = app(FaqPresenter::class)->present(
        ContentFixtures::section(SectionType::Faq, ['categories' => null, 'show_more_link' => true]),
        ContentFixtures::context(),
    );

    expect($payload->source)->toBe(SectionSource::Live)
        ->and(array_column($payload->data['groups'], 'category'))->toBe(['general', 'students', 'privacy'])
        ->and(array_column($payload->data['groups'], 'anchor'))->toBe(['faq-general', 'faq-students', 'faq-privacy'])
        ->and(array_column($payload->data['groups'][0]['items'], 'id'))->toBe([$generalFirst->uuid, $generalSecond->uuid])
        ->and($payload->data['groups'][1]['items'][0]['id'])->toBe($students->uuid)
        ->and($payload->data['groups'][2]['items'][0]['id'])->toBe($privacy->uuid);
});

it('keeps only the categories chosen for the section', function (): void {
    FaqItem::factory()->category(FaqCategory::General)->create();
    $app = FaqItem::factory()->category(FaqCategory::App)->create();

    $payload = app(FaqPresenter::class)->present(
        ContentFixtures::section(SectionType::Faq, ['categories' => ['app']], PublicPageKey::App),
        ContentFixtures::context(PublicPageKey::App),
    );

    expect(array_column($payload->data['groups'], 'category'))->toBe(['app'])
        ->and($payload->data['groups'][0]['items'][0]['id'])->toBe($app->uuid);
});

it('renders answers through SafeMarkdown only', function (): void {
    FaqItem::factory()->category(FaqCategory::General)->create([
        'answer' => ['ar' => "**مهم** <script>alert(1)</script>\n\n[رابط](javascript:alert(1)) و[الموقع](https://example.test)"],
    ]);

    $html = app(FaqPresenter::class)
        ->present(ContentFixtures::section(SectionType::Faq), ContentFixtures::context())
        ->data['groups'][0]['items'][0]['answer_html'];

    expect($html)->toContain('<strong>مهم</strong>')
        ->and($html)->toContain('href="https://example.test"')
        ->and($html)->not->toContain('<script')
        ->and($html)->not->toContain('javascript:');
});

it('marks a question and answer that fell back to Arabic on a French page', function (): void {
    FaqItem::factory()->category(FaqCategory::General)->create([
        'question' => ['ar' => 'سؤال بالعربية فقط؟'],
        'answer' => ['ar' => 'جواب بالعربية فقط.'],
    ]);

    $item = app(FaqPresenter::class)
        ->present(ContentFixtures::section(SectionType::Faq), ContentFixtures::context(PublicPageKey::Home, Locale::Fr))
        ->data['groups'][0]['items'][0];

    expect($item['question'])->toBe('سؤال بالعربية فقط؟')
        ->and($item['question_lang'])->toBe('ar')
        ->and($item['answer_lang'])->toBe('ar');
});

it('links to the contact page in the page language, except on the contact page', function (): void {
    FaqItem::factory()->category(FaqCategory::General)->create();

    $home = app(FaqPresenter::class)->present(
        ContentFixtures::section(SectionType::Faq, ['show_more_link' => true]),
        ContentFixtures::context(PublicPageKey::Home, Locale::Fr),
    );
    $contact = app(FaqPresenter::class)->present(
        ContentFixtures::section(SectionType::Faq, ['categories' => ['general'], 'show_more_link' => true], PublicPageKey::Contact),
        ContentFixtures::context(PublicPageKey::Contact, Locale::Fr),
    );

    expect($home->data['more_href'])->toBe('/fr/contact')
        ->and($contact->data['more_href'])->toBeNull();
});

it('drops placeholder questions in production and is empty without questions', function (): void {
    ContentFixtures::productionMode();

    FaqItem::factory()->category(FaqCategory::General)->create([
        'question' => ['ar' => '[TO FILL: سؤال]'],
        'answer' => ['ar' => 'جواب.'],
    ]);

    $payload = app(FaqPresenter::class)->present(ContentFixtures::section(SectionType::Faq), ContentFixtures::context());

    expect($payload->source)->toBe(SectionSource::Empty)
        ->and($payload->data['groups'])->toBe([]);
});
