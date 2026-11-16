<?php

use App\Enums\Role;
use App\Filament\Student\Widgets\AlumniCard;
use App\Models\Department;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Feature\I18n\Support\TranslationCatalog;

/*
 * Alumni keep the student panel and their hub, with the alumni card (App\Filament\Student\Widgets\AlumniCard).
 */

/**
 * A graduated member of the class of 2025 whose faculty and department are known.
 */
function graduateWithHistory(): User
{
    $department = Department::factory()->create();
    $alumnus = User::factory()->alumni(2025)->create();
    $alumnus->profile->update(['faculty_id' => $department->faculty_id, 'department_id' => $department->id]);

    return $alumnus->refresh()->load(['roles', 'profile.faculty', 'profile.department']);
}

it('keeps alumni on the student panel only', function (): void {
    $alumnus = User::factory()->alumni(2025)->create();

    expect($alumnus->canAccessPanel(Filament::getPanel('student')))->toBeTrue()
        ->and($alumnus->canAccessPanel(Filament::getPanel('teacher')))->toBeFalse()
        ->and($alumnus->canAccessPanel(Filament::getPanel('admin')))->toBeFalse()
        ->and($alumnus->homeUrl())->toBe(Filament::getPanel('student')->getUrl());

    $this->actingAs($alumnus)->get('/student')->assertOk();
    $this->actingAs($alumnus)->get('/admin')->assertRedirect(Filament::getPanel('student')->getUrl());
    $this->actingAs($alumnus)->get('/teacher')->assertRedirect(Filament::getPanel('student')->getUrl());
});

it('shows the alumni card with the class, the kept history and what comes later', function (): void {
    $alumnus = graduateWithHistory();
    $profile = $alumnus->profile;

    $this->actingAs($alumnus)
        ->get('/student')
        ->assertOk()
        ->assertSeeText(__('alumni.card.heading', ['year' => 2025], 'ar'))
        ->assertSeeText(__('alumni.card.history.heading', [], 'ar'))
        ->assertSeeText($profile->faculty->getTranslation('name', 'ar'))
        ->assertSeeText($profile->department->getTranslation('name', 'ar'))
        ->assertSeeText(__('enums.academic_level.m2', [], 'ar'))
        ->assertSeeText(__('alumni.card.later.items.mentoring.title', [], 'ar'))
        ->assertSeeText(__('alumni.card.later.items.opportunities.title', [], 'ar'))
        ->assertSeeText(__('alumni.card.later.items.spaces.title', [], 'ar'))
        ->assertSeeText(__('alumni.card.later.badge', [], 'ar'))
        // The rest of the hub stays.
        ->assertSeeText(__('dashboard.completion.heading', [], 'ar'));
});

it('renders the alumni card in the member’s language', function (): void {
    $alumnus = graduateWithHistory();
    $alumnus->forceFill(['locale' => 'fr'])->save();

    $this->actingAs($alumnus)
        ->get('/student')
        ->assertOk()
        ->assertSeeText(__('alumni.card.heading', ['year' => 2025], 'fr'))
        ->assertSeeText(__('alumni.card.later.heading', [], 'fr'));
});

it('names the alumni status without a year when none was recorded', function (): void {
    $alumnus = User::factory()->alumni(2025)->create();
    $alumnus->profile->forceFill(['graduation_year' => null])->save();

    $this->actingAs($alumnus)
        ->get('/student')
        ->assertOk()
        ->assertSeeText(__('alumni.card.heading_without_year', [], 'ar'));
});

it('shows the alumni card to alumni only', function (User $member): void {
    $this->actingAs($member)
        ->get('/student')
        ->assertOk()
        ->assertDontSeeText(__('alumni.card.later.heading', [], 'ar'));

    expect(AlumniCard::canView())->toBeFalse();
})->with([
    'student' => fn (): User => createUser(Role::Student),
    'staff member' => fn (): User => createStaff(),
]);

it('refuses to mount the alumni card for a member who is not an alumnus', function (): void {
    Filament::setCurrentPanel('student');
    $this->actingAs(createUser(Role::Student));

    Livewire::test(AlumniCard::class)->assertForbidden();
});

it('lets the alumni card be mounted for an alumnus', function (): void {
    Filament::setCurrentPanel('student');
    $this->actingAs(graduateWithHistory());

    expect(AlumniCard::canView())->toBeTrue();

    Livewire::test(AlumniCard::class)
        ->assertOk()
        ->assertSeeText(__('alumni.card.heading', ['year' => 2025]));
});

it('keeps the alumni copy free of numbers and company claims (contract §7.7)', function (string $locale): void {
    $problems = [];

    foreach (TranslationCatalog::flatten(TranslationCatalog::load("lang/{$locale}/alumni.php")) as $key => $message) {
        $withoutPlaceholders = (string) preg_replace('/:[A-Za-z_]+/', '', (string) $message);

        if (preg_match('/[0-9٠-٩]|ALGERIANSOR/u', $withoutPlaceholders) === 1) {
            $problems[] = "{$key}: {$message}";
        }
    }

    expect($problems)->toBeEmpty();
})->with(['ar', 'fr', 'en']);
