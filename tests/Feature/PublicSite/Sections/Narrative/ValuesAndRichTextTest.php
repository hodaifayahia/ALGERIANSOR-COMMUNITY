<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use Database\Seeders\PublicSiteSeeder;
use Tests\Feature\PublicSite\Sections\Narrative\Support\NarrativeSections;

/*
 * values_block reads database/data/values.json; rich_text renders Markdown only through SafeMarkdown.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
    $this->values = json_decode((string) file_get_contents(database_path('data/values.json')), true);
});

it('presents the verse and the hadith of values.json, translated outside Arabic', function (): void {
    $section = NarrativeSections::section(SectionType::ValuesBlock, PublicPageKey::About);
    $ar = NarrativeSections::present($section, Locale::Ar);
    $fr = NarrativeSections::present($section, Locale::Fr);

    expect($ar->source->value)->toBe('static')
        ->and($ar->data['quotes'])->toBe([
            ['key' => 'verse', 'text' => $this->values['verse']['ar'], 'translation' => null],
            ['key' => 'hadith', 'text' => $this->values['hadith']['ar'], 'translation' => null],
        ])
        ->and($fr->data['quotes'][0]['text'])->toBe($this->values['verse']['ar'])
        ->and($fr->data['quotes'][0]['translation'])->toBe($this->values['verse']['fr'])
        ->and($fr->data['quotes'][1]['translation'])->toBe($this->values['hadith']['fr']);
});

it('renders the free text body through SafeMarkdown', function (): void {
    $section = NarrativeSections::section(SectionType::RichText, PublicPageKey::Impact);
    NarrativeSections::setContent($section, ['body' => [
        'ar' => '**مهم** <script>alert(1)</script> [رابط](javascript:alert(1))',
        'fr' => 'Texte *simple*.',
    ]]);

    $ar = NarrativeSections::present($section, Locale::Ar);
    $fr = NarrativeSections::present($section, Locale::Fr);

    expect($ar->source->value)->toBe('static')
        ->and($ar->data['html'])->toContain('<strong>مهم</strong>')
        ->and($ar->data['html'])->not->toContain('<script')
        ->and($ar->data['html'])->not->toContain('javascript:')
        ->and($fr->data['html'])->toContain('<em>simple</em>')
        ->and($fr->data)->not->toHaveKey('lang');
});

it('marks a free text filled only in Arabic with its language and drops an empty body', function (): void {
    $section = NarrativeSections::section(SectionType::RichText, PublicPageKey::Impact);
    NarrativeSections::setContent($section, ['body' => ['ar' => 'نص عربي']]);

    expect(NarrativeSections::present($section, Locale::En)->data['lang'])->toBe('ar');

    NarrativeSections::setContent($section, ['body' => ['ar' => '[TO FILL: method]']]);
    NarrativeSections::stripPlaceholders();

    expect(NarrativeSections::present($section, Locale::En))->toBeNull();
});
