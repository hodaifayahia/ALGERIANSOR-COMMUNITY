<?php

use App\Enums\FaqCategory;
use App\Filament\Admin\Resources\FaqItems\Pages\CreateFaqItem;
use App\Filament\Admin\Resources\FaqItems\Pages\EditFaqItem;
use App\Filament\Admin\Resources\FaqItems\Pages\ListFaqItems;
use App\Models\Activity;
use App\Models\FaqItem;
use App\Support\PublicSite\ContentVersion;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * FAQ resource (contract §9.2): create, validation, edit, delete, category filter and reordering.
 */

it('creates a question with its translations', function (): void {
    ContentFixtures::signInAdmin();

    Livewire::test(CreateFaqItem::class)
        ->fillForm([
            'category' => FaqCategory::Students->value,
            'sort_order' => 3,
            'is_published' => true,
            'question' => ['ar' => 'كيف أسجّل في المنصة؟', 'fr' => 'Comment m’inscrire ?', 'en' => null],
            'answer' => ['ar' => 'أنشئ حسابًا ببريدك الجامعي.', 'fr' => null, 'en' => null],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $item = FaqItem::query()->sole();

    expect($item->category)->toBe(FaqCategory::Students)
        ->and($item->getTranslations('question'))->toBe(['ar' => 'كيف أسجّل في المنصة؟', 'fr' => 'Comment m’inscrire ?'])
        ->and(Activity::query()->withoutGlobalScopes()->where('subject_id', $item->id)->where('subject_type', $item->getMorphClass())->value('institution_id'))->toBeNull();
});

it('requires the category and the Arabic question and answer', function (): void {
    ContentFixtures::signInAdmin();

    Livewire::test(CreateFaqItem::class)
        ->fillForm([
            'category' => null,
            'question' => ['ar' => '', 'fr' => 'Question ?', 'en' => null],
            'answer' => ['ar' => '', 'fr' => 'Réponse.', 'en' => null],
        ])
        ->call('create')
        ->assertHasFormErrors(['category' => 'required', 'question.ar' => 'required', 'answer.ar' => 'required']);
});

it('edits, filters and deletes questions', function (): void {
    ContentFixtures::signInAdmin();
    $app = FaqItem::factory()->category(FaqCategory::App)->create();
    $privacy = FaqItem::factory()->category(FaqCategory::Privacy)->create();

    Livewire::test(EditFaqItem::class, ['record' => $app->getRouteKey()])
        ->fillForm(['is_published' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($app->refresh()->is_published)->toBeFalse();

    Livewire::test(ListFaqItems::class)
        ->filterTable('category', FaqCategory::App->value)
        ->assertCanSeeTableRecords([$app])
        ->assertCanNotSeeTableRecords([$privacy])
        ->resetTableFilters()
        ->callAction(TestAction::make('delete')->table($privacy));

    expect(FaqItem::query()->whereKey($privacy->id)->exists())->toBeFalse();
});

it('reorders questions and bumps the public content version', function (): void {
    ContentFixtures::signInAdmin();
    $first = FaqItem::factory()->category(FaqCategory::General)->create(['sort_order' => 1]);
    $second = FaqItem::factory()->category(FaqCategory::General)->create(['sort_order' => 2]);
    $version = ContentVersion::current();

    Livewire::test(ListFaqItems::class)
        ->call('reorderTable', [(string) $second->getKey(), (string) $first->getKey()]);

    expect($second->refresh()->sort_order)->toBeLessThan($first->refresh()->sort_order)
        ->and(ContentVersion::current())->toBeGreaterThan($version);
});
