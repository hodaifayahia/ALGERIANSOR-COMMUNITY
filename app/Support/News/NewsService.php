<?php

namespace App\Support\News;

use App\Enums\Locale;
use App\Enums\NewsCategory;
use App\Models\NewsPost;
use App\Models\User;
use App\Support\Community\ContentSanitizer;
use App\Support\PublicSite\ContentVersion;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Writes of news posts (Phase 8 contract §6, ADR P8-F). Titles and excerpts are plain text, bodies sanitized HTML per
 * locale; empty translations are dropped so the public pages fall back to Arabic (required). The slug is one ASCII
 * slug for every locale: the admin's, else `Str::slug` of the French then English title, else `news-<8 uuid chars>`,
 * unique including trashed articles (a generated one gets a numeric suffix, an entered one is refused).
 */
final class NewsService
{
    public const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public function __construct(private readonly ContentSanitizer $sanitizer) {}

    /**
     * @param  array<string, mixed>  $data  title/excerpt/body (locale => text), slug, category, published_at, is_featured
     */
    public function save(User $actor, ?NewsPost $post, array $data): NewsPost
    {
        if ($post === null) {
            Gate::forUser($actor)->authorize('create', NewsPost::class);
        } else {
            Gate::forUser($actor)->authorize('update', $post);
        }

        $title = $this->translations($data['title'] ?? [], fn (string $text): string => Str::limit(trim(strip_tags($text)), (int) config('asr.news.title_max', 200), ''));
        $excerpt = $this->translations($data['excerpt'] ?? [], fn (string $text): string => Str::limit($this->sanitizer->toPlainText($text), (int) config('asr.news.excerpt_max', 500), ''));
        $body = $this->translations($data['body'] ?? [], fn (string $text): string => $this->sanitizer->sanitize($text));

        if (! isset($title[Locale::Ar->value])) {
            throw NewsException::because('title_required');
        }

        if (! isset($body[Locale::Ar->value]) || $this->sanitizer->toPlainText($body[Locale::Ar->value]) === '') {
            throw NewsException::because('body_required');
        }

        $uuid = $post === null ? (string) Str::uuid() : $post->uuid;
        $slug = $this->slug($data['slug'] ?? null, $title, $post, $uuid);
        $category = $data['category'] ?? NewsCategory::Other;

        $saved = DB::transaction(function () use ($actor, $post, $data, $title, $excerpt, $body, $uuid, $slug, $category): NewsPost {
            if ($post === null) {
                $post = new NewsPost;
                $post->uuid = $uuid;
                $post->author_id = $actor->getKey();
            }

            $post->slug = $slug;
            $post->replaceTranslations('title', $title);
            if ($excerpt === []) {
                $post->forgetTranslations('excerpt', asNull: true);
            } else {
                $post->replaceTranslations('excerpt', $excerpt);
            }

            $post->replaceTranslations('body', $body);
            $post->category = $category instanceof NewsCategory ? $category : NewsCategory::from((string) $category);
            $post->published_at = $this->date($data['published_at'] ?? null);
            $post->is_featured = (bool) ($data['is_featured'] ?? false);
            $post->save();

            return $post;
        });

        ContentVersion::bump();

        return $saved;
    }

    /**
     * Publishes the article now (a draft or a scheduled one).
     */
    public function publish(User $actor, NewsPost $post): NewsPost
    {
        Gate::forUser($actor)->authorize('publish', $post);

        if (! $post->isPublished()) {
            $post->published_at = now();
            $post->save();
            ContentVersion::bump();
        }

        return $post;
    }

    /**
     * Back to draft (no publication date).
     */
    public function unpublish(User $actor, NewsPost $post): NewsPost
    {
        Gate::forUser($actor)->authorize('publish', $post);

        if ($post->published_at !== null) {
            $post->published_at = null;
            $post->save();
            ContentVersion::bump();
        }

        return $post;
    }

    /**
     * Whether a slug is used by another article (trashed included).
     */
    public function slugTaken(string $slug, ?NewsPost $except = null): bool
    {
        return NewsPost::withTrashed()
            ->where('slug', $slug)
            ->when($except?->exists, fn ($query) => $query->whereKeyNot($except?->getKey()))
            ->exists();
    }

    /**
     * @param  array<string, string>  $title
     */
    private function slug(mixed $entered, array $title, ?NewsPost $post, string $uuid): string
    {
        $max = (int) config('asr.news.slug_max', 160);
        $entered = is_string($entered) ? Str::lower(trim($entered)) : '';

        if ($entered !== '') {
            if (mb_strlen($entered) > $max || preg_match(self::SLUG_PATTERN, $entered) !== 1) {
                throw NewsException::because('slug_invalid');
            }

            if ($this->slugTaken($entered, $post)) {
                throw NewsException::because('slug_taken');
            }

            return $entered;
        }

        if ($post !== null && $post->slug !== '') {
            return $post->slug;
        }

        $base = '';

        foreach ([Locale::Fr->value, Locale::En->value] as $locale) {
            $base = trim(Str::limit(Str::slug($title[$locale] ?? ''), $max - 4, ''), '-');

            if ($base !== '') {
                break;
            }
        }

        if ($base === '') {
            $base = 'news-'.Str::lower(substr(str_replace('-', '', $uuid), 0, 8));
        }

        $slug = $base;

        for ($suffix = 2; $this->slugTaken($slug, $post); $suffix++) {
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }

    /**
     * Non-empty translations of the supported locales, cleaned.
     *
     * @param  callable(string): string  $clean
     * @return array<string, string>
     */
    private function translations(mixed $values, callable $clean): array
    {
        if (! is_array($values)) {
            $values = is_string($values) ? [Locale::Ar->value => $values] : [];
        }

        $translations = [];

        foreach (Locale::cases() as $locale) {
            $value = $values[$locale->value] ?? null;

            if (! is_string($value)) {
                continue;
            }

            $value = $clean($value);

            if (trim($value) !== '') {
                $translations[$locale->value] = $value;
            }
        }

        return $translations;
    }

    private function date(mixed $value): ?Carbon
    {
        if ($value instanceof CarbonInterface) {
            return Carbon::instance($value);
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value);
    }
}
