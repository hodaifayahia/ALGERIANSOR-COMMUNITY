<?php

use App\Filament\Shared\Pages\Onboarding;
use App\Filament\Student\Pages\Community\Spaces as StudentSpaces;
use App\Filament\Teacher\Pages\Community\Feed as TeacherFeed;
use App\Filament\Teacher\Pages\Community\Spaces as TeacherSpaces;
use App\Models\Cause;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Settings\FeatureSettings;
use App\Support\Institutions\CurrentInstitution;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Onboarding step 3 lists up to three real open spaces of the member's institution, read-only (ADR P4-P), and the
 * hubs link their spaces teaser to the directory (Phase 4 contract §15, p4-spaces edits).
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
});

it('lists up to three open spaces of the institution in the onboarding, the busiest first', function (): void {
    $world = $this->world;
    $busy = CurrentInstitution::instance()->runUnrestricted(function () use ($world): Space {
        $busy = Space::factory()->forInstitution($world->a)->open()->create(['name' => 'فضاء الماء']);
        SpaceMember::factory()->count(3)->create(['space_id' => $busy->id]);
        Space::factory()->forInstitution($world->a)->open()->create(['name' => 'فضاء هادئ']);
        $middle = Space::factory()->forInstitution($world->a)->open()->create(['name' => 'فضاء متوسط']);
        SpaceMember::factory()->create(['space_id' => $middle->id]);

        return $busy;
    });

    $student = User::factory()->forInstitution($world->a)->student()->notOnboarded()->create();
    $cause = Cause::factory()->create();
    Filament::setCurrentPanel('student');
    actingAs($student);

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $cause->id]])
        ->goToWizardStep(3)
        ->assertSeeText($busy->name)
        ->assertSeeText($world->open['a']->name)
        ->assertSeeText('فضاء متوسط')
        ->assertDontSeeText('فضاء هادئ')
        ->assertDontSeeText($world->request['a']->name)
        ->assertDontSeeText($world->invite['a']->name)
        ->assertDontSeeText($world->open['b']->name)
        ->assertDontSeeHtml('wire:click="join')
        ->assertSeeText(__('onboarding.steps.spaces.list.text', [], 'ar'));
});

it('shows no space in the onboarding when the community is off', function (): void {
    $settings = app(FeatureSettings::class);
    $settings->community = false;
    $settings->save();

    $teacher = User::factory()->forInstitution($this->world->a)->teacher()->notOnboarded()->create();
    $cause = Cause::factory()->create();
    Filament::setCurrentPanel('teacher');
    actingAs($teacher);

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $cause->id]])
        ->goToWizardStep(3)
        ->assertSeeText(__('onboarding.steps.spaces.list.empty', [], 'ar'))
        ->assertDontSeeText($this->world->open['a']->name)
        ->assertSeeText(__('onboarding.steps.spaces.teacher.heading', [], 'ar'));
});

it('links the spaces teaser of both hubs to the directory', function (): void {
    actingAs($this->world->student['a']);
    get('/student')->assertOk()
        ->assertSee(StudentSpaces::getUrl(panel: 'student'))
        ->assertSeeText(__('dashboard.teasers.student.items.spaces.cta', [], 'ar'));

    actingAs($this->world->owner['a']);
    get('/teacher')->assertOk()
        ->assertSee(TeacherSpaces::getUrl(panel: 'teacher'))
        ->assertSeeText(__('dashboard.teasers.teacher.items.spaces.cta', [], 'ar'));
});

it('links the teacher reflections teaser to the reflections of the feed', function (): void {
    actingAs($this->world->owner['a']);
    get('/teacher')->assertOk()
        ->assertSee(e(TeacherFeed::getUrl(['type' => 'reflection'], panel: 'teacher')), false)
        ->assertSeeText(__('dashboard.teasers.teacher.items.reflections.cta', [], 'ar'));
});

it('keeps the teaser as a preview when the community is off', function (): void {
    $settings = app(FeatureSettings::class);
    $settings->community = false;
    $settings->save();

    actingAs($this->world->student['a']);
    get('/student')->assertOk()
        ->assertDontSeeText(__('dashboard.teasers.student.items.spaces.cta', [], 'ar'))
        ->assertSeeText(__('dashboard.teasers.student.items.spaces.title', [], 'ar'));
});
