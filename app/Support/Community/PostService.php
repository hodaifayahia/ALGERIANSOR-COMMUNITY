<?php

namespace App\Support\Community;

use App\Enums\PostType;
use App\Models\PollOption;
use App\Models\Post;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Writing posts and the space moderators' tools (Phase 4 contract §6, ADR P4-D, P4-E, P4-I, P4-M). Text goes through
 * CommunityContent whatever the form validated; type rules: reflections by teachers, polls by teachers or the space's
 * owner and moderators, titles for every type but discussions, bodies for discussions, questions and reflections,
 * links for resources only. Attachments are saved by the composer (Filament) on the private disk.
 */
final class PostService
{
    public function __construct(
        private readonly CommunityAccess $access,
        private readonly CommunityContent $content,
        private readonly CommunityRateLimits $rateLimits,
        private readonly MentionNotifier $mentions,
    ) {}

    /**
     * @param  array<string, mixed>  $data  type, title, body, link_url, poll_options, poll_allows_multiple, poll_closes_at
     *
     * @throws CommunityException|ValidationException
     */
    public function create(User $author, Space $space, array $data): Post
    {
        $type = $this->type($data['type'] ?? null);

        $this->assertCanPost($author, $space);
        Gate::forUser($author)->authorize('createIn', [Post::class, $space, $type]);
        $this->rateLimits->hit('posts', $author);

        $attributes = $this->attributes($type, $space, $data);
        $options = $type === PostType::Poll ? $this->pollOptions($data['poll_options'] ?? []) : [];

        $post = DB::transaction(function () use ($author, $space, $type, $attributes, $options): Post {
            $post = Post::query()->create([
                ...$attributes,
                'institution_id' => $space->institution_id,
                'space_id' => $space->getKey(),
                'user_id' => $author->getKey(),
                'type' => $type,
            ]);

            $this->storePollOptions($post, $options);

            return $post;
        });

        $post->setRelation('space', $space);
        $this->mentions->notify($post, $author);

        return $post;
    }

    /**
     * Title, body, link and poll settings; the type never changes. Poll options are locked after the first vote.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws CommunityException|ValidationException
     */
    public function update(User $author, Post $post, array $data): Post
    {
        Gate::forUser($author)->authorize('update', $post);

        $space = $post->space;

        if ($space === null) {
            throw CommunityException::because('not_allowed');
        }

        $attributes = $this->attributes($post->type, $space, $data, $post);
        $hasVotes = DB::table('poll_votes')->where('post_id', $post->getKey())->exists();
        $options = $post->type === PostType::Poll && ! $hasVotes && array_key_exists('poll_options', $data)
            ? $this->pollOptions($data['poll_options'])
            : null;

        if ($hasVotes) {
            unset($attributes['poll_allows_multiple']);
        }

        $previousIds = $this->mentions->mentionedUserIds($post);

        DB::transaction(function () use ($post, $attributes, $options): void {
            $post->fill([...$attributes, 'edited_at' => now()])->save();

            if ($options !== null) {
                $post->pollOptions()->delete();
                $this->storePollOptions($post, $options);
                $post->unsetRelation('pollOptions');
            }
        });

        $this->mentions->notify($post, $author, $previousIds);

        return $post;
    }

    /**
     * Soft delete by the author, the space's moderators or a community administrator.
     */
    public function delete(User $actor, Post $post): void
    {
        Gate::forUser($actor)->authorize('delete', $post);

        $post->delete();
    }

    /**
     * Pins a post on top of its space (at most `pinned_per_space` per space).
     *
     * @throws CommunityException
     */
    public function pin(User $actor, Post $post): void
    {
        Gate::forUser($actor)->authorize('pin', $post);

        if ($post->isPinned()) {
            return;
        }

        if ($post->isHidden()) {
            throw new CommunityException(__('posts.errors.pin_hidden'));
        }

        $limit = max(1, (int) config('asr.community.pinned_per_space', 3));

        DB::transaction(function () use ($post, $limit): void {
            Space::query()->whereKey($post->space_id)->lockForUpdate()->first();

            $pinned = Post::query()
                ->where('space_id', $post->space_id)
                ->whereNotNull('pinned_at')
                ->count();

            if ($pinned >= $limit) {
                throw new CommunityException(__('posts.errors.pin_limit', ['max' => $limit]));
            }

            $post->forceFill(['pinned_at' => now()])->save();
        });
    }

    public function unpin(User $actor, Post $post): void
    {
        Gate::forUser($actor)->authorize('pin', $post);

        $post->forceFill(['pinned_at' => null])->save();
    }

    public function closeComments(User $actor, Post $post): void
    {
        Gate::forUser($actor)->authorize('pin', $post);

        if (! $post->commentsClosed()) {
            $post->forceFill(['comments_closed_at' => now()])->save();
        }
    }

    public function openComments(User $actor, Post $post): void
    {
        Gate::forUser($actor)->authorize('pin', $post);

        $post->forceFill(['comments_closed_at' => null])->save();
    }

    /**
     * Explains the usual refusals before the policy answers a bare 403.
     *
     * @throws CommunityException
     */
    private function assertCanPost(User $author, Space $space): void
    {
        if (! $this->access->canParticipate($author) || (int) $author->institution_id !== (int) $space->institution_id) {
            throw CommunityException::because('not_allowed');
        }

        if ($this->access->isBanned($author, $space)) {
            throw CommunityException::because('banned');
        }

        if (! $this->access->isActiveMember($author, $space)) {
            throw CommunityException::because('not_member');
        }

        if ($this->access->isMuted($author, $space)) {
            throw CommunityException::because('muted');
        }
    }

    /**
     * @throws ValidationException
     */
    private function type(mixed $value): PostType
    {
        $type = $value instanceof PostType ? $value : PostType::tryFrom(is_string($value) ? $value : '');

        if ($type === null) {
            throw ValidationException::withMessages(['type' => __('validation.required', ['attribute' => __('posts.fields.type')])]);
        }

        return $type;
    }

    /**
     * The checked columns of a post of this type.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function attributes(PostType $type, Space $space, array $data, ?Post $current = null): array
    {
        $title = $this->content->checkPlain(
            is_string($data['title'] ?? null) ? $data['title'] : null,
            'title',
            (int) config('asr.community.title_max', 160),
        );

        if ($type->requiresTitle() && $title === null) {
            throw ValidationException::withMessages(['title' => __('validation.required', ['attribute' => __('posts.fields.title')])]);
        }

        $body = null;
        $rawBody = is_string($data['body'] ?? null) ? $data['body'] : '';

        if (trim($rawBody) !== '') {
            $prepared = $this->content->prepare($rawBody, 'body', (int) config('asr.community.post_body_max', 20000), $space);
            $body = trim($prepared->plainText) !== '' ? $prepared->html : null;
        }

        if ($type->requiresBody() && $body === null) {
            throw ValidationException::withMessages(['body' => __('validation.required', ['attribute' => __('posts.fields.body')])]);
        }

        $attributes = [
            'title' => $title,
            'body' => $body,
            'link_url' => $type === PostType::Resource ? $this->linkUrl($data['link_url'] ?? null) : null,
        ];

        if ($type === PostType::Poll) {
            $attributes['poll_allows_multiple'] = (bool) ($data['poll_allows_multiple'] ?? false);
            $attributes['poll_closes_at'] = $this->pollClosesAt($data['poll_closes_at'] ?? null, $current?->poll_closes_at);
        }

        return $attributes;
    }

    /**
     * @throws ValidationException
     */
    private function linkUrl(mixed $value): ?string
    {
        $url = is_string($value) ? trim($value) : '';

        if ($url === '') {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (mb_strlen($url) > 2048 || filter_var($url, FILTER_VALIDATE_URL) === false || ! in_array($scheme, ['http', 'https'], true)) {
            throw ValidationException::withMessages(['link_url' => __('validation.url', ['attribute' => __('posts.fields.link_url')])]);
        }

        return $url;
    }

    /**
     * Trimmed, distinct labels, between `poll_options_min` and `poll_options_max`.
     *
     * @return list<string>
     *
     * @throws ValidationException
     */
    private function pollOptions(mixed $value): array
    {
        $max = (int) config('asr.community.poll_option_max', 200);
        $labels = [];

        foreach (is_array($value) ? $value : [] as $option) {
            $label = is_array($option) ? ($option['label'] ?? null) : $option;
            $label = $this->content->checkPlain(is_string($label) ? $label : null, 'poll_options', $max);

            if ($label !== null && ! in_array(mb_strtolower($label), array_map(mb_strtolower(...), $labels), true)) {
                $labels[] = $label;
            }
        }

        $min = (int) config('asr.community.poll_options_min', 2);
        $limit = (int) config('asr.community.poll_options_max', 10);

        if (count($labels) < $min || count($labels) > $limit) {
            throw ValidationException::withMessages([
                'poll_options' => __('posts.errors.poll_options_count', ['min' => $min, 'max' => $limit]),
            ]);
        }

        return $labels;
    }

    /**
     * Optional deadline, in the future and at most `poll_max_days` away (an unchanged deadline is kept on edit).
     *
     * @throws ValidationException
     */
    private function pollClosesAt(mixed $value, ?DateTimeInterface $current = null): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            $closesAt = $value instanceof DateTimeInterface ? CarbonImmutable::instance($value) : CarbonImmutable::parse((string) $value);
        } catch (Throwable) {
            $closesAt = null;
        }

        if ($closesAt !== null && $current !== null && $closesAt->format('Y-m-d H:i') === CarbonImmutable::instance($current)->format('Y-m-d H:i')) {
            return CarbonImmutable::instance($current);
        }

        $maxDays = (int) config('asr.community.poll_max_days', 90);

        if ($closesAt === null || $closesAt->isPast() || $closesAt->greaterThan(now()->addDays($maxDays))) {
            throw ValidationException::withMessages([
                'poll_closes_at' => __('posts.errors.poll_deadline', ['days' => $maxDays]),
            ]);
        }

        return $closesAt;
    }

    /**
     * @param  list<string>  $labels
     */
    private function storePollOptions(Post $post, array $labels): void
    {
        foreach ($labels as $index => $label) {
            PollOption::query()->create([
                'post_id' => $post->getKey(),
                'label' => $label,
                'position' => $index + 1,
            ]);
        }
    }
}
