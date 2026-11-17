<?php

namespace App\Models;

use App\Enums\TeamGroup;
use App\Models\Concerns\HasPublicImageConversions;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsPlatformActivity;
use App\Models\Contracts\PlatformLevel;
use Database\Factories\TeamMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * A member of the ALGERIANSOR COMMUNITY team or a university coordinator shown on the public site. Seeded as
 * unpublished placeholders; the photo is shown only once photo consent is recorded.
 *
 * @property int $id
 * @property string $uuid
 * @property TeamGroup $group
 * @property string $name_ar
 * @property string $name_latin
 * @property string $role
 * @property string|null $bio
 * @property string|null $linkedin_url
 * @property Carbon|null $photo_consent_at
 * @property int $sort_order
 * @property bool $is_published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['group', 'name_ar', 'name_latin', 'role', 'bio', 'linkedin_url', 'photo_consent_at', 'sort_order', 'is_published'])]
class TeamMember extends Model implements HasMedia, PlatformLevel
{
    /** @use HasFactory<TeamMemberFactory> */
    use HasFactory, HasPublicImageConversions, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsPlatformActivity;

    public const string PHOTO_COLLECTION = 'photo';

    /**
     * @var list<string>
     */
    public array $translatable = ['role', 'bio'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'is_published' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group' => TeamGroup::class,
            'photo_consent_at' => 'datetime',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @param  Builder<TeamMember>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_published'), true);
    }

    /**
     * Group order (TeamGroup::order()), then sort_order, then id.
     *
     * @param  Builder<TeamMember>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $cases = [];
        $bindings = [];

        foreach (TeamGroup::cases() as $group) {
            $cases[] = 'when ? then '.$group->order();
            $bindings[] = $group->value;
        }

        $column = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn('group'));

        $query->orderByRaw('case '.$column.' '.implode(' ', $cases).' else 99 end', $bindings)
            ->orderBy($query->qualifyColumn('sort_order'))
            ->orderBy($query->qualifyColumn('id'));
    }

    public function canShowPhoto(): bool
    {
        return $this->photo_consent_at !== null;
    }

    public function registerMediaCollections(): void
    {
        $this->addPublicImageCollection(self::PHOTO_COLLECTION);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerPublicImageConversions([self::PHOTO_COLLECTION], queued: false);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(PublicPage::ACTIVITY_LOG)
            ->logOnly(['group', 'name_ar', 'name_latin', 'role', 'bio', 'linkedin_url', 'photo_consent_at', 'sort_order', 'is_published'])
            ->useAttributeRawValues(['role', 'bio'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
