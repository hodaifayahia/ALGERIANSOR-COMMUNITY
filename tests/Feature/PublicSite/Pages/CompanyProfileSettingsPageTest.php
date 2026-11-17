<?php

use App\Enums\Role;
use App\Filament\Admin\Pages\Settings\ManageCompanyProfileSettings;
use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Filament\Navigation\NavigationGroup;
use App\Models\Activity;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\User;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\CompanyProfileManifest;
use Database\Seeders\FacultySeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Livewire\Livewire;

/*
 * The company profile page (contract §2.6, §9.2): access, save with the settings audit trail, Arabic required, URL
 * rules (http(s), YouTube hosts), the lead faculty limited to the primary institution's faculties, the link to the
 * university's institution record and the "To fill" badges.
 */

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('sits in the Website group and opens for the admin and the media cell only', function (): void {
    expect(ManageCompanyProfileSettings::getNavigationGroup())->toBe(NavigationGroup::Website)
        ->and(ManageCompanyProfileSettings::getNavigationSort())->toBe(20);

    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    $this->get(ManageCompanyProfileSettings::getUrl())->assertOk();

    $this->actingAs(createUser(Role::MediaCell));
    $this->get(ManageCompanyProfileSettings::getUrl())->assertOk();

    foreach ([Role::InstitutionAdmin, Role::Teacher, Role::Student, Role::Partner] as $role) {
        $this->actingAs(createUser($role));
        Livewire::test(ManageCompanyProfileSettings::class)->assertForbidden();
    }
});

it('saves the company facts, a repeater and the typed fields, and logs the change', function (): void {
    $admin = asAdmin();

    Livewire::test(ManageCompanyProfileSettings::class)
        ->fillForm([
            'company_mission' => ['ar' => '  رسالتنا  ', 'fr' => 'Notre mission', 'en' => ''],
            'company_founding_year' => '2021',
            'company_website' => 'https://algeriansor.example',
            'featured_video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'contact_map_latitude' => '32.4909',
            'contact_map_longitude' => '3.6735',
            'agreement_status' => 'under_negotiation',
            'company_values' => [
                ['icon' => 'sprout', 'title' => ['ar' => 'التضامن', 'fr' => '', 'en' => null], 'description' => ['ar' => 'نعمل معًا.', 'fr' => null, 'en' => null]],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(CompanyProfileSettings::class)->refresh();

    expect($settings->company_mission)->toBe(['ar' => 'رسالتنا', 'fr' => 'Notre mission', 'en' => null])
        ->and($settings->company_founding_year)->toBe(2021)
        ->and($settings->company_website)->toBe('https://algeriansor.example')
        ->and($settings->featured_video_url)->toBe('https://youtu.be/dQw4w9WgXcQ')
        ->and($settings->contact_map_latitude)->toBe(32.4909)
        ->and($settings->agreement_status)->toBe('under_negotiation')
        ->and($settings->company_values)->toBe([
            ['icon' => 'sprout', 'title' => ['ar' => 'التضامن', 'fr' => null, 'en' => null], 'description' => ['ar' => 'نعمل معًا.', 'fr' => null, 'en' => null]],
        ]);

    $entry = Activity::query()->withoutGlobalScopes()->where('log_name', 'settings')->latest('id')->first();

    expect($entry?->properties->get('group'))->toBe('company_profile')
        ->and($entry?->causer_id)->toBe($admin->id)
        ->and($entry?->institution_id)->toBeNull();
});

it('requires the Arabic company name and validates URLs, years and videos', function (): void {
    asAdmin();

    Livewire::test(ManageCompanyProfileSettings::class)
        ->fillForm([
            'company_name' => ['ar' => '', 'fr' => 'ALGERIANSOR COMMUNITY', 'en' => null],
            'company_website' => 'javascript:alert(1)',
            'company_founding_year' => '1800',
            'explainer_video_url' => 'https://vimeo.com/123',
            'contact_map_latitude' => '95',
        ])
        ->call('save')
        ->assertHasFormErrors([
            'company_name.ar' => 'required',
            'company_website',
            'company_founding_year',
            'explainer_video_url',
            'contact_map_latitude',
        ]);
});

it('offers only the faculties of the primary institution as lead faculty', function (): void {
    $this->seed(FacultySeeder::class);
    asAdmin();

    $other = createInstitution();
    $foreign = Faculty::factory()->create(['institution_id' => $other->id]);
    $options = ManageCompanyProfileSettings::leadFacultyOptions();
    $primaryIds = Faculty::withoutInstitutionScope()->where('institution_id', Institution::primaryId())->pluck('id')->all();

    expect(array_keys($options))->toEqualCanonicalizing($primaryIds)
        ->and($options)->not->toHaveKey($foreign->id);

    Livewire::test(ManageCompanyProfileSettings::class)
        ->fillForm(['university_lead_faculty_id' => $foreign->id])
        ->call('save')
        ->assertHasFormErrors(['university_lead_faculty_id']);
});

it('links to the university institution record for its name, website and logo', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $this->get(ManageCompanyProfileSettings::getUrl())
        ->assertOk()
        ->assertSee(InstitutionResource::getUrl('edit', ['record' => Institution::primary()]), false)
        ->assertSee(__('pages.company_profile.university.edit'));
});

it('gives every list of the page visible Move up / Move down buttons (WCAG 2.5.7)', function (): void {
    asAdmin();

    $page = Livewire::test(ManageCompanyProfileSettings::class)->instance();
    $repeaters = [];

    foreach ($page->getSchema('form')?->getFlatComponents(withHidden: true) ?? [] as $component) {
        if ($component instanceof Repeater) {
            $repeaters[$component->getStatePath()] = $component->isReorderableWithButtons();
        }
    }

    expect(collect(array_keys($repeaters))->contains(fn (string $path): bool => str_ends_with($path, 'company_timeline')))->toBeTrue()
        ->and(count($repeaters))->toBeGreaterThan(5)
        ->and(array_keys(array_filter($repeaters, fn (bool $withButtons): bool => ! $withButtons)))->toBe([]);
});

it('marks the fields still holding a placeholder as to fill', function (): void {
    asAdmin();

    $page = Livewire::test(ManageCompanyProfileSettings::class)->instance();

    expect($page->needsInput('company_mission'))->toBeTrue()
        ->and($page->needsInput('company_founding_year'))->toBeTrue()
        ->and($page->needsInput('programme_concept'))->toBeFalse()
        ->and($page->needsInput('agreement_signed_at'))->toBeFalse();
});

it('shows the to fill badges of the values just saved in the response of the save', function (): void {
    asAdmin();

    $toFill = __('pages.company_profile.to_fill');
    $missionBadge = __('pages.company_profile.fields.company_mission').' · '.$toFill;
    $yearPlaceholder = collect(CompanyProfileManifest::fields())->firstWhere('property', 'company_founding_year')?->placeholder;
    $yearHasBadge = fn (TextInput $field): bool => $field->getHint() === $toFill && $field->getHintIcon() !== null;

    expect($yearPlaceholder)->toBeString();

    $page = Livewire::test(ManageCompanyProfileSettings::class)
        ->assertSee($missionBadge)
        ->assertSee($yearPlaceholder)
        ->assertFormFieldExists('company_founding_year', $yearHasBadge);

    $page->fillForm([
        'company_mission' => ['ar' => 'رسالتنا', 'fr' => null, 'en' => null],
        'company_founding_year' => '2021',
    ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertDontSee($missionBadge)
        ->assertDontSee($yearPlaceholder)
        ->assertFormFieldExists('company_founding_year', fn (TextInput $field): bool => $field->getHint() === null && $field->getHintIcon() === null);

    $page->fillForm(['company_founding_year' => null])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertSee($yearPlaceholder)
        ->assertFormFieldExists('company_founding_year', $yearHasBadge);
});
