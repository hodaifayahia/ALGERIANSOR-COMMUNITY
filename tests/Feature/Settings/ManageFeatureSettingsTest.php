<?php

use App\Filament\Admin\Pages\Settings\ManageFeatureSettings;
use App\Models\User;
use App\Settings\FeatureSettings;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('offers exactly one toggle for every module', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $component = Livewire::test(ManageFeatureSettings::class);

    foreach (FeatureSettings::FEATURES as $feature) {
        $component->assertFormFieldExists($feature);
    }

    expect(array_merge(...array_values(ManageFeatureSettings::AREAS)))->toEqualCanonicalizing(FeatureSettings::FEATURES);
});

it('switches modules off and leaves the others on', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageFeatureSettings::class)
        ->fillForm(['messaging' => false, 'web_push' => false, 'gamification' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    $features = app(FeatureSettings::class)->refresh();

    expect($features->enabled('messaging'))->toBeFalse()
        ->and($features->enabled('web_push'))->toBeFalse()
        ->and($features->enabled('gamification'))->toBeFalse()
        ->and($features->enabled('community'))->toBeTrue()
        ->and($features->enabled('events'))->toBeTrue();
});
