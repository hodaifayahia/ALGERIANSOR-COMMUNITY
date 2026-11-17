<?php

namespace App\Http\Resources\V1;

use App\Support\Community\ContentSanitizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * One database notification for the mobile API (Phase 9 contract §8.3), mapped from Filament's database message
 * (`title`, `body`, `actions`, `viewData.category`): plain-text body and the first action URL, kept only when it
 * points at this application.
 *
 * @mixin DatabaseNotification
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var DatabaseNotification $notification */
        $notification = $this->resource;

        /** @var array<string, mixed> $data */
        $data = is_array($notification->data) ? $notification->data : [];
        $category = Arr::get($data, 'viewData.category');
        $title = Arr::get($data, 'title');
        $body = Arr::get($data, 'body');

        return [
            'id' => $notification->getKey(),
            'category' => is_string($category) ? $category : null,
            'title' => is_string($title) ? self::plainText($title) : '',
            'body' => is_string($body) ? self::plainText($body) : null,
            'url' => self::firstActionUrl($data),
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }

    private static function plainText(string $value): string
    {
        return app(ContentSanitizer::class)->toPlainText(Str::markdown($value, ['html_input' => 'strip']));
    }

    /**
     * The URL of the first action that has one, absolute, when it belongs to this application.
     *
     * @param  array<string, mixed>  $data
     */
    private static function firstActionUrl(array $data): ?string
    {
        $actions = $data['actions'] ?? [];

        if (! is_array($actions)) {
            return null;
        }

        foreach ($actions as $action) {
            $url = is_array($action) ? ($action['url'] ?? null) : null;

            if (is_string($url) && $url !== '') {
                return self::sameOrigin($url);
            }
        }

        return null;
    }

    private static function sameOrigin(string $url): ?string
    {
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return url($url);
        }

        $app = parse_url(url('/'));
        $target = parse_url($url);

        if (! is_array($app) || ! is_array($target)) {
            return null;
        }

        $sameOrigin = ($target['scheme'] ?? null) === ($app['scheme'] ?? null)
            && Str::lower($target['host'] ?? '') === Str::lower($app['host'] ?? '')
            && ($target['port'] ?? null) === ($app['port'] ?? null);

        return $sameOrigin ? $url : null;
    }
}
