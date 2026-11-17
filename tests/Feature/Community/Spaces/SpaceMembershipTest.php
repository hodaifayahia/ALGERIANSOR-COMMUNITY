<?php

use App\Enums\ClubOffice;
use App\Enums\MuteDuration;
use App\Enums\SpaceAccess;
use App\Enums\SpaceKind;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Notifications\Community\MembershipApproved;
use App\Notifications\Community\MembershipRequested;
use App\Notifications\Community\SpaceInvitationReceived;
use App\Support\Community\CommunityException;
use App\Support\Community\SpaceMembership;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;

/*
 * SpaceMembership (Phase 4 contract §6): every membership transition, its refusals, the audit on the space and the
 * institution isolation.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CommunityWorld::create();
    $this->service = app(SpaceMembership::class);
});

function spacesRow(Space $space, User $user): ?SpaceMember
{
    return SpaceMember::query()->where('space_id', $space->id)->where('user_id', $user->id)->first();
}

describe('creating a space', function (): void {
    it('lets a teacher create an ordinary space they own', function (): void {
        $teacher = $this->world->invitee['a'];
        actingAs($teacher);

        $space = $this->service->createSpace($teacher, [
            'kind' => 'club',
            'access' => 'request',
            'name' => '  فضاء البيئة  ',
            'description' => 'نتعاون على حماية الواحة.',
            'rules' => null,
        ]);

        expect($space->kind)->toBe(SpaceKind::Community)
            ->and($space->access)->toBe(SpaceAccess::Request)
            ->and($space->name)->toBe('فضاء البيئة')
            ->and($space->institution_id)->toBe($teacher->institution_id)
            ->and($space->created_by)->toBe($teacher->id)
            ->and(spacesRow($space, $teacher))->role->toBe(SpaceRole::Owner)->status->toBe(SpaceMemberStatus::Active);
    });

    it('refuses students and empty names', function (): void {
        $student = $this->world->student['a'];
        actingAs($student);

        expect(fn () => $this->service->createSpace($student, ['name' => 'فضاء']))->toThrow(AuthorizationException::class);

        $teacher = $this->world->owner['a'];
        actingAs($teacher);

        expect(fn () => $this->service->createSpace($teacher, ['name' => '   ']))->toThrow(ValidationException::class);
    });

    it('lets the admin resource create a club for an owner of the chosen institution', function (): void {
        $world = $this->world;
        actingAs($world->national);

        $club = $this->service->createSpace($world->student['b'], [
            'institution_id' => $world->b->id,
            'kind' => SpaceKind::Club,
            'access' => SpaceAccess::Request,
            'name' => 'نادي القراءة',
        ]);

        expect($club->isClub())->toBeTrue()
            ->and($club->institution_id)->toBe($world->b->id)
            ->and(spacesRow($club, $world->student['b'])->role)->toBe(SpaceRole::Owner);

        expect(fn () => $this->service->createSpace($world->student['a'], [
            'institution_id' => $world->b->id,
            'name' => 'نادي آخر',
        ]))->toThrow(CommunityException::class);
    });
});

describe('joining and leaving', function (): void {
    it('joins an open space at once', function (): void {
        $outsider = $this->world->outsider['a'];
        actingAs($outsider);

        $row = $this->service->join($outsider, $this->world->open['a']);

        expect($row->status)->toBe(SpaceMemberStatus::Active)->and($row->joined_at)->not->toBeNull();
        Notification::assertNothingSent();
    });

    it('asks to join a space on request and notifies its owner and coordinators', function (): void {
        $world = $this->world;
        actingAs($world->outsider['a']);

        $row = $this->service->join($world->outsider['a'], $world->club['a']);

        expect($row->status)->toBe(SpaceMemberStatus::Pending);
        Notification::assertSentTo([$world->owner['a'], $world->moderator['a']], MembershipRequested::class);
        Notification::assertNotSentTo([$world->student['a'], $world->outsider['a']], MembershipRequested::class);
    });

    it('refuses to join invite-only spaces, twice, when banned or from another institution', function (User $user, string $space): void {
        actingAs($user);

        expect(fn () => $this->service->join($user, $this->world->{$space}['a']))->toThrow(AuthorizationException::class);
    })->with([
        'invite only' => [fn () => $this->world->outsider['a'], 'invite'],
        'already a member' => [fn () => $this->world->student['a'], 'open'],
        'banned' => [fn () => $this->world->banned['a'], 'open'],
        'pending' => [fn () => $this->world->requester['a'], 'request'],
        'other institution' => [fn () => $this->world->outsider['b'], 'open'],
    ]);

    it('lets a member leave and a requester withdraw, never the owner', function (): void {
        $world = $this->world;

        actingAs($world->student['a']);
        $this->service->leave($world->student['a'], $world->open['a']);
        expect(spacesRow($world->open['a'], $world->student['a']))->toBeNull();

        actingAs($world->requester['a']);
        $this->service->leave($world->requester['a'], $world->request['a']);
        expect(spacesRow($world->request['a'], $world->requester['a']))->toBeNull();

        actingAs($world->owner['a']);
        expect(fn () => $this->service->leave($world->owner['a'], $world->open['a']))->toThrow(AuthorizationException::class);

        actingAs($world->outsider['a']);
        expect(fn () => $this->service->leave($world->outsider['a'], $world->open['a']))->toThrow(AuthorizationException::class);
    });
});

describe('requests', function (): void {
    it('lets coordinators approve a request and notifies the requester', function (): void {
        $world = $this->world;
        actingAs($world->moderator['a']);

        $row = $this->service->approve($world->moderator['a'], spacesRow($world->request['a'], $world->requester['a']));

        expect($row->fresh()->status)->toBe(SpaceMemberStatus::Active);
        Notification::assertSentTo($world->requester['a'], MembershipApproved::class);
    });

    it('lets coordinators reject a request', function (): void {
        $world = $this->world;
        actingAs($world->owner['a']);

        $this->service->reject($world->owner['a'], spacesRow($world->request['a'], $world->requester['a']));

        expect(spacesRow($world->request['a'], $world->requester['a']))->toBeNull();
        Notification::assertNothingSent();
    });

    it('refuses requests handling by members, other institutions and on rows that are not pending', function (): void {
        $world = $this->world;
        $pending = spacesRow($world->request['a'], $world->requester['a']);

        actingAs($world->student['a']);
        expect(fn () => $this->service->approve($world->student['a'], $pending))->toThrow(AuthorizationException::class);

        actingAs($world->owner['b']);
        expect(fn () => $this->service->reject($world->owner['b'], $pending))->toThrow(AuthorizationException::class);

        actingAs($world->owner['a']);
        expect(fn () => $this->service->approve($world->owner['a'], spacesRow($world->request['a'], $world->student['a'])))
            ->toThrow(CommunityException::class, __('spaces.errors.not_pending'));
    });

    it('lets an institution administrator handle requests', function (): void {
        $world = $this->world;
        actingAs($world->admin['a']);

        $this->service->approve($world->admin['a'], spacesRow($world->club['a'], $world->requester['a']));

        expect(spacesRow($world->club['a'], $world->requester['a'])->status)->toBe(SpaceMemberStatus::Active);
    });
});

describe('invitations', function (): void {
    it('invites participants of the institution and skips everyone else', function (): void {
        $world = $this->world;
        actingAs($world->moderator['a']);

        $count = $this->service->invite($world->moderator['a'], $world->invite['a'], [
            $world->outsider['a'],
            $world->student['a'],
            $world->invitee['a'],
            $world->outsider['b'],
            $world->admin['a'],
            $world->moderator['a'],
        ]);

        expect($count)->toBe(1)
            ->and(spacesRow($world->invite['a'], $world->outsider['a']))
            ->status->toBe(SpaceMemberStatus::Invited)
            ->invited_by->toBe($world->moderator['a']->id);
        Notification::assertSentTo($world->outsider['a'], SpaceInvitationReceived::class);
        Notification::assertNotSentTo([$world->outsider['b'], $world->student['a'], $world->admin['a']], SpaceInvitationReceived::class);
    });

    it('refuses invitations by members who do not manage the space', function (): void {
        $world = $this->world;
        actingAs($world->student['a']);

        expect(fn () => $this->service->invite($world->student['a'], $world->invite['a'], [$world->outsider['a']]))
            ->toThrow(AuthorizationException::class);
    });

    it('throttles invitations', function (): void {
        config(['asr.community.limits.invitations_per_hour' => 1]);
        $world = $this->world;
        actingAs($world->owner['a']);

        $this->service->invite($world->owner['a'], $world->invite['a'], [$world->outsider['a']]);

        expect(fn () => $this->service->invite($world->owner['a'], $world->invite['a'], [$world->requester['a']]))
            ->toThrow(CommunityException::class);
    });

    it('lets the invitee accept or decline, and nobody else', function (): void {
        $world = $this->world;
        actingAs($world->invitee['a']);

        $row = $this->service->acceptInvitation($world->invitee['a'], $world->invite['a']);
        expect($row->status)->toBe(SpaceMemberStatus::Active);

        actingAs($world->owner['a']);
        $this->service->invite($world->owner['a'], $world->invite['a'], [$world->outsider['a']]);

        actingAs($world->outsider['a']);
        $this->service->declineInvitation($world->outsider['a'], $world->invite['a']);
        expect(spacesRow($world->invite['a'], $world->outsider['a']))->toBeNull();

        expect(fn () => $this->service->acceptInvitation($world->outsider['a'], $world->invite['a']))
            ->toThrow(AuthorizationException::class);
    });
});

describe('roles, ownership and offices', function (): void {
    it('lets the owner promote and demote coordinators, audited', function (): void {
        $world = $this->world;
        actingAs($world->owner['a']);
        $row = spacesRow($world->open['a'], $world->student['a']);

        $this->service->changeRole($world->owner['a'], $row, SpaceRole::Moderator);
        expect($row->fresh()->role)->toBe(SpaceRole::Moderator);

        $this->service->changeRole($world->owner['a'], $row->fresh(), SpaceRole::Member);
        expect($row->fresh()->role)->toBe(SpaceRole::Member);

        $entry = Activity::query()->where('event', 'role_changed')->latest('id')->first();
        expect($entry->subject_id)->toBe($world->open['a']->id)
            ->and($entry->causer_id)->toBe($world->owner['a']->id)
            ->and($entry->properties['member_uuid'])->toBe($world->student['a']->uuid);
    });

    it('never changes the owner role and keeps roles away from coordinators', function (): void {
        $world = $this->world;

        actingAs($world->owner['a']);
        expect(fn () => $this->service->changeRole($world->owner['a'], spacesRow($world->open['a'], $world->student['a']), SpaceRole::Owner))
            ->toThrow(CommunityException::class)
            ->and(fn () => $this->service->changeRole($world->owner['a'], spacesRow($world->open['a'], $world->owner['a']), SpaceRole::Member))
            ->toThrow(CommunityException::class);

        actingAs($world->moderator['a']);
        expect(fn () => $this->service->changeRole($world->moderator['a'], spacesRow($world->open['a'], $world->student['a']), SpaceRole::Moderator))
            ->toThrow(AuthorizationException::class);
    });

    it('lets administrators transfer the ownership, the former owner staying as coordinator', function (): void {
        $world = $this->world;
        actingAs($world->admin['a']);

        $this->service->transferOwnership($world->admin['a'], $world->open['a'], $world->outsider['a']);

        expect(spacesRow($world->open['a'], $world->outsider['a']))->role->toBe(SpaceRole::Owner)->status->toBe(SpaceMemberStatus::Active)
            ->and(spacesRow($world->open['a'], $world->owner['a'])->role)->toBe(SpaceRole::Moderator)
            ->and(Activity::query()->where('event', 'ownership_transferred')->where('subject_id', $world->open['a']->id)->exists())->toBeTrue();
    });

    it('refuses ownership transfers by owners and to other institutions', function (): void {
        $world = $this->world;

        actingAs($world->owner['a']);
        expect(fn () => $this->service->transferOwnership($world->owner['a'], $world->open['a'], $world->student['a']))
            ->toThrow(AuthorizationException::class);

        actingAs($world->national);
        expect(fn () => $this->service->transferOwnership($world->national, $world->open['a'], $world->student['b']))
            ->toThrow(CommunityException::class);
    });

    it('gives each club office to a single holder', function (): void {
        $world = $this->world;
        actingAs($world->owner['a']);

        $this->service->assignOffice($world->owner['a'], spacesRow($world->club['a'], $world->student['a']), ClubOffice::President);
        $this->service->assignOffice($world->owner['a'], spacesRow($world->club['a'], $world->moderator['a']), ClubOffice::President);

        expect(spacesRow($world->club['a'], $world->moderator['a'])->club_office)->toBe(ClubOffice::President)
            ->and(spacesRow($world->club['a'], $world->student['a'])->club_office)->toBeNull();

        $this->service->assignOffice($world->owner['a'], spacesRow($world->club['a'], $world->moderator['a']), null);
        expect(spacesRow($world->club['a'], $world->moderator['a'])->club_office)->toBeNull();
    });

    it('refuses offices outside clubs, for pending rows and by coordinators', function (): void {
        $world = $this->world;

        actingAs($world->owner['a']);
        expect(fn () => $this->service->assignOffice($world->owner['a'], spacesRow($world->open['a'], $world->student['a']), ClubOffice::Secretary))
            ->toThrow(CommunityException::class, __('spaces.errors.not_club'))
            ->and(fn () => $this->service->assignOffice($world->owner['a'], spacesRow($world->club['a'], $world->requester['a']), ClubOffice::Secretary))
            ->toThrow(CommunityException::class);

        actingAs($world->moderator['a']);
        expect(fn () => $this->service->assignOffice($world->moderator['a'], spacesRow($world->club['a'], $world->student['a']), ClubOffice::Secretary))
            ->toThrow(AuthorizationException::class);
    });
});

describe('moderating members', function (): void {
    it('mutes and unmutes a member, audited', function (): void {
        $world = $this->world;
        actingAs($world->moderator['a']);
        $row = spacesRow($world->open['a'], $world->student['a']);

        $this->service->mute($world->moderator['a'], $row, MuteDuration::Week);
        expect($row->fresh()->isMuted())->toBeTrue()
            ->and($world->student['a']->can('post', $world->open['a']->fresh()))->toBeFalse()
            ->and(Activity::query()->where('event', 'member_muted')->exists())->toBeTrue();

        $this->service->unmute($world->moderator['a'], $row->fresh());
        expect($row->fresh()->muted_until)->toBeNull();
    });

    it('bans a member (creating the row if needed) who then loses the space, and unbans them', function (): void {
        $world = $this->world;
        actingAs($world->owner['a']);

        $row = $this->service->ban($world->owner['a'], $world->open['a'], $world->outsider['a']);
        expect($row->status)->toBe(SpaceMemberStatus::Banned)
            ->and(Activity::query()->where('event', 'member_banned')->first()->properties['member_uuid'])->toBe($world->outsider['a']->uuid);

        $this->service->ban($world->owner['a'], $world->club['a'], $world->student['a']);
        expect(spacesRow($world->club['a'], $world->student['a'])->status)->toBe(SpaceMemberStatus::Banned);

        actingAs($world->outsider['a']);
        expect($world->outsider['a']->can('view', $world->open['a']))->toBeFalse();

        actingAs($world->owner['a']);
        $this->service->unban($world->owner['a'], spacesRow($world->open['a'], $world->outsider['a']));
        expect(spacesRow($world->open['a'], $world->outsider['a']))->toBeNull()
            ->and(Activity::query()->where('event', 'member_unbanned')->exists())->toBeTrue();
    });

    it('removes members and withdraws invitations', function (): void {
        $world = $this->world;
        actingAs($world->owner['a']);

        $this->service->remove($world->owner['a'], spacesRow($world->open['a'], $world->student['a']));
        $this->service->remove($world->owner['a'], spacesRow($world->invite['a'], $world->invitee['a']));

        expect(spacesRow($world->open['a'], $world->student['a']))->toBeNull()
            ->and(spacesRow($world->invite['a'], $world->invitee['a']))->toBeNull();
    });

    it('protects the owner, coordinators and oneself', function (): void {
        $world = $this->world;

        actingAs($world->moderator['a']);
        expect(fn () => $this->service->mute($world->moderator['a'], spacesRow($world->open['a'], $world->owner['a']), MuteDuration::Day))
            ->toThrow(CommunityException::class, __('spaces.errors.protected_member'))
            ->and(fn () => $this->service->ban($world->moderator['a'], $world->open['a'], $world->moderator['a']))
            ->toThrow(CommunityException::class, __('spaces.errors.self'));

        SpaceMember::query()->create(['space_id' => $world->open['a']->id, 'user_id' => $world->outsider['a']->id, 'role' => SpaceRole::Moderator]);
        expect(fn () => $this->service->remove($world->moderator['a'], spacesRow($world->open['a'], $world->outsider['a'])))
            ->toThrow(CommunityException::class, __('spaces.errors.protected_member'));

        actingAs($world->owner['a']);
        $this->service->remove($world->owner['a'], spacesRow($world->open['a'], $world->outsider['a']));
        expect(spacesRow($world->open['a'], $world->outsider['a']))->toBeNull();
    });

    it('refuses moderation by members and across institutions', function (): void {
        $world = $this->world;

        actingAs($world->student['a']);
        expect(fn () => $this->service->mute($world->student['a'], spacesRow($world->open['a'], $world->muted['a']), MuteDuration::Day))
            ->toThrow(AuthorizationException::class);

        actingAs($world->owner['b']);
        expect(fn () => $this->service->ban($world->owner['b'], $world->open['a'], $world->student['a']))
            ->toThrow(AuthorizationException::class);

        actingAs($world->owner['a']);
        expect(fn () => $this->service->ban($world->owner['a'], $world->open['a'], $world->student['b']))
            ->toThrow(CommunityException::class);
    });

    it('adds members directly, a coordinator role needing the owner', function (): void {
        $world = $this->world;

        actingAs($world->owner['a']);
        $row = $this->service->addMember($world->owner['a'], $world->open['a'], $world->outsider['a'], SpaceRole::Moderator);
        expect($row)->role->toBe(SpaceRole::Moderator)->status->toBe(SpaceMemberStatus::Active);

        $pending = $this->service->addMember($world->owner['a'], $world->request['a'], $world->requester['a']);
        expect($pending->status)->toBe(SpaceMemberStatus::Active);

        expect(fn () => $this->service->addMember($world->owner['a'], $world->open['a'], $world->student['a']))
            ->toThrow(CommunityException::class, __('spaces.errors.already_member'))
            ->and(fn () => $this->service->addMember($world->owner['a'], $world->open['a'], $world->banned['a']))
            ->toThrow(CommunityException::class)
            ->and(fn () => $this->service->addMember($world->owner['a'], $world->open['a'], $world->student['b']))
            ->toThrow(CommunityException::class)
            ->and(fn () => $this->service->addMember($world->owner['a'], $world->open['a'], $world->muted['a'], SpaceRole::Owner))
            ->toThrow(CommunityException::class);

        actingAs($world->moderator['a']);
        expect(fn () => $this->service->addMember($world->moderator['a'], $world->club['a'], $world->outsider['a'], SpaceRole::Moderator))
            ->toThrow(AuthorizationException::class);
    });
});
