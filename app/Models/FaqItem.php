<?php

namespace App\Models;

use App\Enums\FaqCategory;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsPlatformActivity;
use App\Models\Contracts\PlatformLevel;
use Database\Factories\FaqItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A question of the public FAQ (seeded from database/data/landing/faq.json, edited in admin). Answers are plain text
 * or limited Markdown, rendered only through SafeMarkdown.
 *
 * @property int $id
 * @property string $uuid
 * @property FaqCategory $category
 * @property string $question
 * @property string $answer
 * @property int $sort_order
 * @property bool $is_published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['category', 'question', 'answer', 'sort_order', 'is_published'])]
class FaqItem extends Model implements PlatformLevel
{
    /** @use HasFactory<FaqItemFactory> */
    use HasFactory, HasPublicUuid, HasTranslations, LogsPlatformActivity;

    /**
     * @var list<string>
     */
    public array $translatable = ['question', 'answer'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'is_published' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => FaqCategory::class,
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @param  Builder<FaqItem>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_published'), true);
    }

    /**
     * Category order (FaqCategory::order()), then sort_order, then id.
     *
     * @param  Builder<FaqItem>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $cases = [];
        $bindings = [];

        foreach (FaqCategory::cases() as $category) {
            $cases[] = 'when ? then '.$category->order();
            $bindings[] = $category->value;
        }

        $column = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn('category'));

        $query->orderByRaw('case '.$column.' '.implode(' ', $cases).' else 99 end', $bindings)
            ->orderBy($query->qualifyColumn('sort_order'))
            ->orderBy($query->qualifyColumn('id'));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(PublicPage::ACTIVITY_LOG)
            ->logOnly(['category', 'question', 'answer', 'sort_order', 'is_published'])
            ->useAttributeRawValues(['question', 'answer'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
