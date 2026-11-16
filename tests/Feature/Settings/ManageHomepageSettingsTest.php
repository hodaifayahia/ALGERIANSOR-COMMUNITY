<?php

use App\Filament\Admin\Pages\Settings\ManageHomepageSettings;
use App\Models\User;
use App\Settings\HomepageSettings;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('saves the hero texts per language and the optional sections', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageHomepageSettings::class)
        ->fillForm([
            'hero_title' => ['ar' => 'المسؤولية الاجتماعية تبدأ من الحرم الجامعي', 'fr' => 'La responsabilité sociale commence sur le campus', 'en' => ''],
            'hero_subtitle' => ['ar' => 'بادِر، وتطوَّع، ووثِّق أثرك.', 'fr' => null, 'en' => 'Act, volunteer and record your impact.'],
            'hero_primary_cta' => ['ar' => 'أنشئ حسابك', 'fr' => 'Créer un compte', 'en' => 'Create an account'],
            'hero_secondary_cta' => ['ar' => 'تصفَّح المبادرات', 'fr' => 'Parcourir les initiatives', 'en' => 'Browse initiatives'],
            'show_values_block' => false,
            'show_live_counters' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(HomepageSettings::class)->refresh();

    expect($settings->hero_title)->toBe(['ar' => 'المسؤولية الاجتماعية تبدأ من الحرم الجامعي', 'fr' => 'La responsabilité sociale commence sur le campus', 'en' => null])
        ->and($settings->hero_subtitle)->toBe(['ar' => 'بادِر، وتطوَّع، ووثِّق أثرك.', 'fr' => null, 'en' => 'Act, volunteer and record your impact.'])
        ->and($settings->hero_primary_cta)->toBe(['ar' => 'أنشئ حسابك', 'fr' => 'Créer un compte', 'en' => 'Create an account'])
        ->and($settings->show_values_block)->toBeFalse()
        ->and($settings->show_live_counters)->toBeFalse()
        ->and($settings->translated('hero_title', 'en'))->toBe('المسؤولية الاجتماعية تبدأ من الحرم الجامعي');
});

it('requires the Arabic hero title', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageHomepageSettings::class)
        ->fillForm(['hero_title' => ['ar' => '   ', 'fr' => 'Titre', 'en' => 'Title']])
        ->call('save')
        ->assertHasFormErrors(['hero_title.ar' => 'required']);

    expect(app(HomepageSettings::class)->refresh()->hero_title)->toBe(HomepageSettings::defaults()['hero_title']);
});

it('keeps the button labels short', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageHomepageSettings::class)
        ->fillForm(['hero_primary_cta' => ['ar' => str_repeat('ب', 41)]])
        ->call('save')
        ->assertHasFormErrors(['hero_primary_cta.ar' => 'max']);
});
