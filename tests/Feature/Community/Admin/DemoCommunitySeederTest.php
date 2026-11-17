<?php

use App\Enums\PostType;
use App\Enums\ReportStatus;
use App\Enums\SpaceAccess;
use App\Enums\SpaceKind;
use App\Enums\SpaceMemberStatus;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Institution;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoCommunitySeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/*
 * Arabic demo community (Phase 4 contract §13): composition, consistency (authors are active members, officers are
 * active club members), student@'s states, reports and idempotence; no notification is sent.
 */

it('seeds the demo community once, consistently and without notifications', function (): void {
    Notification::fake();

    $this->seed(DatabaseSeeder::class);

    CurrentInstitution::instance()->runUnrestricted(function (): void {
        $spaces = Space::query()->where('institution_id', Institution::primaryId())->get();
        $communities = $spaces->where('kind', SpaceKind::Community);
        $clubs = $spaces->where('kind', SpaceKind::Club);

        expect($communities)->toHaveCount(4)
            ->and($communities->where('access', SpaceAccess::Open))->toHaveCount(2)
            ->and($communities->where('access', SpaceAccess::Request))->toHaveCount(1)
            ->and($communities->where('access', SpaceAccess::Invite))->toHaveCount(1)
            ->and($clubs)->toHaveCount(2);

        foreach ($clubs as $club) {
            expect(SpaceMember::query()->where('space_id', $club->id)->active()->whereNotNull('club_office')->count())->toBe(3);
        }

        $posts = Post::query()->get();

        expect($posts)->toHaveCount(count(DemoCommunitySeeder::POSTS))
            ->and($posts->pluck('type')->unique()->sortBy('value')->values()->all())
            ->toEqualCanonicalizing(PostType::cases())
            ->and($posts->whereNotNull('pinned_at'))->not->toBeEmpty()
            ->and(Comment::query()->count())->toBeGreaterThanOrEqual(30)
            ->and(Comment::query()->whereNotNull('parent_id')->exists())->toBeTrue()
            ->and(Comment::query()->whereNotNull('best_answer_at')->count())->toBe(1)
            ->and(Reaction::query()->count())->toBeGreaterThan(20)
            ->and(DB::table('poll_votes')->count())->toBeGreaterThan(0);

        foreach ($posts as $post) {
            expect(SpaceMember::query()->active()->where('space_id', $post->space_id)->where('user_id', $post->user_id)->exists())
                ->toBeTrue("The author of post {$post->id} is not an active member of its space.");
        }

        $teacher = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['teacher'])->sole();
        $student = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->sole();

        expect($posts->where('type', PostType::Reflection)->where('user_id', $teacher->id))->not->toBeEmpty()
            ->and(DB::table('bookmarks')->where('user_id', $student->id)->count())->toBe(3)
            ->and(SpaceMember::query()->where('user_id', $student->id)->where('status', SpaceMemberStatus::Pending->value)->count())->toBe(1)
            ->and(SpaceMember::query()->where('user_id', $student->id)->where('status', SpaceMemberStatus::Invited->value)->count())->toBe(1);

        $hidden = $posts->whereNotNull('hidden_at')->sole();

        expect($hidden->hidden_by)->toBeNull()
            ->and(ContentReport::query()->forTarget($hidden)->open()->count())->toBe(3)
            ->and(ContentReport::query()->where('status', ReportStatus::Open->value)->count())->toBe(4);
    });

    Notification::assertNothingSent();

    $this->seed(DemoCommunitySeeder::class);

    CurrentInstitution::instance()->runUnrestricted(function (): void {
        expect(Space::query()->count())->toBe(count(DemoCommunitySeeder::SPACES))
            ->and(Post::query()->count())->toBe(count(DemoCommunitySeeder::POSTS));
    });
});
