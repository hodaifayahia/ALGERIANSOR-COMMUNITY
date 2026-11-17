<?php

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Filament\Student\Pages\Community\Feed as StudentFeed;
use App\Filament\Student\Pages\Community\ViewPost as StudentViewPost;
use App\Filament\Student\Pages\Community\ViewSpace as StudentViewSpace;
use App\Filament\Teacher\Pages\Community\ViewPost as TeacherViewPost;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Inline moderation on the member pages (Phase 4 contract §8.1, §10): report, hide, unhide and remove actions with
 * `['type', 'id']` arguments that are re-resolved and authorised on every call.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CommunityWorld::create();
});

function moderationPageAs(User $user, Post $post, string $panel = 'student'): mixed
{
    Filament::setCurrentPanel($panel);
    actingAs($user);

    return Livewire::test($panel === 'teacher' ? TeacherViewPost::class : StudentViewPost::class, ['post' => $post]);
}

/**
 * @return array{type: string, id: string}
 */
function moderationTarget(string $type, string $uuid): array
{
    return ['type' => $type, 'id' => $uuid];
}

it('lets a member report a post and a comment from the page', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['question'];
    $comment = $world->comments['a']['question'];

    moderationPageAs($world->outsider['a'], $post)
        ->assertActionVisible(TestAction::make('report')->arguments(moderationTarget('post', $post->uuid)))
        ->assertActionHidden(TestAction::make('hideContent')->arguments(moderationTarget('post', $post->uuid)))
        ->assertActionHidden(TestAction::make('removeContent')->arguments(moderationTarget('post', $post->uuid)))
        ->callAction(TestAction::make('report')->arguments(moderationTarget('post', $post->uuid)), data: ['reason' => ReportReason::Misinformation->value, 'details' => 'مصدر غير موثوق'])
        ->assertHasNoActionErrors()
        ->assertNotified(__('moderation.notifications.reported'))
        ->callAction(TestAction::make('report')->arguments(moderationTarget('comment', $comment->uuid)), data: ['reason' => ReportReason::Spam->value])
        ->assertHasNoActionErrors();

    $report = ContentReport::withoutInstitutionScope()->forTarget($post)->sole();

    expect($report->reason)->toBe(ReportReason::Misinformation)
        ->and($report->details)->toBe('مصدر غير موثوق')
        ->and($report->user_id)->toBe($world->outsider['a']->id)
        ->and(ContentReport::withoutInstitutionScope()->forTarget($comment)->count())->toBe(1);
});

it('requires a reason and tells the member when they already reported', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['question'];

    moderationPageAs($world->outsider['a'], $post)
        ->callAction(TestAction::make('report')->arguments(moderationTarget('post', $post->uuid)), data: ['reason' => null])
        ->assertHasActionErrors(['reason' => 'required']);

    moderationPageAs($world->outsider['a'], $post)
        ->callAction(TestAction::make('report')->arguments(moderationTarget('post', $post->uuid)), data: ['reason' => ReportReason::Spam->value])
        ->callAction(TestAction::make('report')->arguments(moderationTarget('post', $post->uuid)), data: ['reason' => ReportReason::Spam->value])
        ->assertNotified(__('community.errors.already_reported'));

    expect(ContentReport::withoutInstitutionScope()->count())->toBe(1);
});

it('never offers reporting one’s own content', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['question'];

    moderationPageAs($world->student['a'], $post)
        ->assertActionHidden(TestAction::make('report')->arguments(moderationTarget('post', $post->uuid)));
});

it('lets the space’s moderators hide, unhide and remove inline', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['question'];
    $comment = $world->comments['a']['question'];

    moderationPageAs($world->owner['a'], $post, 'teacher')
        ->assertActionVisible(TestAction::make('hideContent')->arguments(moderationTarget('comment', $comment->uuid)))
        ->assertActionHidden(TestAction::make('unhideContent')->arguments(moderationTarget('comment', $comment->uuid)))
        ->callAction(TestAction::make('hideContent')->arguments(moderationTarget('comment', $comment->uuid)))
        ->assertNotified(__('moderation.notifications.hidden'));

    expect($comment->fresh()->hidden_by)->toBe($world->owner['a']->id);

    moderationPageAs($world->moderator['a'], $post)
        ->assertActionHidden(TestAction::make('hideContent')->arguments(moderationTarget('comment', $comment->uuid)))
        ->callAction(TestAction::make('unhideContent')->arguments(moderationTarget('comment', $comment->uuid)))
        ->assertNotified(__('moderation.notifications.unhidden'));

    expect($comment->fresh()->hidden_at)->toBeNull();

    moderationPageAs($world->moderator['a'], $post)
        ->callAction(TestAction::make('removeContent')->arguments(moderationTarget('post', $post->uuid)))
        ->assertRedirect(StudentViewSpace::getUrl(['space' => $world->open['a']->uuid], panel: 'student'));

    expect($post->fresh()->trashed())->toBeTrue();
});

it('ignores forged arguments: unknown types, other institutions and invisible items', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['question'];

    $page = moderationPageAs($world->owner['a'], $post, 'teacher');

    foreach ([
        moderationTarget('space', $world->open['a']->uuid),
        moderationTarget('post', $world->posts['b']['discussion']->uuid),
        moderationTarget('comment', $world->comments['b']['question']->uuid),
        moderationTarget('post', 'not-a-uuid'),
    ] as $arguments) {
        $page->assertActionHidden(TestAction::make('hideContent')->arguments($arguments))
            ->assertActionHidden(TestAction::make('report')->arguments($arguments));
    }

    moderationPageAs($world->outsider['a'], $post)
        ->assertActionHidden(TestAction::make('report')->arguments(moderationTarget('post', $world->posts['a']['invite']->uuid)))
        ->assertActionHidden(TestAction::make('report')->arguments(moderationTarget('post', $world->posts['a']['hidden']->uuid)));

    expect($world->posts['b']['discussion']->fresh()->hidden_at)->toBeNull()
        ->and(ContentReport::withoutInstitutionScope()->count())->toBe(0);
});

it('offers the actions on the feed too', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];

    Filament::setCurrentPanel('student');
    actingAs($world->moderator['a']);

    Livewire::test(StudentFeed::class)
        ->callAction(TestAction::make('hideContent')->arguments(moderationTarget('post', $post->uuid)));

    expect($post->fresh()->hidden_by)->toBe($world->moderator['a']->id)
        ->and(ContentReport::withoutInstitutionScope()->open()->count())->toBe(0);
});

it('renders the hidden notice for the author and the moderators, and the moderation menu', function (): void {
    $world = $this->world;
    $hidden = $world->posts['a']['hidden'];

    actingAs($world->student['a']);
    get(StudentViewPost::getUrl(['post' => $hidden->uuid], panel: 'student'))
        ->assertOk()
        ->assertSee(__('moderation.notice.post.author'))
        ->assertDontSee(__('moderation.actions.unhide.label'));

    actingAs($world->owner['a']);
    get(TeacherViewPost::getUrl(['post' => $hidden->uuid], panel: 'teacher'))
        ->assertOk()
        ->assertSee(__('moderation.notice.post.automatic'))
        ->assertSee(__('moderation.actions.unhide.label'));

    actingAs($world->outsider['a']);
    get(StudentViewPost::getUrl(['post' => $world->posts['a']['question']->uuid], panel: 'student'))
        ->assertOk()
        ->assertSee(__('moderation.menu.label'))
        ->assertDontSee(__('moderation.notice.post.author'));
});

it('marks the reports of an item hidden inline as actioned', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['reflection'];

    moderationPageAs($world->outsider['a'], $post)
        ->callAction(TestAction::make('report')->arguments(moderationTarget('post', $post->uuid)), data: ['reason' => ReportReason::Inappropriate->value]);

    moderationPageAs($world->moderator['a'], $post)
        ->callAction(TestAction::make('hideContent')->arguments(moderationTarget('post', $post->uuid)));

    expect(ContentReport::withoutInstitutionScope()->forTarget($post)->sole()->status)->toBe(ReportStatus::Actioned);
});
