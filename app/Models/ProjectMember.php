<?php

namespace App\Models;

use App\Enums\ProjectMemberRole;
use App\Models\Scopes\InstitutionScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A student in an SRFP project team (Phase 7 contract §4): the lead or a member added by the lead.
 *
 * @property int $id
 * @property int $project_id
 * @property int $user_id
 * @property ProjectMemberRole $role
 * @property Carbon $joined_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project|null $project
 * @property-read User|null $user
 */
#[Fillable(['project_id', 'user_id', 'role', 'joined_at'])]
class ProjectMember extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'user_id' => 'integer',
            'role' => ProjectMemberRole::class,
            'joined_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    public function isLead(): bool
    {
        return $this->role === ProjectMemberRole::Lead;
    }
}
