<?php

namespace App\Support\Announcements;

use App\Enums\AcademicLevel;
use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Department;
use App\Models\Scopes\InstitutionScope;
use App\Models\Space;
use App\Models\User;
use App\Notifications\Announcements\AnnouncementPublished;
use App\Rules\RichTextMaxLength;
use App\Support\Community\CommunityAccess;
use App\Support\Community\ContentSanitizer;
use App\Support\Institutions\CurrentInstitution;
use BackedEnum;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Announcements (Phases 5-6 contract §6, ADR P56-I): writes, scheduled dispatch, reads and acknowledgements.
 *
 * - Administrators (Create:Announcement) write to their institution; national administrators also write national
 *   announcements (null institution), which target everyone, roles or levels only (faculties, departments and spaces
 *   belong to one institution).
 * - Teachers hold no permission (ADR P56-B): their announcements always target one space they moderate, in their
 *   institution.
 * - The audience (and the institution) is locked once the announcement was sent (`notified_at`).
 * - Bodies are sanitised with the Phase 4 ContentSanitizer; attachments are saved by the resource form.
 */
final class AnnouncementService
{
    /**
     * Fields that make up the audience, locked once sent.
     *
     * @var list<string>
     */
    private const array AUDIENCE_FIELDS = ['audience', 'audience_roles', 'audience_levels', 'faculty_id', 'department_id', 'space_id'];

    /**
     * Audiences allowed for a national announcement.
     *
     * @var list<AnnouncementAudience>
     */
    public const array NATIONAL_AUDIENCES = [AnnouncementAudience::All, AnnouncementAudience::Role, AnnouncementAudience::Level];

    /**
     * Audience members notified per batch by dispatchDue().
     */
    private const int DISPATCH_CHUNK = 200;

    public function __construct(
        private readonly AnnouncementTargeting $targeting,
        private readonly CommunityAccess $community,
        private readonly ContentSanitizer $sanitizer,
    ) {}

    /**
     * Teachers: audience space forced, institution = the author's.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function create(User $author, array $data): Announcement
    {
        Gate::forUser($author)->authorize('create', Announcement::class);

        $asTeacher = ! $author->checkPermissionTo('Create:Announcement');
        $institutionId = $this->institutionFor($author, $asTeacher, $data);
        $attributes = $this->validated($author, $data, $institutionId, $asTeacher, null);

        $write = fn (): Announcement => DB::transaction(fn (): Announcement => Announcement::query()->create([
            ...$attributes,
            'institution_id' => $institutionId,
            'author_id' => $author->getKey(),
            'notified_at' => null,
        ]));

        // A national announcement has no institution: written unrestricted so the institution of the view is not
        // filled in by BelongsToInstitution. The institution was decided above, never taken from the scope.
        return $institutionId === null ? CurrentInstitution::instance()->runUnrestricted($write) : $write();
    }

    /**
     * The audience is locked once the announcement was sent.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(User $actor, Announcement $announcement, array $data): Announcement
    {
        Gate::forUser($actor)->authorize('update', $announcement);

        $asTeacher = ! $actor->checkPermissionTo('Update:Announcement');
        $attributes = $this->validated($actor, $data, $announcement->institution_id, $asTeacher, $announcement);

        DB::transaction(fn (): bool => $announcement->fill($attributes)->save());

        return $announcement;
    }

    public function delete(User $actor, Announcement $announcement): void
    {
        Gate::forUser($actor)->authorize('delete', $announcement);

        $announcement->delete();
    }

    /**
     * Sends AnnouncementPublished to the audience of every due announcement not sent yet (chunked) and sets
     * `notified_at`. Each announcement is claimed atomically first, so it is sent once even if two runs overlap.
     * Expired announcements are never sent. Returns the number of announcements sent.
     */
    public function dispatchDue(): int
    {
        $sent = 0;

        Announcement::query()
            ->withoutGlobalScope(InstitutionScope::class)
            ->whereNull('notified_at')
            ->active()
            ->orderBy('id')
            ->get()
            ->each(function (Announcement $announcement) use (&$sent): void {
                $claimed = Announcement::query()
                    ->withoutGlobalScope(InstitutionScope::class)
                    ->whereKey($announcement->getKey())
                    ->whereNull('notified_at')
                    ->update(['notified_at' => now()]);

                if ($claimed !== 1) {
                    return;
                }

                $this->targeting->audienceQuery($announcement)
                    ->when($announcement->author_id !== null, fn (Builder $query) => $query->whereKeyNot($announcement->author_id))
                    ->chunkById(self::DISPATCH_CHUNK, function (Collection $users) use ($announcement): void {
                        Notification::send($users, new AnnouncementPublished($announcement));
                    }, 'users.id', 'id');

                $sent++;
            });

        return $sent;
    }

    /**
     * Idempotent. Only members of the audience leave a read (administrators previewing it do not).
     */
    public function markRead(User $user, Announcement $announcement): void
    {
        if (! $this->targeting->includes($user, $announcement)) {
            return;
        }

        $this->readOf($user, $announcement);
    }

    public function acknowledge(User $user, Announcement $announcement): void
    {
        Gate::forUser($user)->authorize('acknowledge', $announcement);

        $read = $this->readOf($user, $announcement);

        if ($read->acknowledged_at === null) {
            $read->forceFill(['acknowledged_at' => now()])->save();
        }
    }

    /**
     * Counts over the current audience (members who left the audience are not counted).
     *
     * @return array{audience: int, read: int, acknowledged: int}
     */
    public function readSummary(Announcement $announcement): array
    {
        $reads = AnnouncementRead::query()
            ->where('announcement_id', $announcement->getKey())
            ->whereIn('user_id', $this->targeting->audienceQuery($announcement)->select('users.id'));

        return [
            'audience' => $this->targeting->audienceQuery($announcement)->count(),
            'read' => (clone $reads)->count(),
            'acknowledged' => (clone $reads)->whereNotNull('acknowledged_at')->count(),
        ];
    }

    /**
     * Audience members who have not acknowledged the announcement.
     *
     * @return Builder<User>
     */
    public function pendingAcknowledgementQuery(Announcement $announcement): Builder
    {
        return $this->targeting->audienceQuery($announcement)
            ->whereNotIn('users.id', AnnouncementRead::query()
                ->select('user_id')
                ->where('announcement_id', $announcement->getKey())
                ->whereNotNull('acknowledged_at'));
    }

    /**
     * Audiences the actor may choose: teachers a space only; national announcements everyone, roles or levels.
     *
     * @return list<AnnouncementAudience>
     */
    public static function audiencesFor(bool $asTeacher, bool $national): array
    {
        if ($asTeacher) {
            return [AnnouncementAudience::Space];
        }

        return $national ? self::NATIONAL_AUDIENCES : AnnouncementAudience::cases();
    }

    /**
     * Spaces of the institution an announcement may target: for teachers, the spaces they moderate.
     *
     * @return Builder<Space>
     */
    public function targetableSpacesQuery(User $actor, ?int $institutionId, bool $asTeacher): Builder
    {
        $query = Space::query()->withoutGlobalScope(InstitutionScope::class)->where('spaces.institution_id', $institutionId ?? 0);

        return $asTeacher ? $query->whereIn('spaces.id', $this->community->moderatedSpaceIdsQuery($actor)) : $query;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function institutionFor(User $author, bool $asTeacher, array $data): ?int
    {
        if (! $asTeacher && $author->canAccessAllInstitutions()) {
            $chosen = $data['institution_id'] ?? null;

            return filled($chosen) && is_numeric($chosen) ? (int) $chosen : null;
        }

        return $author->institution_id;
    }

    /**
     * Validates the data and returns the attributes to write (audience fields not used by the audience are nulled).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validated(User $actor, array $data, ?int $institutionId, bool $asTeacher, ?Announcement $existing): array
    {
        $data = $this->normalised($data, $asTeacher);
        $audiences = array_map(
            static fn (AnnouncementAudience $audience): string => $audience->value,
            self::audiencesFor($asTeacher, $institutionId === null),
        );
        $audience = AnnouncementAudience::tryFrom((string) ($data['audience'] ?? ''));
        $institutionRule = fn (string $table): Closure => function (string $attribute, mixed $value, Closure $fail) use ($table, $institutionId): void {
            $exists = $institutionId !== null && is_numeric($value) && DB::table($table)
                ->where('id', (int) $value)
                ->where('institution_id', $institutionId)
                ->when($table === 'spaces', fn ($query) => $query->whereNull('deleted_at'))
                ->exists();

            if (! $exists) {
                $fail(__('announcements.validation.invalid_target'));
            }
        };

        $rules = [
            'title' => ['required', 'string', 'max:'.(int) config('asr.announcements.title_max', 160)],
            'body' => ['required', 'string', new RichTextMaxLength((int) config('asr.announcements.body_max', 20000))],
            'priority' => ['required', Rule::enum(AnnouncementPriority::class)],
            'audience' => ['required', Rule::in($audiences)],
            'audience_roles' => [Rule::requiredIf($audience === AnnouncementAudience::Role), 'nullable', 'array'],
            'audience_roles.*' => [Rule::enum(Role::class)],
            'audience_levels' => [Rule::requiredIf($audience === AnnouncementAudience::Level), 'nullable', 'array'],
            'audience_levels.*' => [Rule::enum(AcademicLevel::class)],
            'faculty_id' => [Rule::requiredIf($audience === AnnouncementAudience::Faculty), 'nullable', $institutionRule('faculties')],
            'department_id' => [Rule::requiredIf($audience === AnnouncementAudience::Department), 'nullable', $institutionRule('departments')],
            'space_id' => [Rule::requiredIf($audience === AnnouncementAudience::Space), 'nullable', function (string $attribute, mixed $value, Closure $fail) use ($actor, $institutionId, $asTeacher): void {
                if (! is_numeric($value) || ! $this->targetableSpacesQuery($actor, $institutionId, $asTeacher)->whereKey((int) $value)->exists()) {
                    $fail(__($asTeacher ? 'announcements.validation.space_not_moderated' : 'announcements.validation.invalid_target'));
                }
            }],
            'requires_acknowledgement' => ['boolean'],
            'publish_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', function (string $attribute, mixed $value, Closure $fail) use ($data, $existing): void {
                $expires = $this->date($value);
                $publish = $this->date($data['publish_at'] ?? null);
                $changed = $existing === null || $existing->expires_at?->equalTo($expires) !== true;

                if ($expires === null || ! $changed) {
                    return;
                }

                if ($expires->lessThanOrEqualTo($publish ?? now())) {
                    $fail(__('announcements.validation.expires_after'));
                }
            }],
        ];

        // Once sent, the audience is the stored one: it is neither validated again nor written.
        $locked = $existing?->notified_at !== null;

        if ($locked) {
            foreach ([...self::AUDIENCE_FIELDS, 'audience_roles.*', 'audience_levels.*'] as $field) {
                unset($rules[$field]);
            }
        }

        $validator = Validator::make($data, $rules, [], [
            'title' => __('models.attributes.title'),
            'body' => __('models.attributes.body'),
            'priority' => __('models.attributes.priority'),
            'audience' => __('models.attributes.audience'),
            'audience_roles' => __('models.attributes.audience_roles'),
            'audience_levels' => __('models.attributes.audience_levels'),
            'faculty_id' => __('models.attributes.faculty'),
            'department_id' => __('models.attributes.department'),
            'space_id' => __('models.attributes.space'),
            'publish_at' => __('models.attributes.publish_at'),
            'expires_at' => __('models.attributes.expires_at'),
        ]);

        $validated = $validator->validate();
        $audience = $locked ? null : AnnouncementAudience::from($validated['audience']);

        $attributes = [
            'title' => trim((string) $validated['title']),
            'body' => $this->sanitizer->sanitize((string) $validated['body']),
            'priority' => AnnouncementPriority::from($validated['priority']),
            'requires_acknowledgement' => (bool) ($validated['requires_acknowledgement'] ?? false),
            'publish_at' => $this->date($validated['publish_at'] ?? null),
            'expires_at' => $this->date($validated['expires_at'] ?? null),
        ];

        if ($audience === null) {
            return $attributes;
        }

        $attributes += [
            'audience' => $audience,
            'audience_roles' => null,
            'audience_levels' => null,
            'faculty_id' => null,
            'department_id' => null,
            'space_id' => null,
        ];

        if ($audience === AnnouncementAudience::Role) {
            $attributes['audience_roles'] = array_values(array_unique($validated['audience_roles']));
        } elseif ($audience === AnnouncementAudience::Level) {
            $attributes['audience_levels'] = array_values(array_unique($validated['audience_levels']));
        } elseif ($audience === AnnouncementAudience::Faculty) {
            $attributes['faculty_id'] = (int) $validated['faculty_id'];
        } elseif ($audience === AnnouncementAudience::Department) {
            $attributes['department_id'] = (int) $validated['department_id'];
            $attributes['faculty_id'] = Department::withoutInstitutionScope()->whereKey((int) $validated['department_id'])->value('faculty_id');
        } elseif ($audience === AnnouncementAudience::Space) {
            $attributes['space_id'] = (int) $validated['space_id'];
        }

        return $attributes;
    }

    /**
     * Enum instances to values, teachers' audience forced to their space.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalised(array $data, bool $asTeacher): array
    {
        foreach ($data as $key => $value) {
            if ($value instanceof BackedEnum) {
                $data[$key] = $value->value;
            } elseif (is_array($value)) {
                $data[$key] = array_values(array_map(
                    static fn (mixed $item): mixed => $item instanceof BackedEnum ? $item->value : $item,
                    $value,
                ));
            }
        }

        if ($asTeacher) {
            $data['audience'] = AnnouncementAudience::Space->value;
        }

        $data['priority'] ??= AnnouncementPriority::Normal->value;

        return $data;
    }

    private function date(mixed $value): ?Carbon
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        return is_string($value) && trim($value) !== '' ? Carbon::parse($value) : null;
    }

    private function readOf(User $user, Announcement $announcement): AnnouncementRead
    {
        return AnnouncementRead::query()->createOrFirst(
            ['announcement_id' => $announcement->getKey(), 'user_id' => $user->getKey()],
            ['read_at' => now()],
        );
    }
}
