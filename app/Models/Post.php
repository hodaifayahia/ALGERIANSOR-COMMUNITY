<?php

namespace App\Models;

use App\Enums\PostType;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use App\Support\Community\ContentSanitizer;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A post in a space (Phase 4 contract §4): discussion, question, reflection, resource or poll. The body is rich text
 * sanitised on write (CommunityContent) and again on output (safeBody()). Its institution is its space's.
 * Attachments live on the private `local` disk and are served by the authorised download route (ADR P4-L).
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property int $space_id
 * @property int $user_id
 * @property PostType $type
 * @property string|null $title
 * @property string|null $body
 * @property string|null $link_url
 * @property bool $poll_allows_multiple
 * @property Carbon|null $poll_closes_at
 * @property Carbon|null $pinned_at
 * @property Carbon|null $comments_closed_at
 * @property Carbon|null $hidden_at
 * @property int|null $hidden_by
 * @property Carbon|null $edited_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Space|null $space
 * @property-read User|null $author
 * @property-read Collection<int, Comment> $comments
 * @property-read Comment|null $bestAnswer
 * @property-read Collection<int, PollOption> $pollOptions
 * @property-read Collection<int, Reaction> $reactions
 * @property-read Collection<int, User> $bookmarkers
 * @property-read Collection<int, ContentReport> $reports
 * @property-read User|null $hider
 */
#[Fillable([
    'institution_id',
    'space_id',
    'user_id',
    'type',
    'title',
    'body',
    'link_url',
    'poll_allows_multiple',
    'poll_closes_at',
    'pinned_at',
    'comments_closed_at',
    'hidden_at',
    'hidden_by',
    'edited_at',
])]
class Post extends Model implements HasMedia
{
    /** @use HasFactory<PostFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, InteractsWithMedia, SoftDeletes;

    public const string ATTACHMENTS_COLLECTION = 'attachments';

    /**
     * MIME types of the attachment extensions of `asr.community.attachment_mimes`.
     *
     * @var array<string, list<string>>
     */
    private const array MIME_TYPES_BY_EXTENSION = [
        'pdf' => ['application/pdf'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'odt' => ['application/vnd.oasis.opendocument.text'],
        'jpeg' => ['image/jpeg'],
        'jpg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];

    /**
     * Memoised safeBody(): [raw body hash, sanitised html].
     *
     * @var array{0: string, 1: string}|null
     */
    private ?array $safeBodyCache = null;

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'poll_allows_multiple' => false,
    ];

    protected static function booted(): void
    {
        static::creating(function (Post $post): void {
            if ($post->getAttribute('institution_id') === null && $post->space_id !== null) {
                $institutionId = Space::withoutInstitutionScope()->withTrashed()->whereKey($post->space_id)->value('institution_id');

                if ($institutionId !== null) {
                    $post->setAttribute('institution_id', (int) $institutionId);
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
            'space_id' => 'integer',
            'user_id' => 'integer',
            'type' => PostType::class,
            'poll_allows_multiple' => 'boolean',
            'poll_closes_at' => 'datetime',
            'pinned_at' => 'datetime',
            'comments_closed_at' => 'datetime',
            'hidden_at' => 'datetime',
            'hidden_by' => 'integer',
            'edited_at' => 'datetime',
        ];
    }

    /**
     * The attachment MIME types accepted (from the configured extensions).
     *
     * @return list<string>
     */
    public static function attachmentMimeTypes(): array
    {
        $mimes = [];

        foreach ((array) config('asr.community.attachment_mimes', []) as $extension) {
            foreach (self::MIME_TYPES_BY_EXTENSION[strtolower((string) $extension)] ?? [] as $mime) {
                $mimes[] = $mime;
            }
        }

        return array_values(array_unique($mimes));
    }

    /**
     * @return BelongsTo<Space, $this>
     */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    /**
     * The author; null once their account is soft-deleted (their posts then answer 404, ADR P4-N).
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function topLevelComments(): HasMany
    {
        return $this->hasMany(Comment::class)->whereNull('parent_id');
    }

    /**
     * The best answer of a question (ADR P4-J): at most one comment with `best_answer_at`.
     *
     * @return HasOne<Comment, $this>
     */
    public function bestAnswer(): HasOne
    {
        return $this->hasOne(Comment::class)->whereNotNull('best_answer_at');
    }

    /**
     * @return HasMany<PollOption, $this>
     */
    public function pollOptions(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return MorphMany<Reaction, $this>
     */
    public function reactions(): MorphMany
    {
        return $this->morphMany(Reaction::class, 'reactable');
    }

    /**
     * Members who saved the post (`bookmarks`, created_at only).
     *
     * @return BelongsToMany<User, $this>
     */
    public function bookmarkers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bookmarks')->withTimestamps(updatedAt: false);
    }

    /**
     * @return MorphMany<ContentReport, $this>
     */
    public function reports(): MorphMany
    {
        return $this->morphMany(ContentReport::class, 'reportable');
    }

    /**
     * The moderator or administrator who hid the post (null for an automatic hide).
     *
     * @return BelongsTo<User, $this>
     */
    public function hider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * Posts that are not hidden.
     *
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('hidden_at'));
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    public function isPinned(): bool
    {
        return $this->pinned_at !== null;
    }

    public function commentsClosed(): bool
    {
        return $this->comments_closed_at !== null;
    }

    /**
     * A poll accepts votes until its deadline (none = open).
     */
    public function pollIsOpen(): bool
    {
        return $this->type === PostType::Poll
            && ($this->poll_closes_at === null || $this->poll_closes_at->isFuture());
    }

    /**
     * Reading time in minutes: 200 words a minute, at least 1.
     */
    public function readingMinutes(): int
    {
        $text = app(ContentSanitizer::class)->toPlainText((string) $this->body);
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return max(1, (int) ceil(count($words) / 200));
    }

    public function excerpt(int $limit = 140): string
    {
        $excerpt = app(ContentSanitizer::class)->excerpt((string) $this->body, $limit);

        return $excerpt !== '' ? $excerpt : (string) $this->title;
    }

    /**
     * The body re-sanitised for output (render only as `{!! $post->safeBody() !!}`), memoised per body.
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

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::ATTACHMENTS_COLLECTION)
            ->useDisk('local')
            ->acceptsMimeTypes(self::attachmentMimeTypes());
    }
}
