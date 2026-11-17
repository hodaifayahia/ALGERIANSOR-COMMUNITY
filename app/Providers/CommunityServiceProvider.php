<?php

namespace App\Providers;

use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\PollOption;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Policies\CommentPolicy;
use App\Policies\ContentReportPolicy;
use App\Policies\PollOptionPolicy;
use App\Policies\PostPolicy;
use App\Policies\ReactionPolicy;
use App\Policies\SpaceMemberPolicy;
use App\Policies\SpacePolicy;
use App\Support\Community\CommunityAccess;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Wiring of the community module (Phase 4 contract §5, §8.2): the scoped CommunityAccess (memberships memoised per
 * request or job), the policies and the `community-files` limiter of the attachment download route.
 */
class CommunityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CommunityAccess::class);
    }

    public function boot(): void
    {
        Gate::policy(Space::class, SpacePolicy::class);
        Gate::policy(SpaceMember::class, SpaceMemberPolicy::class);
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(Comment::class, CommentPolicy::class);
        Gate::policy(ContentReport::class, ContentReportPolicy::class);
        Gate::policy(Reaction::class, ReactionPolicy::class);
        Gate::policy(PollOption::class, PollOptionPolicy::class);

        RateLimiter::for('community-files', fn (Request $request): Limit => Limit::perMinute(
            max(1, (int) config('asr.community.limits.downloads_per_minute', 60)),
        )->by('community-files|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }
}
