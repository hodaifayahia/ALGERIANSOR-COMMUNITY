<?php

namespace App\Support\Community;

use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use Filament\Forms\Components\RichEditor\MentionProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * The write pipeline of community text (Phase 4 contract §7): every service stores rich text through prepare() and
 * plain fields through checkPlain(), whatever the form already validated.
 */
final class CommunityContent
{
    /**
     * Mention ids looked up per text at most (forged payloads cannot force large queries).
     */
    private const int MAX_RESOLVED_IDS = 50;

    public function __construct(
        private readonly ContentSanitizer $sanitizer,
        private readonly BannedWordFilter $bannedWords,
        private readonly MentionParser $mentions,
    ) {}

    /**
     * Sanitise, check the length (plain characters) and banned words, keep mentions of active users allowed to read
     * the space's posts (labels from the database, at most `mentions_max`), then sanitise again.
     *
     * @throws ValidationException on the given field
     */
    public function prepare(string $html, string $field, int $maxPlain, Space $space): PreparedContent
    {
        $clean = $this->sanitizer->sanitize($html);
        $plain = $this->sanitizer->toPlainText($clean);

        $this->assertLength($plain, $field, $maxPlain);
        $this->assertNoBannedWords($plain, $field);

        $users = $this->mentionableUsers(array_slice($this->mentions->extractIds($clean), 0, self::MAX_RESOLVED_IDS), $space);
        $labels = [];

        foreach ($users as $uuid => $user) {
            $labels[$uuid] = $user->display_name;
        }

        $final = $this->sanitizer->sanitize($this->mentions->normalize($clean, $labels));
        $mentionedIds = [];

        foreach ($this->mentions->extractIds($final) as $uuid) {
            if (isset($users[$uuid])) {
                $mentionedIds[] = (int) $users[$uuid]->getKey();
            }
        }

        return new PreparedContent($final, $this->sanitizer->toPlainText($final), $mentionedIds);
    }

    /**
     * A plain field (titles, poll options, space name/description/rules): trimmed, length and banned words checked.
     * Returns null when empty.
     *
     * @throws ValidationException on the given field
     */
    public function checkPlain(?string $text, string $field, int $max): ?string
    {
        $text = trim((string) $text);

        if ($text === '') {
            return null;
        }

        $this->assertLength($text, $field, $max);
        $this->assertNoBannedWords($text, $field);

        return $text;
    }

    /**
     * The RichEditor mention provider of a space: its active members (8 results, `uuid => display name`).
     */
    public function mentionProvider(Space $space): MentionProvider
    {
        return MentionProvider::make('@')
            ->getSearchResultsUsing(function (string $search) use ($space): array {
                $term = '%'.addcslashes(trim($search), '\\%_').'%';

                return $this->activeMembersQuery($space)
                    ->when(trim($search) !== '', fn (Builder $query): Builder => $query->where(
                        fn (Builder $query): Builder => $query->where('name', 'like', $term)->orWhere('name_ar', 'like', $term),
                    ))
                    ->orderBy('name')
                    ->limit(8)
                    ->get(['id', 'uuid', 'name', 'name_ar'])
                    ->mapWithKeys(fn (User $user): array => [$user->uuid => $user->display_name])
                    ->all();
            })
            ->getLabelsUsing(fn (array $ids): array => $this->activeMembersQuery($space)
                ->whereIn('uuid', array_slice(array_values(array_filter($ids, 'is_string')), 0, self::MAX_RESOLVED_IDS))
                ->get(['id', 'uuid', 'name', 'name_ar'])
                ->mapWithKeys(fn (User $user): array => [$user->uuid => $user->display_name])
                ->all());
    }

    /**
     * @param  list<string>  $uuids
     * @return array<string, User> keyed by UUID
     */
    private function mentionableUsers(array $uuids, Space $space): array
    {
        if ($uuids === []) {
            return [];
        }

        $users = User::withoutInstitutionScope()
            ->with('roles')
            ->active()
            ->where('institution_id', $space->institution_id)
            ->whereIn('uuid', $uuids)
            ->get();

        $allowed = [];

        foreach ($users as $user) {
            if (Gate::forUser($user)->allows('viewPosts', $space)) {
                $allowed[$user->uuid] = $user;
            }
        }

        return $allowed;
    }

    /**
     * @return Builder<User>
     */
    private function activeMembersQuery(Space $space): Builder
    {
        return User::withoutInstitutionScope()
            ->active()
            ->where('institution_id', $space->institution_id)
            ->whereIn('id', SpaceMember::query()->active()->where('space_id', $space->getKey())->select('user_id'));
    }

    private function assertLength(string $plain, string $field, int $max): void
    {
        if (mb_strlen($plain) > $max) {
            throw ValidationException::withMessages([
                $field => __('community.errors.too_long', ['max' => $max]),
            ]);
        }
    }

    private function assertNoBannedWords(string $plain, string $field): void
    {
        if ($this->bannedWords->containsBannedWord($plain)) {
            throw ValidationException::withMessages([
                $field => __('community.errors.banned_words'),
            ]);
        }
    }
}
