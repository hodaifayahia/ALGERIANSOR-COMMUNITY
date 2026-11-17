<?php

namespace App\Models;

use App\Enums\AcademicLevel;
use App\Enums\MemberType;
use App\Enums\ProfileVisibility;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\UserProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * University details of a member (one per user). Create it through `$user->profile()->create([...])`.
 *
 * `institution_id` is a denormalised copy of the user's institution (contract D7), kept in sync on save, so the
 * per-institution unique indexes on student and employee numbers work without joins.
 *
 * Alumni (ADR-045) keep level, student number, faculty and department as history; later phases check
 * `isAlumni()` / the `alumni()` scope (mentoring, opportunities, alumni spaces).
 *
 * @property int $id
 * @property int|null $institution_id
 * @property int $user_id
 * @property MemberType $member_type
 * @property AcademicLevel|null $level
 * @property string|null $student_id
 * @property string|null $employee_id
 * @property int|null $faculty_id
 * @property int|null $department_id
 * @property string|null $phone
 * @property string|null $bio
 * @property list<string>|null $skills
 * @property ProfileVisibility $visibility
 * @property int|null $graduation_year
 * @property Carbon|null $graduated_at
 * @property bool $open_inbox
 * @property int|null $graduated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Faculty|null $faculty
 * @property-read Department|null $department
 * @property-read User|null $graduatedBy
 */
#[Fillable([
    'member_type',
    'level',
    'student_id',
    'employee_id',
    'faculty_id',
    'department_id',
    'phone',
    'bio',
    'skills',
    'visibility',
    'graduation_year',
    'graduated_at',
    'graduated_by',
    'open_inbox',
])]
class UserProfile extends Model
{
    /** @use HasFactory<UserProfileFactory> */
    use BelongsToInstitution, HasFactory;

    /**
     * Mirrors the database default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'visibility' => 'platform',
        'open_inbox' => false,
    ];

    /**
     * Copies the user's institution on every save. Looked up without the scope: the copy must not depend on the viewer.
     */
    protected static function booted(): void
    {
        static::saving(function (UserProfile $profile): void {
            if ($profile->user_id === null) {
                return;
            }

            $institutionId = User::withoutInstitutionScope()->withTrashed()->whereKey($profile->user_id)->value('institution_id');

            $profile->institution_id = $institutionId !== null ? (int) $institutionId : null;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'member_type' => MemberType::class,
            'level' => AcademicLevel::class,
            'visibility' => ProfileVisibility::class,
            'skills' => 'array',
            'graduation_year' => 'integer',
            'graduated_at' => 'datetime',
            'open_inbox' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * The administrator who recorded the graduation. Unscoped (D19): national admins have no institution.
     *
     * @return BelongsTo<User, $this>
     */
    public function graduatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graduated_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @param  Builder<UserProfile>  $query
     */
    #[Scope]
    protected function alumni(Builder $query): void
    {
        $query->where($query->qualifyColumn('member_type'), MemberType::Alumni->value);
    }

    public function isAlumni(): bool
    {
        return $this->member_type === MemberType::Alumni;
    }

    /**
     * Whether the academic details required for the member type are filled in:
     * faculty + department for everyone, plus level and student id for students.
     */
    public function isComplete(): bool
    {
        if ($this->faculty_id === null || $this->department_id === null) {
            return false;
        }

        if ($this->member_type === MemberType::Student) {
            return $this->level !== null && filled($this->student_id);
        }

        return true;
    }
}
