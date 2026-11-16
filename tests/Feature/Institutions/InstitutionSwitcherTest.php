<?php

namespace Tests\Feature\Institutions;

use App\Enums\Role;
use App\Filament\Admin\Resources\Faculties\FacultyResource;
use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Models\Faculty;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Institutions\InstitutionMode;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->nationalAdmin = User::factory()->admin()->withTwoFactor()->create();
    $this->beta = createInstitution([
        'code' => 'UBETA',
        'name' => ['ar' => 'جامعة بيتا', 'fr' => 'Université Bêta', 'en' => 'Beta University'],
        'short_name' => ['ar' => 'بيتا', 'fr' => 'Bêta', 'en' => 'Beta'],
    ]);
});

it('stores the chosen institution and goes back to the admin page', function (): void {
    $referer = url('/admin/faculties');

    $this->actingAs($this->nationalAdmin)
        ->post(route('institution.switch'), ['institution' => $this->beta->uuid], ['referer' => $referer])
        ->assertRedirect($referer)
        ->assertSessionHas(CurrentInstitution::SESSION_KEY, $this->beta->id);

    Notification::assertNotified(__('institutions.switcher.switched', ['institution' => $this->beta->name]));
});

it('stores the choice of every institution', function (): void {
    $this->actingAs($this->nationalAdmin)
        ->withSession([CurrentInstitution::SESSION_KEY => $this->beta->id])
        ->post(route('institution.switch'), ['institution' => CurrentInstitution::ALL])
        ->assertRedirect(url('/admin'))
        ->assertSessionHas(CurrentInstitution::SESSION_KEY, CurrentInstitution::ALL);
});

it('shows only the chosen institution on the next request', function (): void {
    $betaFaculty = Faculty::factory()->forInstitution($this->beta)->create([
        'name' => ['ar' => 'كلية بيتا للعلوم', 'fr' => 'Faculté Bêta des sciences', 'en' => 'Beta Faculty of Science'],
    ]);
    $primaryFaculty = Faculty::factory()->create([
        'name' => ['ar' => 'كلية غرداية للآداب', 'fr' => 'Faculté de Ghardaïa des lettres', 'en' => 'Ghardaia Faculty of Letters'],
    ]);

    $this->actingAs($this->nationalAdmin)
        ->post(route('institution.switch'), ['institution' => $this->beta->uuid]);

    $this->get(FacultyResource::getUrl('index'))
        ->assertOk()
        ->assertSee($betaFaculty->getTranslation('name', 'ar'))
        ->assertDontSee($primaryFaculty->getTranslation('name', 'ar'));

    expect(CurrentInstitution::instance()->mode())->toBe(InstitutionMode::National)
        ->and(CurrentInstitution::instance()->id())->toBe($this->beta->id);
});

it('goes back to the resource list instead of a record page', function (): void {
    $referer = InstitutionResource::getUrl('view', ['record' => primaryInstitution()]);

    $this->actingAs($this->nationalAdmin)
        ->post(route('institution.switch'), ['institution' => $this->beta->uuid], ['referer' => $referer])
        ->assertRedirect(InstitutionResource::getUrl('index'));
});

it('never goes back to a page outside the admin panel', function (string $referer): void {
    $this->actingAs($this->nationalAdmin)
        ->post(route('institution.switch'), ['institution' => $this->beta->uuid], ['referer' => $referer])
        ->assertRedirect(url('/admin'));
})->with([
    'another site' => ['https://evil.example/admin/faculties'],
    'a look-alike host' => ['http://localhost.evil.example/admin'],
    'the public site' => ['http://localhost/partners/apply'],
    'a protocol-relative URL' => ['//evil.example/admin'],
    'another panel' => ['http://localhost/teacher'],
]);

it('rejects an unknown or malformed institution', function (string $value): void {
    $this->actingAs($this->nationalAdmin)
        ->withSession([CurrentInstitution::SESSION_KEY => $this->beta->id])
        ->post(route('institution.switch'), ['institution' => $value], ['referer' => 'https://evil.example/'])
        ->assertRedirect(url('/admin'))
        ->assertSessionHasErrors('institution')
        ->assertSessionHas(CurrentInstitution::SESSION_KEY, $this->beta->id);
})->with([
    'unknown uuid' => [(string) Str::uuid7()],
    'an id instead of a uuid' => ['1'],
    'empty' => [''],
]);

it('lets an inactive institution be chosen', function (): void {
    $inactive = createInstitution(['is_active' => false]);

    $this->actingAs($this->nationalAdmin)
        ->post(route('institution.switch'), ['institution' => $inactive->uuid])
        ->assertSessionHasNoErrors()
        ->assertSessionHas(CurrentInstitution::SESSION_KEY, $inactive->id);
});

it('forbids the switch to everyone but national administrators', function (Role $role): void {
    $this->actingAs(createUser($role))
        ->post(route('institution.switch'), ['institution' => $this->beta->uuid])
        ->assertForbidden()
        ->assertSessionMissing(CurrentInstitution::SESSION_KEY);
})->with([Role::InstitutionAdmin, Role::Teacher, Role::Student, Role::Partner, Role::MediaCell]);

it('does not make an institution administrator holding every permission national', function (): void {
    $institutionAdmin = createUser(Role::InstitutionAdmin);
    $institutionAdmin->givePermissionTo('Access:AllInstitutions');

    $this->actingAs($institutionAdmin)
        ->post(route('institution.switch'), ['institution' => CurrentInstitution::ALL])
        ->assertForbidden();
});

it('sends guests to the sign-in page', function (): void {
    $this->post(route('institution.switch'), ['institution' => $this->beta->uuid])
        ->assertRedirect(route('login'));
});

describe('switcher', function (): void {
    it('lists all institutions then every active institution while one is viewed', function (): void {
        $inactive = createInstitution(['is_active' => false, 'short_name' => ['ar' => 'جامعة مغلقة', 'fr' => 'Univ. fermée', 'en' => 'Closed Univ.']]);

        $this->actingAs($this->nationalAdmin);
        CurrentInstitution::instance()->viewAs($this->beta->id);

        $html = view('filament.admin.hooks.institution-switcher')->render();

        expect($html)
            ->toContain('action="'.route('institution.switch').'"')
            ->toContain('value="'.CurrentInstitution::ALL.'"')
            ->toContain(__('institutions.switcher.all'))
            ->toContain('value="'.primaryInstitution()->uuid.'"')
            ->toContain('value="'.$this->beta->uuid.'"')
            ->not->toContain($inactive->uuid)
            ->toMatch('/<option\s+value="'.preg_quote($this->beta->uuid, '/').'"\s+selected/')
            ->toContain('aria-label="'.__('institutions.switcher.apply').'"');
    });

    it('keeps the institution currently viewed even when it is inactive', function (): void {
        $inactive = createInstitution(['is_active' => false]);

        $this->actingAs($this->nationalAdmin);
        CurrentInstitution::instance()->viewAs($inactive->id);

        expect(view('filament.admin.hooks.institution-switcher')->render())
            ->toContain('value="'.$inactive->uuid.'"')
            ->toContain(__('institutions.switcher.inactive', ['name' => $inactive->short_name]));
    });

    it('selects every institution by default', function (): void {
        $this->actingAs($this->nationalAdmin);

        expect(view('filament.admin.hooks.institution-switcher')->render())
            ->toMatch('/<option\s+value="'.CurrentInstitution::ALL.'"\s+selected/');
    });

    it('renders nothing for anyone else', function (Role $role): void {
        $this->actingAs(createUser($role));

        expect(trim(view('filament.admin.hooks.institution-switcher')->render()))->toBe('');
    })->with([Role::InstitutionAdmin, Role::MediaCell]);

    it('appears in the admin panel topbar of a national administrator', function (): void {
        $this->actingAs($this->nationalAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('asr-institution-switcher', false)
            ->assertSee($this->beta->uuid, false);
    });
});
