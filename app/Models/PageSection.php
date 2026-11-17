<?php

namespace App\Models;

use App\Enums\SectionEmptyBehaviour;
use App\Enums\SectionType;
use App\Models\Concerns\HasPublicImageConversions;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsPlatformActivity;
use App\Models\Contracts\PlatformLevel;
use Database\Factories\PageSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * One section of a public page (contract §2.2, §3). `heading`, `intro` and `seo_summary` are translatable columns;
 * `content` holds the type's CMS keys (translatable leaves are `{ar, fr, en}` arrays) and `options` its
 * non-translatable settings. Media collections depend on the type (SectionType::mediaCollections()).
 *
 * @property int $id
 * @property string $uuid
 * @property int $public_page_id
 * @property SectionType $type
 * @property string|null $anchor
 * @property int $sort_order
 * @property bool $is_visible
 * @property string|null $heading
 * @property string|null $intro
 * @property string|null $seo_summary
 * @property array<string, mixed>|null $content
 * @property array<string, mixed>|null $options
 * @property SectionEmptyBehaviour $empty_behaviour
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read PublicPage $page
 */
#[Fillable([
    'public_page_id',
    'type',
    'anchor',
    'sort_order',
    'is_visible',
    'heading',
    'intro',
    'seo_summary',
    'content',
    'options',
    'empty_behaviour',
    'updated_by',
])]
class PageSection extends Model implements HasMedia, PlatformLevel
{
    /** @use HasFactory<PageSectionFactory> */
    use HasFactory, HasPublicImageConversions, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsPlatformActivity;

    /**
     * Hero background video (mp4/webm) and its captions: public files (videos cannot be re-encoded, no ffmpeg).
     *
     * @var list<string>
     */
    public const array VIDEO_MIME_TYPES = ['video/mp4', 'video/webm'];

    /**
     * finfo reports WebVTT files as text/plain.
     *
     * @var list<string>
     */
    public const array CAPTION_MIME_TYPES = ['text/vtt', 'text/plain'];

    /**
     * @var list<string>
     */
    public const array REPORT_MIME_TYPES = ['application/pdf'];

    public const int MAX_HERO_IMAGES = 4;

    /**
     * @var list<string>
     */
    public array $translatable = ['heading', 'intro', 'seo_summary'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'is_visible' => true,
        'empty_behaviour' => 'hide',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'public_page_id' => 'integer',
            'type' => SectionType::class,
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
            'content' => 'array',
            'options' => 'array',
            'empty_behaviour' => SectionEmptyBehaviour::class,
            'updated_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PublicPage, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(PublicPage::class, 'public_page_id');
    }

    /**
     * A value of `content` by dot path (raw: translatable leaves stay `{ar, fr, en}` arrays).
     */
    public function contentValue(string $path, mixed $default = null): mixed
    {
        return data_get($this->content ?? [], $path, $default);
    }

    /**
     * A non-translatable setting of `options`.
     */
    public function option(string $key, mixed $default = null): mixed
    {
        return data_get($this->options ?? [], $key, $default);
    }

    /**
     * @param  Builder<PageSection>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_visible'), true);
    }

    /**
     * @param  Builder<PageSection>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy($query->qualifyColumn('sort_order'))->orderBy($query->qualifyColumn('id'));
    }

    /**
     * The collections of the section's type (every collection while the type is unknown).
     */
    public function registerMediaCollections(): void
    {
        $collections = $this->getAttribute('type') instanceof SectionType
            ? $this->type->mediaCollections()
            : ['video', 'poster', 'captions', 'images', 'reports', 'photos'];

        foreach ($collections as $collection) {
            match ($collection) {
                'video' => $this->addMediaCollection('video')
                    ->singleFile()
                    ->useDisk('public')
                    ->acceptsMimeTypes(self::VIDEO_MIME_TYPES),
                'captions' => $this->addMediaCollection('captions')
                    ->singleFile()
                    ->useDisk('public')
                    ->acceptsMimeTypes(self::CAPTION_MIME_TYPES),
                'reports' => $this->addMediaCollection('reports')
                    ->useDisk('public')
                    ->acceptsMimeTypes(self::REPORT_MIME_TYPES),
                'poster' => $this->addPublicImageCollection('poster'),
                'images' => $this->addPublicImageCollection('images', singleFile: false)
                    ->onlyKeepLatest(self::MAX_HERO_IMAGES),
                'photos' => $this->addPublicImageCollection('photos', singleFile: false),
                default => null,
            };
        }
    }

    /**
     * Section images use non-queued conversions so a swap is visible immediately.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerPublicImageConversions(['poster', 'images', 'photos'], queued: false);
        $this->registerDownloadConversion(['photos'], queued: false);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(PublicPage::ACTIVITY_LOG)
            ->logOnly([
                'public_page_id', 'type', 'anchor', 'sort_order', 'is_visible', 'heading', 'intro', 'seo_summary',
                'content', 'options', 'empty_behaviour',
            ])
            ->useAttributeRawValues(['heading', 'intro', 'seo_summary'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
