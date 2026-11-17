<?php

namespace App\Models;

use Database\Factories\PollOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * An option of a poll post (Phase 4 contract §4). Votes are anonymous (ADR P4-I): `poll_votes` records who voted
 * only to enforce one vote per option and let members change their vote; voters are never listed.
 *
 * @property int $id
 * @property int $post_id
 * @property string $label
 * @property int $position
 * @property-read Post|null $post
 * @property-read Collection<int, User> $voters
 */
#[Fillable(['post_id', 'label', 'position'])]
class PollOption extends Model
{
    /** @use HasFactory<PollOptionFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'post_id' => 'integer',
            'position' => 'integer',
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
     * @return BelongsToMany<User, $this>
     */
    public function voters(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'poll_votes')
            ->withPivot('post_id')
            ->withTimestamps(updatedAt: false);
    }
}
