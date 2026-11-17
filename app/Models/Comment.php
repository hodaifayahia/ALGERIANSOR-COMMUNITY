<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use App\Support\Community\ContentSanitizer;
use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A comment on a post, on two levels (Phase 4 contract §4): a reply to a reply is attached to its top-level comment.
 * Its institution is its post's. The body is rich text sanitised on write and again on output (safeBody()).
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property int $post_id
 * @property int $user_id
 * @property int|null $parent_id
 * @property string $body
 * @property Carbon|null $best_answer_at
 * @property Carbon|null $hidden_at
 * @property int|null $hidden_by
 * @property Carbon|null $edited_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Post|null $post
 * @property-read User|null $author
 * @property-read Comment|null $parent
 * @property-read Collection<int, Comment> $replies
 * @property-read Collection<int, Reaction> $reactions
 * @property-read Collection<int, ContentReport> $reports
 * @property-read User|null $hider
 */
#[Fillable(['institution_id', 'post_id', 'user_id', 'parent_id', 'body', 'best_answer_at', 'hidden_at', 'hidden_by', 'edited_at'])]
class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, SoftDeletes;

    /**
     * Memoised safeBody(): [raw body hash, sanitised html].
     *
     * @var array{0: string, 1: string}|null
     */
    private ?array $safeBodyCache = null;

    protected static function booted(): void
    {
        static::creating(function (Comment $comment): void {
            if ($comment->parent_id !== null) {
                $grandParentId = static::withoutInstitutionScope()->withTrashed()->whereKey($comment->parent_id)->value('parent_id');

                if ($grandParentId !== null) {
                    $comment->parent_id = (int) $grandParentId;
                }
            }

            if ($comment->getAttribute('institution_id') === null && $comment->post_id !== null) {
                $institutionId = Post::withoutInstitutionScope()->withTrashed()->whereKey($comment->post_id)->value('institution_id');

                if ($institutionId !== null) {
                    $comment->setAttribute('institution_id', (int) $institutionId);
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'post_id' => 'integer',
            'user_id' => 'integer',
            'parent_id' => 'integer',
            'best_answer_at' => 'datetime',
            'hidden_at' => 'datetime',
            'hidden_by' => 'integer',
            'edited_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * The author; null once their account is soft-deleted.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Comment, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    /**
     * @return MorphMany<Reaction, $this>
     */
    public function reactions(): MorphMany
    {
        return $this->morphMany(Reaction::class, 'reactable');
    }

    /**
     * @return MorphMany<ContentReport, $this>
     */
    public function reports(): MorphMany
    {
        return $this->morphMany(ContentReport::class, 'reportable');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function hider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @param  Builder<Comment>  $query
     */
    #[Scope]
    protected function topLevel(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('parent_id'));
    }

    /**
     * Comments that are not hidden.
     *
     * @param  Builder<Comment>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('hidden_at'));
    }

    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    public function isBestAnswer(): bool
    {
        return $this->best_answer_at !== null;
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    public function excerpt(int $limit = 140): string
    {
        return app(ContentSanitizer::class)->excerpt($this->body, $limit);
    }

    /**
     * The body re-sanitised for output (render only as `{!! $comment->safeBody() !!}`), memoised per body.
     */
    public function safeBody(): string
    {
        $body = (string) $this->body;
        $hash = hash('xxh128', $body);

        if ($this->safeBodyCache === null || $this->safeBodyCache[0] !== $hash) {
            $this->safeBodyCache = [$hash, app(ContentSanitizer::class)->sanitize($body)];
        }

        return $this->safeBodyCache[1];
    }
}
