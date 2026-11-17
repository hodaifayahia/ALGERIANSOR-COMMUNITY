<?php

use App\Enums\ClubOffice;
use App\Enums\SpaceAccess;
use App\Enums\SpaceKind;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Filament\Student\Pages\Community\Spaces as StudentSpaces;
use App\Filament\Student\Pages\Community\ViewSpace as StudentViewSpace;
use App\Filament\Teacher\Pages\Community\Spaces as TeacherSpaces;
use App\Filament\Teacher\Pages\Community\ViewSpace as TeacherViewSpace;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Notifications\Community\SpaceInvitationReceived;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The spaces directory and the space page (Phase 4 contract §8.1): tabs, search, card actions, header state actions,
 * members management, create / edit / delete, and the institution isolation.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CommunityWorld::create();
});

function spacesSignIn(string $panel, User $user): void
{
    actingAs($user);
    Filament::setCurrentPanel($panel);
}

function spacesMembershipRow(Space $space, User $user): ?SpaceMember
{
    return SpaceMember::query()->where('space_id', $space->id)->where('user_id', $user->id)->first();
}

describe('directory', function (): void {
    it('lists the member spaces, spaces to discover, clubs and invitations', function (): void {
        $world = $this->world;
        spacesSignIn('student', $world->requester['a']);

        Livewire::test(StudentSpaces::class)
            ->assertSee(__('spaces.directory.empty.mine.heading'))
            ->set('tab', 'discover')
            ->assertSee($world->open['a']->name)
            ->assertSee($world->request['a']->name)
            ->assertSee(__('spaces.states.pending'))
            ->assertDontSee($world->invite['a']->name)
            ->assertDontSee($world->club['a']->name)
            ->assertDontSee($world->open['b']->name)
            ->set('tab', 'clubs')
            ->assertSee($world->club['a']->name)
            ->assertDontSee($world->open['a']->name);

        spacesSignIn('teacher', $world->invitee['a']);

        Livewire::test(TeacherSpaces::class)
            ->set('tab', 'invitations')
            ->assertSee($world->invite['a']->name)
            ->assertSee(__('spaces.actions.accept'))
            ->assertDontSee($world->open['a']->name);
    });

    it('searches spaces by name and resets unknown tabs', function (): void {
        $world = $this->world;
        spacesSignIn('student', $world->student['a']);

        Livewire::test(StudentSpaces::class)
            ->assertSee($world->open['a']->name)
            ->assertSee($world->club['a']->name)
            ->set('search', 'نادي')
            ->assertSee($world->club['a']->name)
            ->assertDontSee($world->open['a']->name)
            ->set('search', 'لا يوجد')
            ->assertSee(__('spaces.directory.empty.search.heading'))
            ->set('tab', 'unknown')
            ->assertSet('tab', 'mine');
    });

    it('joins, asks to join and withdraws from the cards', function (): void {
        $world = $this->world;
        spacesSignIn('student', $world->outsider['a']);

        Livewire::test(StudentSpaces::class, ['tab' => 'discover'])
            ->call('join', $world->open['a']->uuid)
            ->assertNotified(__('spaces.toasts.joined', ['space' => $world->open['a']->name]))
            ->call('join', $world->request['a']->uuid)
            ->assertNotified(__('spaces.toasts.requested', ['space' => $world->request['a']->name]))
            ->call('cancelRequest', $world->request['a']->uuid)
            ->assertNotified(__('spaces.toasts.request_cancelled'));

        expect(spacesMembershipRow($world->open['a'], $world->outsider['a'])->status)->toBe(SpaceMemberStatus::Active)
            ->and(spacesMembershipRow($world->request['a'], $world->outsider['a']))->toBeNull();
    });

    it('refuses card actions that are not allowed without changing anything', function (): void {
        $world = $this->world;
        spacesSignIn('student', $world->student['a']);

        Livewire::test(StudentSpaces::class)
            ->call('join', $world->open['a']->uuid)
            ->assertNotified(__('community.errors.not_allowed'))
            ->call('cancelRequest', $world->open['a']->uuid)
            ->assertNotified(__('community.errors.not_allowed'));

        expect(spacesMembershipRow($world->open['a'], $world->student['a'])->status)->toBe(SpaceMemberStatus::Active);
    });

    it('answers 404 for spaces of another institution or hidden from the member', function (string $space): void {
        $world = $this->world;
        spacesSignIn('student', $world->outsider['a']);

        Livewire::test(StudentSpaces::class)
            ->call('join', $world->{$space}[$space === 'invite' ? 'a' : 'b']->uuid)
            ->assertNotFound();
    })->with(['open', 'invite']);

    it('accepts and declines invitations from the cards', function (): void {
        $world = $this->world;
        SpaceMember::factory()->invited($world->owner['a'])->create(['space_id' => $world->club['a']->id, 'user_id' => $world->invitee['a']->id]);
        spacesSignIn('teacher', $world->invitee['a']);

        Livewire::test(TeacherSpaces::class, ['tab' => 'invitations'])
            ->call('acceptInvitation', $world->invite['a']->uuid)
            ->assertNotified(__('spaces.toasts.accepted', ['space' => $world->invite['a']->name]))
            ->call('declineInvitation', $world->club['a']->uuid)
            ->assertNotified(__('spaces.toasts.declined'));

        expect(spacesMembershipRow($world->invite['a'], $world->invitee['a'])->status)->toBe(SpaceMemberStatus::Active)
            ->and(spacesMembershipRow($world->club['a'], $world->invitee['a']))->toBeNull();
    });

    it('lets teachers create a space and opens it', function (): void {
        $world = $this->world;
        spacesSignIn('teacher', $world->invitee['a']);

        Livewire::test(TeacherSpaces::class)
            ->callAction('createSpace', data: [
                'name' => 'فضاء التطوع',
                'access' => SpaceAccess::Invite->value,
                'description' => 'نلتقي لتنظيم حملات التطوع.',
            ])
            ->assertHasNoFormErrors();

        $space = Space::query()->where('name', 'فضاء التطوع')->firstOrFail();

        expect($space->kind)->toBe(SpaceKind::Community)
            ->and($space->access)->toBe(SpaceAccess::Invite)
            ->and(spacesMembershipRow($space, $world->invitee['a'])->role)->toBe(SpaceRole::Owner);
    });

    it('validates the space form and hides creation from students', function (): void {
        $world = $this->world;
        spacesSignIn('teacher', $world->owner['a']);

        Livewire::test(TeacherSpaces::class)
            ->callAction('createSpace', data: ['name' => '', 'access' => SpaceAccess::Open->value])
            ->assertHasFormErrors(['name' => 'required']);

        spacesSignIn('student', $world->student['a']);

        Livewire::test(StudentSpaces::class)->assertActionHidden('createSpace');
    });
});

describe('space page', function (): void {
    it('shows the state actions of each viewer', function (): void {
        $world = $this->world;

        spacesSignIn('student', $world->outsider['a']);
        Livewire::test(StudentViewSpace::class, ['space' => $world->open['a']])
            ->assertActionVisible('join')
            ->assertActionHidden('leave')
            ->assertActionHidden('invite');
        Livewire::test(StudentViewSpace::class, ['space' => $world->request['a']])
            ->assertActionVisible('requestToJoin')
            ->assertSee(__('spaces.page.locked.request'));

        spacesSignIn('student', $world->requester['a']);
        Livewire::test(StudentViewSpace::class, ['space' => $world->request['a']])
            ->assertActionVisible('cancelRequest')
            ->assertActionHidden('requestToJoin');

        spacesSignIn('teacher', $world->invitee['a']);
        Livewire::test(TeacherViewSpace::class, ['space' => $world->invite['a']])
            ->assertActionVisible('acceptInvitation')
            ->assertActionVisible('declineInvitation');

        spacesSignIn('student', $world->moderator['a']);
        Livewire::test(StudentViewSpace::class, ['space' => $world->open['a']])
            ->assertActionVisible('leave')
            ->assertActionVisible('invite')
            ->assertActionHidden('editSpace')
            ->assertActionHidden('deleteSpace');

        spacesSignIn('teacher', $world->owner['a']);
        Livewire::test(TeacherViewSpace::class, ['space' => $world->open['a']])
            ->assertActionHidden('leave')
            ->assertActionVisible('editSpace')
            ->assertActionVisible('deleteSpace');
    });

    it('joins and leaves from the header', function (): void {
        $world = $this->world;
        spacesSignIn('student', $world->outsider['a']);

        Livewire::test(StudentViewSpace::class, ['space' => $world->open['a']])
            ->callAction('join')
            ->assertNotified(__('spaces.toasts.joined', ['space' => $world->open['a']->name]))
            ->assertActionVisible('leave')
            ->callAction('leave')
            ->assertNotified(__('spaces.toasts.left', ['space' => $world->open['a']->name]));

        expect(spacesMembershipRow($world->open['a'], $world->outsider['a']))->toBeNull();
    });

    it('sends the member back to the directory after declining an invite-only space', function (): void {
        $world = $this->world;
        spacesSignIn('teacher', $world->invitee['a']);

        Livewire::test(TeacherViewSpace::class, ['space' => $world->invite['a']])
            ->callAction('declineInvitation')
            ->assertRedirect(TeacherSpaces::getUrl(panel: 'teacher'));
    });

    it('shows the about tab with the team and club officers', function (): void {
        $world = $this->world;
        spacesMembershipRow($world->club['a'], $world->student['a'])->update(['club_office' => ClubOffice::Treasurer]);
        spacesSignIn('student', $world->student['a']);

        Livewire::test(StudentViewSpace::class, ['space' => $world->club['a']])
            ->set('tab', 'about')
            ->assertSee($world->owner['a']->display_name)
            ->assertSee($world->moderator['a']->display_name)
            ->assertSee(ClubOffice::Treasurer->getLabel())
            ->assertSee(__('spaces.about.officers'));
    });

    it('shows requests, invitations and bans to coordinators only', function (): void {
        $world = $this->world;

        spacesSignIn('student', $world->moderator['a']);
        Livewire::test(StudentViewSpace::class, ['space' => $world->open['a']])
            ->set('tab', 'members')
            ->assertSee($world->banned['a']->display_name)
            ->assertSee(__('spaces.members.sections.banned', ['count' => 1]));

        spacesSignIn('student', $world->student['a']);
        Livewire::test(StudentViewSpace::class, ['space' => $world->open['a']])
            ->set('tab', 'members')
            ->assertSee($world->moderator['a']->display_name)
            ->assertDontSee($world->banned['a']->display_name)
            ->assertActionHidden(TestAction::make('ban')->arguments(['user' => $world->muted['a']->uuid]));
    });

    it('lets coordinators approve requests, mute, ban and unban from the members tab', function (): void {
        $world = $this->world;
        spacesSignIn('student', $world->moderator['a']);

        Livewire::test(StudentViewSpace::class, ['space' => $world->request['a'], 'tab' => 'members'])
            ->assertSee($world->requester['a']->display_name)
            ->callAction(TestAction::make('approve')->arguments(['user' => $world->requester['a']->uuid]))
            ->assertNotified(__('spaces.toasts.approved'));

        expect(spacesMembershipRow($world->request['a'], $world->requester['a'])->status)->toBe(SpaceMemberStatus::Active);

        Livewire::test(StudentViewSpace::class, ['space' => $world->open['a'], 'tab' => 'members'])
            ->callAction(TestAction::make('mute')->arguments(['user' => $world->student['a']->uuid]), data: ['duration' => '7d'])
            ->assertNotified(__('spaces.toasts.muted'))
            ->callAction(TestAction::make('ban')->arguments(['user' => $world->student['a']->uuid]))
            ->assertNotified(__('spaces.toasts.banned'))
            ->callAction(TestAction::make('unban')->arguments(['user' => $world->banned['a']->uuid]))
            ->assertNotified(__('spaces.toasts.unbanned'));

        expect(spacesMembershipRow($world->open['a'], $world->student['a'])->status)->toBe(SpaceMemberStatus::Banned)
            ->and(spacesMembershipRow($world->open['a'], $world->banned['a']))->toBeNull();
    });

    it('lets the owner change roles and club offices, refusing coordinators', function (): void {
        $world = $this->world;
        spacesSignIn('teacher', $world->owner['a']);

        Livewire::test(TeacherViewSpace::class, ['space' => $world->club['a'], 'tab' => 'members'])
            ->callAction(TestAction::make('changeRole')->arguments(['user' => $world->student['a']->uuid]), data: ['role' => 'moderator'])
            ->assertNotified(__('spaces.toasts.role_changed'))
            ->callAction(TestAction::make('assignOffice')->arguments(['user' => $world->student['a']->uuid]), data: ['office' => 'president'])
            ->assertNotified(__('spaces.toasts.office_assigned'));

        expect(spacesMembershipRow($world->club['a'], $world->student['a']))
            ->role->toBe(SpaceRole::Moderator)
            ->club_office->toBe(ClubOffice::President);

        spacesSignIn('student', $world->moderator['a']);
        Livewire::test(StudentViewSpace::class, ['space' => $world->club['a'], 'tab' => 'members'])
            ->assertActionHidden(TestAction::make('changeRole')->arguments(['user' => $world->student['a']->uuid]))
            ->callAction(TestAction::make('remove')->arguments(['user' => $world->student['a']->uuid]))
            ->assertNotified(__('spaces.errors.protected_member'));

        expect(spacesMembershipRow($world->club['a'], $world->student['a']))->not->toBeNull();
    });

    it('invites members through the invite action', function (): void {
        $world = $this->world;
        spacesSignIn('teacher', $world->owner['a']);

        Livewire::test(TeacherViewSpace::class, ['space' => $world->invite['a']])
            ->callAction('invite', data: ['invitees' => [$world->student['b']->uuid]])
            ->assertHasFormErrors(['invitees.0']);

        Livewire::test(TeacherViewSpace::class, ['space' => $world->invite['a']])
            ->callAction('invite', data: ['invitees' => [$world->outsider['a']->uuid]])
            ->assertNotified(__('spaces.toasts.invited', ['count' => 1]));

        expect(spacesMembershipRow($world->invite['a'], $world->outsider['a'])->status)->toBe(SpaceMemberStatus::Invited)
            ->and(SpaceMember::query()->where('user_id', $world->student['b']->id)->where('space_id', $world->invite['a']->id)->exists())->toBeFalse();
        Notification::assertSentTo($world->outsider['a'], SpaceInvitationReceived::class);
    });

    it('lets the owner edit and delete the space', function (): void {
        $world = $this->world;
        spacesSignIn('teacher', $world->owner['a']);

        Livewire::test(TeacherViewSpace::class, ['space' => $world->open['a']])
            ->callAction('editSpace', data: ['name' => 'فضاء البيئة', 'access' => SpaceAccess::Request->value, 'rules' => 'الاحترام أولًا.'])
            ->assertHasNoFormErrors();

        expect($world->open['a']->fresh())
            ->name->toBe('فضاء البيئة')
            ->access->toBe(SpaceAccess::Request)
            ->rules->toBe('الاحترام أولًا.')
            ->kind->toBe(SpaceKind::Community);

        Livewire::test(TeacherViewSpace::class, ['space' => $world->open['a']])
            ->callAction('deleteSpace')
            ->assertRedirect(TeacherSpaces::getUrl(panel: 'teacher'));

        expect($world->open['a']->fresh()->trashed())->toBeTrue();
    });

    it('never acts on a member of another space or institution', function (): void {
        $world = $this->world;
        spacesSignIn('student', $world->moderator['a']);

        Livewire::test(StudentViewSpace::class, ['space' => $world->open['a'], 'tab' => 'members'])
            ->mountAction(TestAction::make('approve')->arguments(['user' => $world->requester['b']->uuid]))
            ->assertNotFound();

        Livewire::test(StudentViewSpace::class, ['space' => $world->open['a'], 'tab' => 'members'])
            ->mountAction(TestAction::make('approve')->arguments(['user' => $world->requester['a']->uuid]))
            ->assertNotFound();

        expect(spacesMembershipRow($world->request['b'], $world->requester['b'])->status)->toBe(SpaceMemberStatus::Pending);
    });

    it('answers 404 for the spaces of another institution and for banned members', function (): void {
        $world = $this->world;

        actingAs($world->student['a']);
        get(StudentViewSpace::getUrl(['space' => $world->open['b']->uuid], panel: 'student'))->assertNotFound();

        actingAs($world->banned['a']);
        get(StudentViewSpace::getUrl(['space' => $world->open['a']->uuid], panel: 'student'))->assertNotFound();

        actingAs($world->moderator['a']);
        get(StudentViewSpace::getUrl(['space' => $world->open['a']->uuid], panel: 'student').'?tab=members')
            ->assertOk()
            ->assertSee($world->banned['a']->display_name);
    });
});
