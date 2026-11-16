<?php

namespace App\Models;

use App\Enums\AcademicLevel;
use App\Enums\MemberType;
use App\Enums\ProfileVisibility;
use Database\Factories\UserProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * University details of a member (one per user). Create it through `$user->profile()->create([...])`.
 *
 * @property int $id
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
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Faculty|null $faculty
 * @property-read Department|null $department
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
])]
class UserProfile extends Model
{
    /** @use HasFactory<UserProfileFactory> */
    use HasFactory;

    /**
     * Mirrors the database default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'visibility' => 'platform',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'member_type' => MemberType::class,
            'level' => AcademicLevel::class,
            'visibility' => ProfileVisibility::class,
            'skills' => 'array',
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
