<?php

use App\Actions\Account\ExportPersonalData;
use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\NotificationCategory;
use App\Enums\Role;
use App\Filament\Admin\Pages\Settings\ManageProjectSettings;
use App\Filament\Admin\Resources\MfiJourneys\MfiJourneyResource;
use App\Filament\Admin\Resources\PitchDays\PitchDayResource;
use App\Filament\Admin\Resources\Projects\ProjectResource;
use App\Filament\Shared\Pages\Incubator\MenteeJourney;
use App\Filament\Shared\Pages\Incubator\Mentees;
use App\Filament\Shared\Pages\Incubator\MyJourney;
use App\Filament\Shared\Pages\Incubator\PitchJury;
use App\Filament\Shared\Pages\Notifications\NotificationSettings;
use App\Filament\Shared\Pages\Projects\MyProjects;
use App\Filament\Shared\Pages\Projects\ProjectReviews;
use App\Filament\Shared\Pages\Projects\ProjectVoting;
use App\Filament\Shared\Pages\Projects\ProjectWorkspace;
use App\Filament\Shared\Pages\Projects\ReviewProject;
use App\Models\User;
use App\Settings\FeatureSettings;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Role as RoleModel;
use Tests\Feature\Projects\Support\ProjectWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Phase 7 access (contract §5.3, §8, §10): permissions and the matrix, every member page and committee resource
 * (200 allowed, 403 wrong panel/role/flag off, 404 other institution), routes, and the privacy wiring.
 */

beforeEach(function (): void {
    $this->world = ProjectWorld::create();
});

function projectsModuleOff(string $feature): void
{
    $settings = app(FeatureSettings::class);
    $settings->{$feature} = false;
    $settings->save();
}

it('gives administrators the projects permissions and members none', function (): void {
    $groups = config('asr-permissions.groups');
    $institutionAdmin = RoleModel::findByName(Role::InstitutionAdmin->value)->permissions->pluck('name');

    expect($groups['projects'])->toHaveCount(25)
        ->toContain('Update:Project', 'DeleteAny:MfiJourney', 'ForceDelete:PitchDay', 'View:ManageProjectSettings')
        ->and($institutionAdmin)->toContain('Update:Project', 'Update:MfiJourney', 'Create:PitchDay')
        ->and($institutionAdmin)->not->toContain('View:ManageProjectSettings')
        ->and(RoleModel::findByName(Role::Admin->value)->hasPermissionTo('View:ManageProjectSettings'))->toBeTrue();

    foreach ([Role::Teacher, Role::Student, Role::Partner, Role::MediaCell] as $role) {
        expect(RoleModel::findByName($role->value)->permissions->pluck('name')->intersect($groups['projects']))->toBeEmpty();
    }

    expect(config('filament-shield.resources.manage'))->toHaveKeys([ProjectResource::class, MfiJourneyResource::class, PitchDayResource::class])
        ->and(config('filament-shield.pages.exclude'))->toContain(MyProjects::class, ProjectWorkspace::class, ProjectVoting::class, ProjectReviews::class, ReviewProject::class, MyJourney::class, Mentees::class, MenteeJourney::class, PitchJury::class)
        ->and(Artisan::call('asr:permissions-matrix', ['--check' => true]))->toBe(0);
});

it('uses the contract URLs and route names', function (): void {
    expect(MyProjects::getUrl(panel: 'student'))->toEndWith('/student/projects')
        ->and(ProjectWorkspace::getUrl(['project' => 'x'], panel: 'student'))->toEndWith('/student/projects/x')
        ->and(ProjectVoting::getUrl(panel: 'teacher'))->toEndWith('/teacher/project-voting')
        ->and(ProjectReviews::getUrl(panel: 'teacher'))->toEndWith('/teacher/project-reviews')
        ->and(ReviewProject::getUrl(['review' => 'y'], panel: 'teacher'))->toEndWith('/teacher/project-reviews/y')
        ->and(MyJourney::getUrl(panel: 'student'))->toEndWith('/student/incubator')
        ->and(Mentees::getUrl(panel: 'teacher'))->toEndWith('/teacher/mentees')
        ->and(MenteeJourney::getUrl(['journey' => 'z'], panel: 'teacher'))->toEndWith('/teacher/mentees/z')
        ->and(PitchJury::getUrl(panel: 'admin'))->toEndWith('/admin/pitch-jury')
        ->and(ManageProjectSettings::getUrl(panel: 'admin'))->toEndWith('/admin/settings/projects')
        ->and(route('projects.index'))->toEndWith('/projects')
        ->and(route('fr.projects.index'))->toEndWith('/fr/projects')
        ->and(route('incubator.index'))->toEndWith('/incubator')
        ->and(route('en.incubator.index'))->toEndWith('/en/incubator')
        ->and(route('projects.files.show', '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d'))->toEndWith('/projects/files/9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d')
        ->and(route('incubator.files.show', '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d'))->toEndWith('/incubator/files/9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d');
});

it('serves the member pages to the members they are for', function (): void {
    $world = $this->world;

    actingAs($world->lead['a']);
    get(MyProjects::getUrl(panel: 'student'))->assertOk();
    get(ProjectWorkspace::getUrl(['project' => $world->draft['a']->uuid], panel: 'student'))->assertOk()->assertSee($world->draft['a']->title);
    get(ProjectVoting::getUrl(panel: 'student'))->assertOk();
    get(MyJourney::getUrl(panel: 'student'))->assertOk();

    actingAs($world->reviewer['a']);
    get(ProjectVoting::getUrl(panel: 'teacher'))->assertOk();
    get(ProjectReviews::getUrl(panel: 'teacher'))->assertOk();
    get(ReviewProject::getUrl(['review' => $world->review['a']->uuid], panel: 'teacher'))->assertOk();
    get(PitchJury::getUrl(panel: 'teacher'))->assertOk();

    actingAs($world->mentor['a']);
    get(Mentees::getUrl(panel: 'teacher'))->assertOk();
    get(MenteeJourney::getUrl(['journey' => $world->journey['a']->uuid], panel: 'teacher'))->assertOk();
});

it('serves the committee resources to administrators and the settings page to national administrators', function (): void {
    $world = $this->world;

    actingAs($world->admin['a']);
    get(ProjectResource::getUrl(panel: 'admin'))->assertOk();
    get(ProjectResource::getUrl('view', ['record' => $world->underReview['a']->uuid], panel: 'admin'))->assertOk();
    get(MfiJourneyResource::getUrl(panel: 'admin'))->assertOk();
    get(MfiJourneyResource::getUrl('view', ['record' => $world->journey['a']->uuid], panel: 'admin'))->assertOk();
    get(PitchDayResource::getUrl(panel: 'admin'))->assertOk();
    get(PitchDayResource::getUrl('create', panel: 'admin'))->assertOk();
    get(PitchDayResource::getUrl('edit', ['record' => $world->pitchDay['a']->uuid], panel: 'admin'))->assertOk();
    get(ManageProjectSettings::getUrl(panel: 'admin'))->assertForbidden();
    get(PitchJury::getUrl(panel: 'admin'))->assertForbidden();

    get(ProjectResource::getUrl('view', ['record' => $world->underReview['b']->uuid], panel: 'admin'))->assertNotFound();
    get(MfiJourneyResource::getUrl('view', ['record' => $world->journey['b']->uuid], panel: 'admin'))->assertNotFound();
    get(PitchDayResource::getUrl('edit', ['record' => $world->pitchDay['b']->uuid], panel: 'admin'))->assertNotFound();

    actingAs($world->national);
    get(ManageProjectSettings::getUrl(panel: 'admin'))->assertOk()->assertSee(__('settings.pages.projects.title'));
    get(ProjectResource::getUrl(panel: 'admin'))->assertOk();
});

it('refuses the pages of the wrong panel or role', function (): void {
    $world = $this->world;

    actingAs($world->admin['a']);
    get(MyProjects::getUrl(panel: 'admin'))->assertForbidden();
    get(ProjectVoting::getUrl(panel: 'admin'))->assertForbidden();
    get(ProjectReviews::getUrl(panel: 'admin'))->assertForbidden();
    get(MyJourney::getUrl(panel: 'admin'))->assertForbidden();
    get(Mentees::getUrl(panel: 'admin'))->assertForbidden();

    actingAs($world->partner);
    get(MyProjects::getUrl(panel: 'partner'))->assertForbidden();
    get(ProjectVoting::getUrl(panel: 'partner'))->assertForbidden();
    get(MyJourney::getUrl(panel: 'partner'))->assertForbidden();
    get(PitchJury::getUrl(panel: 'partner'))->assertForbidden();

    actingAs($world->reviewer['a']);
    get(MyProjects::getUrl(panel: 'teacher'))->assertForbidden();
    get(MyJourney::getUrl(panel: 'teacher'))->assertForbidden();

    actingAs($world->lead['a']);
    get(ProjectReviews::getUrl(panel: 'student'))->assertForbidden();
    get(Mentees::getUrl(panel: 'student'))->assertForbidden();
    get(PitchJury::getUrl(panel: 'student'))->assertForbidden();

    actingAs($world->mentor['a']);
    get(PitchJury::getUrl(panel: 'teacher'))->assertForbidden();
});

it('refuses the pages and resources when their module is off', function (): void {
    $world = $this->world;

    projectsModuleOff('projects');
    projectsModuleOff('incubator');

    actingAs($world->lead['a']);
    foreach ([MyProjects::class, ProjectVoting::class, MyJourney::class] as $page) {
        get($page::getUrl(panel: 'student'))->assertForbidden();
    }
    get(ProjectWorkspace::getUrl(['project' => $world->draft['a']->uuid], panel: 'student'))->assertForbidden();

    actingAs($world->reviewer['a']);
    get(ProjectReviews::getUrl(panel: 'teacher'))->assertForbidden();
    get(PitchJury::getUrl(panel: 'teacher'))->assertForbidden();

    actingAs($world->mentor['a']);
    get(Mentees::getUrl(panel: 'teacher'))->assertForbidden();

    actingAs($world->admin['a']);
    get(ProjectResource::getUrl(panel: 'admin'))->assertForbidden();
    get(MfiJourneyResource::getUrl(panel: 'admin'))->assertForbidden();
    get(PitchDayResource::getUrl(panel: 'admin'))->assertForbidden();
});

it('answers 404 for records of another institution or that the member cannot see', function (): void {
    $world = $this->world;

    actingAs($world->lead['a']);
    get(ProjectWorkspace::getUrl(['project' => $world->draft['b']->uuid], panel: 'student'))->assertNotFound();
    get(ProjectWorkspace::getUrl(['project' => 'not-a-uuid'], panel: 'student'))->assertNotFound();

    actingAs($world->outsider['a']);
    get(ProjectWorkspace::getUrl(['project' => $world->draft['a']->uuid], panel: 'student'))->assertNotFound();

    actingAs($world->reviewer['a']);
    get(ReviewProject::getUrl(['review' => $world->review['b']->uuid], panel: 'teacher'))->assertNotFound();

    actingAs($world->mentor['a']);
    get(ReviewProject::getUrl(['review' => $world->review['a']->uuid], panel: 'teacher'))->assertNotFound();
    get(MenteeJourney::getUrl(['journey' => $world->journey['b']->uuid], panel: 'teacher'))->assertNotFound();

    actingAs($world->reviewer['a']);
    get(MenteeJourney::getUrl(['journey' => $world->journey['a']->uuid], panel: 'teacher'))->assertNotFound();
});

it('serves the public pages and hides the private files', function (): void {
    get(route('projects.index'))->assertOk();
    get(route('incubator.index'))->assertOk();
    get(route('fr.projects.index'))->assertOk();
    get(route('en.incubator.index'))->assertOk();

    actingAs($this->world->lead['a']);
    get(route('projects.files.show', '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d'))->assertNotFound();
    get(route('incubator.files.show', '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d'))->assertNotFound();
});

it('offers the projects notification category in the settings page', function (): void {
    actingAs($this->world->lead['a']);

    get(NotificationSettings::getUrl(panel: 'student'))->assertOk()->assertSee(NotificationCategory::Projects->getLabel());
});

it('exports and purges the projects data of a member', function (): void {
    $student = $this->world->outsider['a'];

    expect(app(ExportPersonalData::class)->handle($student))->toHaveKeys(['projects', 'incubator']);

    $student->delete();
    app(PurgeDeletedAccount::class)->handle($student);

    expect(User::withTrashed()->whereKey($student->id)->exists())->toBeFalse();
});
