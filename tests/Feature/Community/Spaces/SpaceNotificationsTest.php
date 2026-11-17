<?php

use App\Filament\Student\Pages\Community\ViewSpace as StudentViewSpace;
use App\Filament\Teacher\Pages\Community\ViewSpace as TeacherViewSpace;
use App\Models\SpaceMember;
use App\Models\User;
use App\Notifications\Community\MembershipApproved;
use App\Notifications\Community\MembershipRequested;
use App\Notifications\Community\SpaceInvitationReceived;
use App\Support\Community\SpaceMembership;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;

/*
 * Membership notifications (Phase 4 contract §9): database payloads in the Filament format, the actor's UUID for
 * the account purge, escaped names, links to the recipient's panel and the re-check when the job runs.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
    $this->service = app(SpaceMembership::class);
});

function spacesDatabaseNotifications(User $user, string $type): Collection
{
    return DatabaseNotification::query()
        ->where('notifiable_id', $user->id)
        ->where('notifiable_type', $user->getMorphClass())
        ->where('type', $type)
        ->get();
}

it('stores the join request for the owner and the coordinators, with the requester UUID and a link', function (): void {
    $world = $this->world;
    $world->outsider['a']->forceFill(['name' => '<b>Ali</b>', 'name_ar' => '<b>علي</b>'])->save();
    actingAs($world->outsider['a']);

    $this->service->join($world->outsider['a'], $world->club['a']);

    $stored = spacesDatabaseNotifications($world->owner['a'], MembershipRequested::class);
    expect($stored)->toHaveCount(1)
        ->and(spacesDatabaseNotifications($world->moderator['a'], MembershipRequested::class))->toHaveCount(1)
        ->and(spacesDatabaseNotifications($world->student['a'], MembershipRequested::class))->toHaveCount(0);

    $data = $stored->first()->data;
    expect($data['format'])->toBe('filament')
        ->and($data['viewData']['actor_uuid'])->toBe($world->outsider['a']->uuid)
        ->and($data['viewData']['target_uuid'])->toBe($world->club['a']->uuid)
        ->and($data['title'])->not->toContain('<b>')
        ->and($data['actions'][0]['url'])->toBe(TeacherViewSpace::getUrl(['space' => $world->club['a']->uuid], panel: 'teacher').'?tab=members');
});

it('drops the join request notification once the request is withdrawn', function (): void {
    $world = $this->world;
    actingAs($world->outsider['a']);
    $row = $this->service->join($world->outsider['a'], $world->club['a']);
    $notification = new MembershipRequested($row, $world->club['a'], $world->outsider['a']);

    expect($notification->shouldSend($world->owner['a'], 'database'))->toBeTrue()
        ->and($notification->shouldSend($world->outsider['a'], 'database'))->toBeFalse()
        ->and($notification->shouldSend($world->student['a'], 'database'))->toBeFalse();

    $this->service->leave($world->outsider['a'], $world->club['a']);

    expect($notification->shouldSend($world->owner['a'], 'database'))->toBeFalse();
});

it('tells the requester their request was approved, in their language', function (): void {
    $world = $this->world;
    $world->requester['a']->forceFill(['locale' => 'fr'])->save();
    actingAs($world->owner['a']);

    $this->service->approve($world->owner['a'], SpaceMember::query()
        ->where('space_id', $world->request['a']->id)
        ->where('user_id', $world->requester['a']->id)
        ->firstOrFail());

    $stored = spacesDatabaseNotifications($world->requester['a'], MembershipApproved::class);
    expect($stored)->toHaveCount(1)
        ->and($stored->first()->data['title'])->toBe(__('spaces.notifications.approved.title', ['space' => e($world->request['a']->name)], 'fr'))
        ->and($stored->first()->data['viewData']['actor_uuid'])->toBe($world->owner['a']->uuid)
        ->and($stored->first()->data['actions'][0]['url'])->toBe(StudentViewSpace::getUrl(['space' => $world->request['a']->uuid], panel: 'student'));
});

it('invites with a notification that disappears once the invitation is answered', function (): void {
    $world = $this->world;
    actingAs($world->owner['a']);

    $this->service->invite($world->owner['a'], $world->invite['a'], [$world->outsider['a']]);

    expect(spacesDatabaseNotifications($world->outsider['a'], SpaceInvitationReceived::class))->toHaveCount(1);

    $notification = new SpaceInvitationReceived($world->invite['a'], $world->owner['a']);
    expect($notification->shouldSend($world->outsider['a'], 'database'))->toBeTrue()
        ->and($notification->shouldSend($world->student['a'], 'database'))->toBeFalse()
        ->and($notification->shouldSend($world->outsider['b'], 'database'))->toBeFalse();

    actingAs($world->outsider['a']);
    $this->service->declineInvitation($world->outsider['a'], $world->invite['a']);

    expect($notification->shouldSend($world->outsider['a'], 'database'))->toBeFalse();
});

it('approves without a notification when the member can no longer see the space', function (): void {
    $world = $this->world;
    $notification = new MembershipApproved($world->open['a'], $world->owner['a']);

    expect($notification->shouldSend($world->student['a'], 'database'))->toBeTrue()
        ->and($notification->shouldSend($world->banned['a'], 'database'))->toBeFalse()
        ->and($notification->shouldSend($world->owner['a'], 'database'))->toBeFalse()
        ->and($notification->shouldSend($world->student['b'], 'database'))->toBeFalse();
});
