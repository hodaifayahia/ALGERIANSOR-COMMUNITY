<?php

use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\ClubOffice;
use App\Enums\FeedTab;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\SpaceMemberStatus;
use App\Filament\Admin\Resources\ContentReports\Pages\ViewContentReport;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\User;
use App\Notifications\Community\BestAnswerChosen;
use App\Notifications\Community\ContentAutoHidden;
use App\Notifications\Community\MembershipApproved;
use App\Notifications\Community\MembershipRequested;
use App\Notifications\Community\MentionedInContent;
use App\Notifications\Community\NewCommentOnPost;
use App\Support\Community\CommentService;
use App\Support\Community\CommunityException;
use App\Support\Community\CommunityUrls;
use App\Support\Community\FeedQuery;
use App\Support\Community\PostService;
use App\Support\Community\ReportService;
use App\Support\Community\SpaceMembership;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Cross-track community journeys (Phase 4 contract §15, integrator): spaces, posts, comments, moderation, admin and
 * notifications working together through their public services and pages.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
});

function journeyNotificationCount(User $user, string $type): int
{
    return $user->notifications()->where('type', $type)->count();
}

function journeyMentionOf(User $user): string
{
    return '<span data-type="mention" data-id="'.$user->uuid.'" data-label="x" data-char="@">@x</span>';
}

it('lets a student join a space, ask with a mention, get a teacher reply and choose it as the best answer', function (): void {
    $world = $this->world;
    $student = $world->outsider['a'];
    $teacher = $world->owner['a'];
    $space = $world->open['a'];

    actingAs($student);
    $membership = app(SpaceMembership::class)->join($student, $space);
    expect($membership->status)->toBe(SpaceMemberStatus::Active);

    $post = app(PostService::class)->create($student, $space, [
        'type' => 'question',
        'title' => 'كيف نبدأ مبادرة تطوعية في الكلية؟',
        'body' => '<p>أستاذنا '.journeyMentionOf($teacher).' نرجو توجيهنا <script>alert(1)</script></p>',
    ]);

    expect($post->body)->toContain($teacher->uuid)
        ->and($post->body)->not->toContain('<script')
        ->and(journeyNotificationCount($teacher, MentionedInContent::class))->toBe(1)
        ->and(app(FeedQuery::class)->feed($teacher, FeedTab::Latest)->pluck('id'))->toContain($post->id);

    actingAs($teacher);
    get(app(CommunityUrls::class)->post($post, $teacher))
        ->assertOk()
        ->assertSeeText('كيف نبدأ مبادرة تطوعية في الكلية؟')
        ->assertDontSee('<script>alert(1)</script>', false);

    $answer = app(CommentService::class)->create($teacher, $post, '<p>ابدؤوا بفريق صغير وهدف واضح.</p>');

    expect(journeyNotificationCount($student, NewCommentOnPost::class))->toBe(1)
        ->and(journeyNotificationCount($teacher, NewCommentOnPost::class))->toBe(0);

    actingAs($student);
    app(CommentService::class)->markBestAnswer($student, $answer);

    expect($answer->fresh()->best_answer_at)->not->toBeNull()
        ->and(journeyNotificationCount($teacher, BestAnswerChosen::class))->toBe(1);

    get(app(CommunityUrls::class)->post($post, $student))->assertOk()->assertSeeText('ابدؤوا بفريق صغير وهدف واضح.');

    $other = $world->outsider['b'];
    actingAs($other);
    get(app(CommunityUrls::class)->post($post, $other))->assertNotFound();
});

it('hides a post after three reports and shows it again once an administrator dismisses them', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    $reader = $world->outsider['a'];
    $url = app(CommunityUrls::class)->post($post, $reader);

    foreach ([$world->outsider['a'], $world->requester['a'], $world->muted['a']] as $reporter) {
        actingAs($reporter);
        app(ReportService::class)->report($reporter, $post, ReportReason::Spam);
    }

    expect($post->fresh()->hidden_at)->not->toBeNull()
        ->and($post->fresh()->hidden_by)->toBeNull()
        ->and(journeyNotificationCount($world->owner['a'], ContentAutoHidden::class))->toBe(1)
        ->and(journeyNotificationCount($world->moderator['a'], ContentAutoHidden::class))->toBe(1);

    actingAs($reader);
    get($url)->assertNotFound();

    actingAs($world->student['a']);
    get(app(CommunityUrls::class)->post($post, $world->student['a']))->assertOk();

    $admin = $world->admin['a'];
    actingAs($admin);
    Filament::setCurrentPanel('admin');
    $reports = fn () => ContentReport::query()->whereMorphedTo('reportable', $post);
    $report = $reports()->firstOrFail();

    Livewire::test(ViewContentReport::class, ['record' => $report->getRouteKey()])
        ->callAction('dismiss', data: ['note' => 'لا مخالفة'])
        ->assertHasNoActionErrors();

    expect($post->fresh()->hidden_at)->toBeNull()
        ->and($reports()->count())->toBe(3)
        ->and($reports()->get()->every(fn (ContentReport $row): bool => $row->status === ReportStatus::Dismissed))->toBeTrue();

    actingAs($reader);
    get($url)->assertOk();
});

it('erases the moderators’ auto-hide notifications with the purged author', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];

    foreach ([$world->outsider['a'], $world->requester['a'], $world->muted['a']] as $reporter) {
        actingAs($reporter);
        app(ReportService::class)->report($reporter, $post, ReportReason::Spam);
    }

    expect(journeyNotificationCount($world->owner['a'], ContentAutoHidden::class))->toBe(1);

    $author = $world->student['a'];
    $author->delete();
    app(PurgeDeletedAccount::class)->handle($author);

    expect(journeyNotificationCount($world->owner['a'], ContentAutoHidden::class))->toBe(0)
        ->and(Post::withTrashed()->withoutGlobalScopes()->whereKey($post->id)->exists())->toBeFalse();
});

it('lets a student request to join a club, the owner approve and name an officer, and the new member post', function (): void {
    $world = $this->world;
    $student = $world->outsider['a'];
    $club = $world->club['a'];
    $membership = app(SpaceMembership::class);

    actingAs($student);
    $request = $membership->join($student, $club);

    expect($request->status)->toBe(SpaceMemberStatus::Pending)
        ->and(journeyNotificationCount($world->owner['a'], MembershipRequested::class))->toBe(1)
        ->and(journeyNotificationCount($world->moderator['a'], MembershipRequested::class))->toBe(1);

    actingAs($student);
    get(app(CommunityUrls::class)->space($club, $student))->assertOk();
    expect(fn () => app(PostService::class)->create($student, $club, ['type' => 'discussion', 'body' => '<p>مرحبا</p>']))
        ->toThrow(CommunityException::class);

    actingAs($world->owner['a']);
    $active = $membership->approve($world->owner['a'], $request);
    $officer = $membership->assignOffice($world->owner['a'], $active, ClubOffice::Secretary);

    expect($active->status)->toBe(SpaceMemberStatus::Active)
        ->and($officer->club_office)->toBe(ClubOffice::Secretary)
        ->and(journeyNotificationCount($student, MembershipApproved::class))->toBe(1);

    actingAs($student);
    $post = app(PostService::class)->create($student, $club, ['type' => 'discussion', 'body' => '<p>شكرًا على القبول</p>']);

    expect($post->space_id)->toBe($club->id)
        ->and(app(FeedQuery::class)->feed($world->moderator['a'], FeedTab::MySpaces)->pluck('id'))->toContain($post->id);
});
