<?php

use App\Filament\Partner\Pages\MyAgreements;
use App\Models\Agreement;
use App\Models\User;
use App\Settings\FeatureSettings;
use Database\Seeders\DemoAgreementSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Feature\Outreach\Support\OutreachWorld;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The partner side of the agreements registry (Phase 8 contract §8.1, §8.3, §13 p8-partners): MyAgreements lists the
 * agreements of the partner's own organisation only, never the responsible persons, while the module is on; the
 * signed copy is served by the authorised download route.
 */

beforeEach(function (): void {
    PagesFixtures::fakeDisks();
    $this->world = OutreachWorld::create();
});

function attachSignedCopy(Agreement $agreement): string
{
    return (string) $agreement->addMediaFromString(DemoAgreementSeeder::demoPdf('TEST'))
        ->usingFileName('signed.pdf')
        ->toMediaCollection(Agreement::DOCUMENT_COLLECTION)
        ->uuid;
}

it('lists only the agreements of the partner organisation, without the responsible persons', function (): void {
    $w = $this->world;
    $w->partnerAgreement->update(['responsible_persons' => 'سري للمشرفين']);
    Filament::setCurrentPanel('partner');
    actingAs($w->partner);

    Livewire::test(MyAgreements::class)
        ->assertCanSeeTableRecords([$w->partnerAgreement])
        ->assertCanNotSeeTableRecords([$w->otherAgreement, $w->primaryAgreement])
        ->mountTableAction('view', $w->partnerAgreement)
        ->assertSee($w->partnerAgreement->getTranslation('title', 'ar'))
        ->assertDontSee('سري للمشرفين');

    get(MyAgreements::getUrl(panel: 'partner'))->assertOk()->assertDontSee('سري للمشرفين');
});

it('closes the page when the agreements module is off', function (): void {
    $settings = app(FeatureSettings::class);
    $settings->agreements = false;
    $settings->save();

    actingAs($this->world->partner);

    get(MyAgreements::getUrl(panel: 'partner'))->assertForbidden();
});

it('serves the signed copy to registry viewers and to the partner of the organisation only', function (): void {
    $w = $this->world;
    $uuid = attachSignedCopy($w->partnerAgreement);
    $otherUuid = attachSignedCopy($w->otherAgreement);
    $otherPartner = User::factory()->partner()->create();

    actingAs($w->national);
    get(route('agreements.files.show', $uuid))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    actingAs($w->partner);
    get(route('agreements.files.show', $uuid))->assertOk();
    get(route('agreements.files.show', $otherUuid))->assertNotFound();

    actingAs($otherPartner);
    get(route('agreements.files.show', $uuid))->assertNotFound();

    actingAs($w->admin['b']);
    get(route('agreements.files.show', $uuid))->assertNotFound();

    $w->partnerAgreement->delete();
    actingAs($w->partner);
    get(route('agreements.files.show', $uuid))->assertNotFound();
});
