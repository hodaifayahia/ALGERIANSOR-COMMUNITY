<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\MediaMentionKind;
use App\Models\Concerns\HasPublicImageConversions;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsPlatformActivity;
use App\Models\Contracts\PlatformLevel;
use Database\Factories\MediaMentionFactory;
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
 * A press, TV, radio, online or podcast mention ("they talk about us"). `language` is the language of the piece
 * (for the `lang` attribute of its title).
 *
 * @property int $id
 * @property string $uuid
 * @property MediaMentionKind $kind
 * @property string $outlet
 * @property string $title
 * @property Locale|null $language
 * @property string|null $url
 * @property Carbon|null $published_on
 * @property bool $is_published
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['kind', 'outlet', 'title', 'language', 'url', 'published_on', 'is_published', 'sort_order'])]
class MediaMention extends Model implements HasMedia, PlatformLevel
{
    /** @use HasFactory<MediaMentionFactory> */
    use HasFactory, HasPublicImageConversions, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsPlatformActivity;

    public const string OUTLET_LOGO_COLLECTION = 'outlet_logo';

    /**
     * @var list<string>
     */
    public array $translatable = ['outlet', 'title'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_published' => true,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => MediaMentionKind::class,
            'language' => Locale::class,
            'published_on' => 'date',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<MediaMention>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_published'), true);
    }

    /**
     * Newest first (undated mentions last), then sort_order, then id.
     *
     * @param  Builder<MediaMention>  $query
     */
    #[Scope]
    protected function latestFirst(Builder $query): void
    {
        $column = $query->qualifyColumn('published_on');
        $wrapped = $query->getQuery()->getGrammar()->wrap($column);

        $query->orderByRaw("case when {$wrapped} is null then 1 else 0 end")
            ->orderByDesc($column)
            ->orderBy($query->qualifyColumn('sort_order'))
            ->orderBy($query->qualifyColumn('id'));
    }

    public function registerMediaCollections(): void
    {
        $this->addPublicImageCollection(self::OUTLET_LOGO_COLLECTION);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerPublicImageConversions([self::OUTLET_LOGO_COLLECTION], queued: false);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(PublicPage::ACTIVITY_LOG)
            ->logOnly(['kind', 'outlet', 'title', 'language', 'url', 'published_on', 'is_published', 'sort_order'])
            ->useAttributeRawValues(['outlet', 'title'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
