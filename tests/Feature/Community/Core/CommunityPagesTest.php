<?php

use App\Filament\Student\Pages\Community\Feed as StudentFeed;
use App\Filament\Student\Pages\Community\Spaces as StudentSpaces;
use App\Filament\Student\Pages\Community\ViewPost as StudentViewPost;
use App\Filament\Student\Pages\Community\ViewSpace as StudentViewSpace;
use App\Filament\Teacher\Pages\Community\Feed as TeacherFeed;
use App\Filament\Teacher\Pages\Community\Spaces as TeacherSpaces;
use App\Filament\Teacher\Pages\Community\ViewPost as TeacherViewPost;
use App\Filament\Teacher\Pages\Community\ViewSpace as TeacherViewSpace;
use App\Settings\FeatureSettings;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The eight member pages (Phase 4 contract §8.1, §14): same URLs in the student and teacher panels, open to
 * participants only, and 404 for spaces and posts the member cannot see.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
});

it('serves the four community pages of both panels to participants', function (): void {
    $world = $this->world;

    actingAs($world->student['a']);
    get(StudentFeed::getUrl(panel: 'student'))->assertOk();
    get(StudentSpaces::getUrl(panel: 'student'))->assertOk();
    get(StudentViewSpace::getUrl(['space' => $world->open['a']->uuid], panel: 'student'))->assertOk()->assertSee($world->open['a']->name);
    get(StudentViewPost::getUrl(['post' => $world->posts['a']['question']->uuid], panel: 'student'))->assertOk();

    actingAs($world->owner['a']);
    get(TeacherFeed::getUrl(panel: 'teacher'))->assertOk();
    get(TeacherSpaces::getUrl(panel: 'teacher'))->assertOk();
    get(TeacherViewSpace::getUrl(['space' => $world->invite['a']->uuid], panel: 'teacher'))->assertOk();
    get(TeacherViewPost::getUrl(['post' => $world->posts['a']['reflection']->uuid], panel: 'teacher'))->assertOk();
});

it('uses the contract URLs and route names', function (): void {
    expect(StudentFeed::getUrl(panel: 'student'))->toEndWith('/student/community')
        ->and(TeacherSpaces::getUrl(panel: 'teacher'))->toEndWith('/teacher/community/spaces')
        ->and(StudentViewSpace::getUrl(['space' => 'x'], panel: 'student'))->toEndWith('/student/community/spaces/x')
        ->and(TeacherViewPost::getUrl(['post' => 'y'], panel: 'teacher'))->toEndWith('/teacher/community/posts/y')
        ->and(route('filament.student.pages.community.space', ['space' => 'x']))->toEndWith('/student/community/spaces/x')
        ->and(route('filament.teacher.pages.community.post', ['post' => 'y']))->toEndWith('/teacher/community/posts/y');
});

it('refuses the pages when the community module is off', function (): void {
    $settings = app(FeatureSettings::class);
    $settings->community = false;
    $settings->save();

    actingAs($this->world->student['a']);
    get(StudentFeed::getUrl(panel: 'student'))->assertForbidden();
    get(StudentViewSpace::getUrl(['space' => $this->world->open['a']->uuid], panel: 'student'))->assertForbidden();
});

it('keeps partners and administrators out of the member pages', function (): void {
    actingAs($this->world->partner);
    get(StudentFeed::getUrl(panel: 'student'))->assertRedirect();

    actingAs($this->world->admin['a']);
    get(TeacherFeed::getUrl(panel: 'teacher'))->assertRedirect();

    expect(StudentFeed::canAccess())->toBeFalse();
});

it('answers 404 for spaces and posts the member cannot see', function (): void {
    $world = $this->world;
    actingAs($world->student['a']);

    get(StudentViewSpace::getUrl(['space' => $world->open['b']->uuid], panel: 'student'))->assertNotFound();
    get(StudentViewPost::getUrl(['post' => $world->posts['b']['discussion']->uuid], panel: 'student'))->assertNotFound();
    get(StudentViewSpace::getUrl(['space' => 'not-a-uuid'], panel: 'student'))->assertNotFound();

    actingAs($world->outsider['a']);
    get(StudentViewSpace::getUrl(['space' => $world->invite['a']->uuid], panel: 'student'))->assertNotFound();
    get(StudentViewPost::getUrl(['post' => $world->posts['a']['invite']->uuid], panel: 'student'))->assertNotFound();
    get(StudentViewPost::getUrl(['post' => $world->posts['a']['hidden']->uuid], panel: 'student'))->assertNotFound();

    actingAs($world->banned['a']);
    get(StudentViewSpace::getUrl(['space' => $world->open['a']->uuid], panel: 'student'))->assertNotFound();
});

it('shows the feed and the directory in the navigation', function (): void {
    actingAs($this->world->student['a']);

    get(StudentFeed::getUrl(panel: 'student'))
        ->assertSee(__('navigation.pages.community_feed'))
        ->assertSee(__('navigation.pages.community_spaces'));
});
