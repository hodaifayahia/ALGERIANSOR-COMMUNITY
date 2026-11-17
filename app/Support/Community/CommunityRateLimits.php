<?php

namespace App\Support\Community;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;

/**
 * Per-member throttling of community writes (Phase 4 contract §6): `community:{bucket}:{user id}` with the limits of
 * `asr.community.limits`. Downloads use the `community-files` route limiter instead.
 */
final class CommunityRateLimits
{
    /**
     * Bucket => [limit key in `asr.community.limits`, decay in seconds].
     *
     * @var array<string, array{0: string, 1: int}>
     */
    public const array BUCKETS = [
        'posts' => ['posts_per_hour', 3600],
        'comments' => ['comments_per_hour', 3600],
        'reports' => ['reports_per_hour', 3600],
        'reactions' => ['reactions_per_minute', 60],
        'invitations' => ['invitations_per_hour', 3600],
    ];

    /**
     * Counts one attempt, or refuses with `community.errors.rate_limited` once the limit is reached.
     *
     * @throws CommunityException
     */
    public function hit(string $bucket, User $user): void
    {
        if (! isset(self::BUCKETS[$bucket])) {
            throw new InvalidArgumentException("Unknown community rate limit bucket [{$bucket}].");
        }

        [$limitKey, $decay] = self::BUCKETS[$bucket];
        $limit = max(1, (int) config('asr.community.limits.'.$limitKey, 60));
        $key = 'community:'.$bucket.':'.$user->getKey();

        if (! RateLimiter::attempt($key, $limit, static fn (): bool => true, $decay)) {
            throw CommunityException::because('rate_limited', [
                'seconds' => RateLimiter::availableIn($key),
            ]);
        }
    }
}
