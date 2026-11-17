<?php

namespace Tests\Feature\Community\Support;

use App\Enums\PostType;
use App\Models\Comment;
use App\Models\Institution;
use App\Models\Post;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Support\Community\CommunityAccess;
use App\Support\Institutions\CurrentInstitution;

/**
 * Community fixture of the Phase 4 contract §14: institutions A (the primary one) and B, each with
 *
 * - members: an owner teacher, a moderator (student), an active student, a muted and a banned member, an outsider
 *   (participant without any membership), a pending requester, an invitee and an institution administrator;
 * - spaces: open, request and invite spaces and a club (request), all owned by the owner teacher; the moderator and
 *   the student are active members of the open, request and invite spaces and the club; the muted member is active
 *   (muted) and the banned member is banned in the open space; the requester is pending in the request space and
 *   the club, the invitee invited to the invite space;
 * - posts in the open space: a discussion, a question, a resource (by the student), a reflection and a poll (by the
 *   owner), each with a comment by the moderator and a reply by the student; a hidden discussion by the student; a
 *   discussion in the invite space and one in the request space;
 *
 * plus a national administrator and a partner. Built unrestricted, before anyone signs in.
 */
final class CommunityWorld
{
    public Institution $a;

    public Institution $b;

    /** @var array<string, User> */
    public array $owner = [];

    /** @var array<string, User> */
    public array $moderator = [];

    /** @var array<string, User> */
    public array $student = [];

    /** @var array<string, User> */
    public array $muted = [];

    /** @var array<string, User> */
    public array $banned = [];

    /** @var array<string, User> */
    public array $outsider = [];

    /** @var array<string, User> */
    public array $requester = [];

    /** @var array<string, User> */
    public array $invitee = [];

    /** @var array<string, User> */
    public array $admin = [];

    /** @var array<string, Space> */
    public array $open = [];

    /** @var array<string, Space> */
    public array $request = [];

    /** @var array<string, Space> */
    public array $invite = [];

    /** @var array<string, Space> */
    public array $club = [];

    /**
     * Posts of the open space by type value, plus `hidden`, `invite` (in the invite space) and `request`.
     *
     * @var array<string, array<string, Post>>
     */
    public array $posts = [];

    /**
     * The moderator's comment on each post of the open space, by type value.
     *
     * @var array<string, array<string, Comment>>
     */
    public array $comments = [];

    public User $national;

    public User $partner;

    public static function create(): self
    {
        $world = CurrentInstitution::instance()->runUnrestricted(function (): self {
            $world = new self;
            $world->a = Institution::primary();
            $world->b = Institution::factory()->create();

            foreach (['a' => $world->a, 'b' => $world->b] as $key => $institution) {
                $world->build($key, $institution);
            }

            $world->national = User::factory()->admin()->withTwoFactor()->create();
            $world->partner = User::factory()->partner()->create();

            return $world;
        });

        app(CommunityAccess::class)->forget();

        return $world;
    }

    /**
     * The members of one institution that take part in the community (everyone but the administrator).
     *
     * @return array<string, User>
     */
    public function participantsOf(string $key): array
    {
        return [
            'owner' => $this->owner[$key],
            'moderator' => $this->moderator[$key],
            'student' => $this->student[$key],
            'muted' => $this->muted[$key],
            'banned' => $this->banned[$key],
            'outsider' => $this->outsider[$key],
            'requester' => $this->requester[$key],
            'invitee' => $this->invitee[$key],
        ];
    }

    private function build(string $key, Institution $institution): void
    {
        $users = User::factory()->forInstitution($institution);

        $this->owner[$key] = $users->teacher()->create();
        $this->moderator[$key] = $users->student()->create();
        $this->student[$key] = $users->student()->create();
        $this->muted[$key] = $users->student()->create();
        $this->banned[$key] = $users->student()->create();
        $this->outsider[$key] = $users->student()->create();
        $this->requester[$key] = $users->student()->create();
        $this->invitee[$key] = $users->teacher()->create();
        $this->admin[$key] = $users->institutionAdmin()->withTwoFactor()->create();

        $spaces = Space::factory()->forInstitution($institution)->ownedBy($this->owner[$key]);

        $this->open[$key] = $spaces->open()->create(['name' => 'فضاء مفتوح '.$key]);
        $this->request[$key] = $spaces->request()->create(['name' => 'فضاء بطلب '.$key]);
        $this->invite[$key] = $spaces->invite()->create(['name' => 'فضاء خاص '.$key]);
        $this->club[$key] = $spaces->club()->create(['name' => 'نادي '.$key]);

        foreach ([$this->open[$key], $this->request[$key], $this->invite[$key], $this->club[$key]] as $space) {
            SpaceMember::factory()->moderator()->create(['space_id' => $space->id, 'user_id' => $this->moderator[$key]->id]);
            SpaceMember::factory()->create(['space_id' => $space->id, 'user_id' => $this->student[$key]->id]);
        }

        SpaceMember::factory()->muted()->create(['space_id' => $this->open[$key]->id, 'user_id' => $this->muted[$key]->id]);
        SpaceMember::factory()->banned()->create(['space_id' => $this->open[$key]->id, 'user_id' => $this->banned[$key]->id]);
        SpaceMember::factory()->pending()->create(['space_id' => $this->request[$key]->id, 'user_id' => $this->requester[$key]->id]);
        SpaceMember::factory()->pending()->create(['space_id' => $this->club[$key]->id, 'user_id' => $this->requester[$key]->id]);
        SpaceMember::factory()->invited($this->owner[$key])->create(['space_id' => $this->invite[$key]->id, 'user_id' => $this->invitee[$key]->id]);

        $open = $this->open[$key];
        $byStudent = ['space_id' => $open->id, 'user_id' => $this->student[$key]->id];
        $byOwner = ['space_id' => $open->id, 'user_id' => $this->owner[$key]->id];

        $this->posts[$key] = [
            PostType::Discussion->value => Post::factory()->create($byStudent),
            PostType::Question->value => Post::factory()->question()->create($byStudent),
            PostType::Resource->value => Post::factory()->resource()->create($byStudent),
            PostType::Reflection->value => Post::factory()->reflection()->create($byOwner),
            PostType::Poll->value => Post::factory()->poll(['نعم', 'لا', 'ربما'])->create($byOwner),
        ];

        foreach ($this->posts[$key] as $type => $post) {
            $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $this->moderator[$key]->id]);
            Comment::factory()->replyTo($comment)->create(['user_id' => $this->student[$key]->id]);
            $this->comments[$key][$type] = $comment;
        }

        $this->posts[$key]['hidden'] = Post::factory()->hidden()->create($byStudent);
        $this->posts[$key]['invite'] = Post::factory()->create(['space_id' => $this->invite[$key]->id, 'user_id' => $this->student[$key]->id]);
        $this->posts[$key]['request'] = Post::factory()->create(['space_id' => $this->request[$key]->id, 'user_id' => $this->student[$key]->id]);
    }
}
