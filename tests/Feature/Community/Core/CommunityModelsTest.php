<?php

use App\Enums\ClubOffice;
use App\Enums\FeedTab;
use App\Enums\MuteDuration;
use App\Enums\PostType;
use App\Enums\ReactionType;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\SpaceAccess;
use App\Enums\SpaceKind;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Settings\CommunitySettings;
use App\Support\Community\CommunityAccess;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Community\Support\CommunityWorld;

/*
 * Schema, enums, settings and models of the community (Phase 4 contract §2–§4).
 */

it('creates the community tables', function (): void {
    expect(Schema::hasColumns('spaces', ['uuid', 'institution_id', 'kind', 'access', 'name', 'description', 'rules', 'created_by', 'deleted_at']))->toBeTrue()
        ->and(Schema::hasColumns('space_members', ['space_id', 'user_id', 'role', 'status', 'club_office', 'invited_by', 'muted_until', 'joined_at']))->toBeTrue()
        ->and(Schema::hasColumns('posts', ['uuid', 'institution_id', 'space_id', 'user_id', 'type', 'title', 'body', 'link_url', 'poll_allows_multiple', 'poll_closes_at', 'pinned_at', 'comments_closed_at', 'hidden_at', 'hidden_by', 'edited_at', 'deleted_at']))->toBeTrue()
        ->and(Schema::hasColumns('comments', ['uuid', 'institution_id', 'post_id', 'user_id', 'parent_id', 'body', 'best_answer_at', 'hidden_at', 'hidden_by', 'edited_at', 'deleted_at']))->toBeTrue()
        ->and(Schema::hasColumns('poll_options', ['post_id', 'label', 'position']))->toBeTrue()
        ->and(Schema::hasColumns('poll_votes', ['post_id', 'poll_option_id', 'user_id', 'created_at']))->toBeTrue()
        ->and(Schema::hasColumns('reactions', ['user_id', 'reactable_type', 'reactable_id', 'type']))->toBeTrue()
        ->and(Schema::hasColumns('bookmarks', ['user_id', 'post_id', 'created_at']))->toBeTrue()
        ->and(Schema::hasColumns('content_reports', ['uuid', 'institution_id', 'reportable_type', 'reportable_id', 'user_id', 'reason', 'details', 'status', 'resolved_by', 'resolved_at', 'resolution_note']))->toBeTrue();
});

it('enforces one membership per member, one officer per office and one reaction per item', function (): void {
    $world = CommunityWorld::create();
    $space = $world->club['a'];

    expect(fn () => SpaceMember::factory()->create(['space_id' => $space->id, 'user_id' => $world->student['a']->id]))
        ->toThrow(QueryException::class);

    SpaceMember::query()->where('space_id', $space->id)->where('user_id', $world->student['a']->id)->update(['club_office' => ClubOffice::President->value]);

    expect(fn () => SpaceMember::query()->where('space_id', $space->id)->where('user_id', $world->moderator['a']->id)->update(['club_office' => ClubOffice::President->value]))
        ->toThrow(QueryException::class);

    $post = $world->posts['a']['discussion'];
    DB::table('reactions')->insert(['user_id' => $world->student['a']->id, 'reactable_type' => $post->getMorphClass(), 'reactable_id' => $post->id, 'type' => 'like']);

    expect(fn () => DB::table('reactions')->insert(['user_id' => $world->student['a']->id, 'reactable_type' => $post->getMorphClass(), 'reactable_id' => $post->id, 'type' => 'support']))
        ->toThrow(QueryException::class);
});

it('labels every community enum in every language', function (): void {
    $enums = [SpaceKind::class, SpaceAccess::class, SpaceRole::class, SpaceMemberStatus::class, ClubOffice::class, PostType::class,
        ReactionType::class, ReportReason::class, ReportStatus::class, FeedTab::class, MuteDuration::class];

    foreach (['ar', 'fr', 'en'] as $locale) {
        foreach ($enums as $enum) {
            foreach ($enum::cases() as $case) {
                expect(Lang::has('enums.'.$enum::translationGroup().'.'.$case->value, $locale, false))
                    ->toBeTrue("Missing {$locale} label for {$enum}::{$case->name}.");
            }
        }

        foreach (SpaceAccess::cases() as $access) {
            expect(Lang::has('community.access_help.'.$access->value, $locale, false))->toBeTrue();
        }
    }

    app()->setLocale('ar');

    expect(SpaceRole::Owner->getLabel())->toBe('مسؤول الفضاء')
        ->and(SpaceRole::Moderator->getLabel())->toBe('منسّق')
        ->and(SpaceRole::Moderator->canModerate())->toBeTrue()
        ->and(SpaceRole::Member->canModerate())->toBeFalse()
        ->and(PostType::Discussion->requiresTitle())->toBeFalse()
        ->and(PostType::Poll->allowsAttachments())->toBeFalse()
        ->and(PostType::Resource->requiresBody())->toBeFalse()
        ->and(ReportStatus::Open->isOpen())->toBeTrue()
        ->and(MuteDuration::Week->until()->isFuture())->toBeTrue()
        ->and(ClubOffice::Treasurer->order())->toBe(3);
});

it('seeds the community settings', function (): void {
    $settings = app(CommunitySettings::class);

    expect($settings->auto_hide_threshold)->toBe(3)
        ->and($settings->banned_words_ar)->not->toBeEmpty()->toHaveCount(count(CommunitySettings::defaults()['banned_words_ar']))
        ->and(count($settings->banned_words_ar))->toBeLessThanOrEqual(15)
        ->and(count($settings->banned_words_fr))->toBeLessThanOrEqual(15)
        ->and(CommunitySettings::autoHideThreshold())->toBe(3)
        ->and(config('asr.community.per_page'))->toBe(15)
        ->and(config('asr.community.limits.posts_per_hour'))->toBe(10);
});

it('copies the institution from the parent and keeps threads on two levels', function (): void {
    $world = CommunityWorld::create();

    $post = CurrentInstitution::instance()->runUnrestricted(fn (): Post => Post::factory()->create([
        'space_id' => $world->open['b']->id,
        'user_id' => $world->student['b']->id,
    ]));

    expect($post->institution_id)->toBe($world->b->id);

    [$comment, $reply, $replyToReply] = CurrentInstitution::instance()->runUnrestricted(function () use ($post, $world): array {
        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $world->moderator['b']->id]);
        $reply = Comment::factory()->replyTo($comment)->create(['user_id' => $world->student['b']->id]);
        $replyToReply = Comment::factory()->replyTo($reply)->create(['user_id' => $world->owner['b']->id]);

        return [$comment, $reply, $replyToReply];
    });

    expect($comment->institution_id)->toBe($world->b->id)
        ->and($reply->parent_id)->toBe($comment->id)
        ->and($replyToReply->parent_id)->toBe($comment->id)
        ->and($replyToReply->isReply())->toBeTrue()
        ->and($comment->isReply())->toBeFalse();

    $report = CurrentInstitution::instance()->runUnrestricted(fn (): ContentReport => ContentReport::factory()
        ->against($reply, $world->outsider['b'])
        ->create());

    expect($report->institution_id)->toBe($world->b->id)
        ->and($report->reportable)->toBeInstanceOf(Comment::class);
});

it('keeps the reported target reachable after a soft delete', function (): void {
    $world = CommunityWorld::create();
    $post = $world->posts['a']['discussion'];
    $report = ContentReport::factory()->against($post, $world->outsider['a'])->create();

    $post->delete();

    expect(ContentReport::query()->with('reportable')->findOrFail($report->id)->reportable?->is($post))->toBeTrue();
});

it('scopes community records to the member institution', function (): void {
    $world = CommunityWorld::create();

    CurrentInstitution::instance()->restrictTo($world->a->id);

    expect(Space::query()->pluck('institution_id')->unique()->all())->toBe([$world->a->id])
        ->and(Post::query()->pluck('institution_id')->unique()->all())->toBe([$world->a->id])
        ->and(Comment::query()->pluck('institution_id')->unique()->all())->toBe([$world->a->id])
        ->and(Space::query()->whereKey($world->open['b']->id)->exists())->toBeFalse();
});

it('renders bodies safely and measures them', function (): void {
    $post = new Post(['body' => '<p>'.str_repeat('كلمة ', 450).'</p><script>alert(1)</script><a href="javascript:x()">x</a>']);

    expect($post->safeBody())->not->toContain('<script', 'javascript:')
        ->and($post->readingMinutes())->toBe(3)
        ->and((new Post(['body' => null]))->readingMinutes())->toBe(1)
        ->and(mb_strlen($post->excerpt(30)))->toBeLessThanOrEqual(31);

    $post->body = '<p onclick="x">جديد</p>';

    expect($post->safeBody())->toBe('<p>جديد</p>')
        ->and((new Comment(['body' => '<p>تعليق</p><img src=x>']))->safeBody())->toBe('<p>تعليق</p>');
});

it('answers the state helpers of posts, comments and memberships', function (): void {
    $world = CommunityWorld::create();
    $membership = SpaceMember::query()->where('space_id', $world->open['a']->id)->where('user_id', $world->muted['a']->id)->firstOrFail();
    $owner = SpaceMember::query()->where('space_id', $world->open['a']->id)->where('user_id', $world->owner['a']->id)->firstOrFail();

    expect($membership->isMuted())->toBeTrue()
        ->and($membership->isActive())->toBeTrue()
        ->and($membership->isModerator())->toBeFalse()
        ->and($owner->isOwner())->toBeTrue()
        ->and($owner->isModerator())->toBeTrue()
        ->and($world->posts['a']['hidden']->isHidden())->toBeTrue()
        ->and($world->posts['a']['poll']->pollIsOpen())->toBeTrue()
        ->and($world->posts['a']['poll']->pollOptions()->pluck('label')->all())->toBe(['نعم', 'لا', 'ربما'])
        ->and($world->posts['a']['discussion']->pollIsOpen())->toBeFalse()
        ->and($world->club['a']->isClub())->toBeTrue()
        ->and($world->open['a']->coverUrl())->toBeNull()
        ->and($world->open['a']->creator?->is($world->owner['a']))->toBeTrue()
        ->and(Space::query()->clubs()->forInstitution($world->a)->pluck('id')->all())->toBe([$world->club['a']->id])
        ->and(SpaceMember::query()->banned()->where('space_id', $world->open['a']->id)->pluck('user_id')->all())->toBe([$world->banned['a']->id])
        ->and(Post::query()->visible()->whereKey($world->posts['a']['hidden']->id)->exists())->toBeFalse();
});

it('prunes resolved reports after the retention period only', function (): void {
    $world = CommunityWorld::create();
    $post = $world->posts['a']['discussion'];

    $old = ContentReport::factory()->against($post, $world->outsider['a'])->resolved()->create();
    $old->forceFill(['resolved_at' => now()->subDays(181)])->save();
    $recent = ContentReport::factory()->against($post, $world->moderator['a'])->resolved(ReportStatus::Actioned)->create();
    $open = ContentReport::factory()->against($post, $world->owner['a'])->create();
    $open->forceFill(['created_at' => now()->subDays(400)])->save();

    $this->artisan('model:prune', ['--model' => [ContentReport::class]])->assertSuccessful();

    expect(ContentReport::withoutInstitutionScope()->pluck('id')->sort()->values()->all())->toBe([$recent->id, $open->id]);
});

it('memoises memberships and lists visible spaces like the policy', function (): void {
    $world = CommunityWorld::create();
    $access = app(CommunityAccess::class);
    $spaces = Space::withoutInstitutionScope()->get();

    foreach ([...$world->participantsOf('a'), $world->admin['a'], $world->partner] as $user) {
        $access->forget();
        $visible = Space::withoutInstitutionScope()->whereIn('id', $access->visibleSpaceIdsQuery($user))->pluck('id')->sort()->values()->all();
        $expected = $spaces->filter(fn (Space $space): bool => ! $user->isAdministrator() && $user->can('view', $space))->pluck('id')->sort()->values()->all();

        expect($visible)->toBe($expected);
    }

    $access->forget();
    DB::enableQueryLog();
    $access->preload($world->student['a'], $spaces);
    $access->isActiveMember($world->student['a'], $world->open['a']);
    $access->isModerator($world->student['a'], $world->invite['b']);

    expect(DB::getQueryLog())->toHaveCount(1)
        ->and(Space::withoutInstitutionScope()->whereIn('id', $access->memberSpaceIdsQuery($world->moderator['a']))->count())->toBe(4)
        ->and(Space::withoutInstitutionScope()->whereIn('id', $access->moderatedSpaceIdsQuery($world->owner['a']))->count())->toBe(4)
        ->and(Space::withoutInstitutionScope()->whereIn('id', $access->moderatedSpaceIdsQuery($world->student['a']))->count())->toBe(0);
});

it('lets only active teachers and students with an institution take part', function (): void {
    $world = CommunityWorld::create();
    $access = app(CommunityAccess::class);

    expect($access->canParticipate($world->owner['a']))->toBeTrue()
        ->and($access->canParticipate($world->student['a']))->toBeTrue()
        ->and($access->canParticipate(createStaff()))->toBeTrue()
        ->and($access->canParticipate($world->admin['a']))->toBeFalse()
        ->and($access->canParticipate($world->national))->toBeFalse()
        ->and($access->canParticipate($world->partner))->toBeFalse();

    $world->student['a']->delete();

    expect($access->canParticipate($world->student['a']))->toBeFalse();
});
