<?php

namespace App\Support\Community;

use App\Enums\Role;
use App\Filament\Student\Pages\Community\Feed as StudentFeed;
use App\Filament\Student\Pages\Community\Spaces as StudentSpaces;
use App\Filament\Student\Pages\Community\ViewPost as StudentViewPost;
use App\Filament\Student\Pages\Community\ViewSpace as StudentViewSpace;
use App\Filament\Teacher\Pages\Community\Feed as TeacherFeed;
use App\Filament\Teacher\Pages\Community\Spaces as TeacherSpaces;
use App\Filament\Teacher\Pages\Community\ViewPost as TeacherViewPost;
use App\Filament\Teacher\Pages\Community\ViewSpace as TeacherViewSpace;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Space;
use App\Models\User;
use Throwable;

/**
 * Links to the community pages of a member's panel (Phase 4 contract §9): `student` or `teacher`, from the member's
 * home panel. Null for members without a community panel (partners, administrators): notifications then carry no
 * action.
 */
final class CommunityUrls
{
    public function feed(User $user): ?string
    {
        return $this->url($user, StudentFeed::class, TeacherFeed::class);
    }

    public function spaces(User $user): ?string
    {
        return $this->url($user, StudentSpaces::class, TeacherSpaces::class);
    }

    public function space(Space $space, User $user): ?string
    {
        return $this->url($user, StudentViewSpace::class, TeacherViewSpace::class, ['space' => $space->uuid]);
    }

    public function post(Post $post, User $user, ?Comment $anchor = null): ?string
    {
        $url = $this->url($user, StudentViewPost::class, TeacherViewPost::class, ['post' => $post->uuid]);

        return $url !== null && $anchor !== null ? $url.'#comment-'.$anchor->uuid : $url;
    }

    /**
     * @param  class-string<StudentFeed|StudentSpaces|StudentViewSpace|StudentViewPost>  $studentPage
     * @param  class-string<TeacherFeed|TeacherSpaces|TeacherViewSpace|TeacherViewPost>  $teacherPage
     * @param  array<string, mixed>  $parameters
     */
    private function url(User $user, string $studentPage, string $teacherPage, array $parameters = []): ?string
    {
        $panel = $user->homePanelId();

        $page = match ($panel) {
            Role::Student->panelId() => $studentPage,
            Role::Teacher->panelId() => $teacherPage,
            default => null,
        };

        if ($page === null) {
            return null;
        }

        try {
            return $page::getUrl($parameters, panel: $panel);
        } catch (Throwable) {
            return null;
        }
    }
}
