<?php

use App\Enums\ClubOffice;
use App\Enums\MuteDuration;
use App\Enums\ReportStatus;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Filament\Admin\Resources\Spaces\Pages\EditSpace;
use App\Filament\Admin\Resources\Spaces\RelationManagers\MembersRelationManager;
use App\Filament\Admin\Resources\Spaces\RelationManagers\PostsRelationManager;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Feature\Community\Support\CommunityWorld;

/*
 * Members and posts relation managers of the spaces resource (Phase 4 contract §8.3): every write goes through
 * SpaceMembership / ModerationService; the owner is protected; hidden and removed posts stay reachable.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
    $this->actingAs($this->world->admin['a']);
});

function membersOf(Space $space): Testable
{
    return Livewire::test(MembersRelationManager::class, ['ownerRecord' => $space, 'pageClass' => EditSpace::class]);
}

function postsOf(Space $space): Testable
{
    return Livewire::test(PostsRelationManager::class, ['ownerRecord' => $space, 'pageClass' => EditSpace::class]);
}

function rowOf(Space $space, User $user): ?SpaceMember
{
    return SpaceMember::query()->where('space_id', $space->id)->where('user_id', $user->id)->first();
}

describe('members', function (): void {
    it('lists every membership row, requests, invitations and bans included', function (): void {
        $world = $this->world;

        membersOf($world->open['a'])
            ->assertOk()
            ->assertCanSeeTableRecords([
                rowOf($world->open['a'], $world->owner['a']),
                rowOf($world->open['a'], $world->muted['a']),
                rowOf($world->open['a'], $world->banned['a']),
            ])
            ->assertTableColumnHidden('club_office');

        membersOf($world->request['a'])
            ->assertCanSeeTableRecords([rowOf($world->request['a'], $world->requester['a'])]);
    });

    it('adds a participant of the institution with a role', function (): void {
        $world = $this->world;

        membersOf($world->open['a'])
            ->callAction(TestAction::make('addMember')->table(), data: [
                'user_id' => $world->outsider['a']->id,
                'role' => SpaceRole::Moderator->value,
            ])
            ->assertHasNoFormErrors()
            ->assertNotified(__('community-admin.members.notifications.added'));

        expect(rowOf($world->open['a'], $world->outsider['a']))
            ->status->toBe(SpaceMemberStatus::Active)
            ->role->toBe(SpaceRole::Moderator);
    });

    it('refuses to add a member of another institution', function (): void {
        $world = $this->world;

        membersOf($world->open['a'])
            ->callAction(TestAction::make('addMember')->table(), data: ['user_id' => $world->student['b']->id, 'role' => SpaceRole::Member->value])
            ->assertHasFormErrors(['user_id']);

        expect(rowOf($world->open['a'], $world->student['b']))->toBeNull();
    });

    it('changes a role and assigns a club office', function (): void {
        $world = $this->world;
        $row = rowOf($world->club['a'], $world->student['a']);

        membersOf($world->club['a'])
            ->assertTableColumnVisible('club_office')
            ->callAction(TestAction::make('changeRole')->table($row), data: ['role' => SpaceRole::Moderator->value])
            ->assertNotified(__('community-admin.members.notifications.role_changed'))
            ->callAction(TestAction::make('assignOffice')->table($row), data: ['club_office' => ClubOffice::Treasurer->value])
            ->assertNotified(__('community-admin.members.notifications.office_assigned'));

        expect($row->refresh())
            ->role->toBe(SpaceRole::Moderator)
            ->club_office->toBe(ClubOffice::Treasurer);
    });

    it('mutes and unmutes a member', function (): void {
        $row = rowOf($this->world->open['a'], $this->world->student['a']);

        membersOf($this->world->open['a'])
            ->callAction(TestAction::make('mute')->table($row), data: ['duration' => MuteDuration::Week->value]);

        expect($row->refresh()->isMuted())->toBeTrue();

        membersOf($this->world->open['a'])
            ->callAction(TestAction::make('unmute')->table($row));

        expect($row->refresh()->isMuted())->toBeFalse();
    });

    it('bans and unbans a member', function (): void {
        $world = $this->world;
        $row = rowOf($world->open['a'], $world->student['a']);

        membersOf($world->open['a'])
            ->callAction(TestAction::make('ban')->table($row))
            ->assertNotified(__('community-admin.members.notifications.banned'));

        expect($row->refresh()->status)->toBe(SpaceMemberStatus::Banned);

        membersOf($world->open['a'])
            ->callAction(TestAction::make('unban')->table($row));

        expect(rowOf($world->open['a'], $world->student['a']))->toBeNull();
    });

    it('removes a member', function (): void {
        $row = rowOf($this->world->open['a'], $this->world->moderator['a']);

        membersOf($this->world->open['a'])
            ->callAction(TestAction::make('remove')->table($row))
            ->assertNotified(__('community-admin.members.notifications.removed'));

        expect(SpaceMember::query()->whereKey($row->id)->exists())->toBeFalse();
    });

    it('protects the owner from the member actions', function (): void {
        $owner = rowOf($this->world->open['a'], $this->world->owner['a']);

        membersOf($this->world->open['a'])
            ->assertActionHidden(TestAction::make('changeRole')->table($owner))
            ->assertActionHidden(TestAction::make('mute')->table($owner))
            ->assertActionHidden(TestAction::make('ban')->table($owner))
            ->assertActionHidden(TestAction::make('remove')->table($owner));
    });

    it('offers no member action to an administrator of another institution', function (): void {
        $this->actingAs($this->world->admin['b']);
        $row = rowOf($this->world->open['a'], $this->world->student['a']);

        membersOf($this->world->open['a'])
            ->assertActionHidden(TestAction::make('mute')->table($row))
            ->assertActionHidden(TestAction::make('ban')->table($row))
            ->assertActionHidden(TestAction::make('remove')->table($row));

        expect($row->refresh()->status)->toBe(SpaceMemberStatus::Active);
    });
});

describe('posts', function (): void {
    it('lists the posts of the space, hidden and removed ones included', function (): void {
        $world = $this->world;
        $removed = $world->posts['a']['discussion'];
        $removed->delete();

        postsOf($world->open['a'])
            ->assertOk()
            ->assertCanSeeTableRecords([$world->posts['a']['question'], $world->posts['a']['hidden'], $removed])
            ->assertCanNotSeeTableRecords([$world->posts['a']['invite'], $world->posts['b']['question']])
            ->filterTable('hidden_at', true)
            ->assertCanSeeTableRecords([$world->posts['a']['hidden']])
            ->assertCanNotSeeTableRecords([$world->posts['a']['question']]);
    });

    it('shows the sanitised content of a post', function (): void {
        $post = $this->world->posts['a']['discussion'];
        $post->forceFill(['body' => '<p>نص المنشور</p><script>alert(1)</script>'])->save();

        postsOf($this->world->open['a'])
            ->mountAction(TestAction::make('viewContent')->table($post))
            ->assertSee('نص المنشور')
            ->assertDontSee('<script>alert(1)</script>', false);
    });

    it('hides and shows a post again through the moderation service', function (): void {
        $post = $this->world->posts['a']['question'];
        $report = ContentReport::factory()->against($post, $this->world->outsider['a'])->create();

        postsOf($this->world->open['a'])
            ->callAction(TestAction::make('hide')->table($post), data: ['note' => 'مخالف للقواعد'])
            ->assertNotified(__('community-admin.posts.notifications.hidden'));

        expect($post->refresh())
            ->isHidden()->toBeTrue()
            ->hidden_by->toBe($this->world->admin['a']->id)
            ->and($report->refresh()->status)->toBe(ReportStatus::Actioned);

        postsOf($this->world->open['a'])
            ->callAction(TestAction::make('unhide')->table($post));

        expect($post->refresh()->isHidden())->toBeFalse();
    });

    it('removes and restores a post', function (): void {
        $post = $this->world->posts['a']['reflection'];

        postsOf($this->world->open['a'])
            ->callAction(TestAction::make('remove')->table($post), data: ['note' => null])
            ->assertNotified(__('community-admin.posts.notifications.removed'));

        $this->assertSoftDeleted($post);

        postsOf($this->world->open['a'])
            ->callAction(TestAction::make('restore')->table($post));

        expect(Post::query()->whereKey($post->id)->exists())->toBeTrue();
    });

    it('never resolves a post of another institution', function (): void {
        $this->actingAs($this->world->admin['b']);

        postsOf($this->world->open['a'])
            ->assertCanNotSeeTableRecords([$this->world->posts['a']['question'], $this->world->posts['a']['hidden']]);
    });
});
