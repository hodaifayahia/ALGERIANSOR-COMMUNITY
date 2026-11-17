<?php

namespace App\Filament\Admin\Resources\News\Pages;

use App\Filament\Admin\Resources\News\NewsPostResource;
use App\Models\User;
use App\Support\News\NewsException;
use App\Support\News\NewsService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Creates a news article through NewsService (slug rules, sanitized bodies, author = the actor); the cover is saved
 * by the form's media field afterwards.
 */
class CreateNewsPost extends CreateRecord
{
    protected static string $resource = NewsPostResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(NewsService::class)->save(self::actor(), null, $data);
        } catch (NewsException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
            $this->halt();
        }

        throw new LogicException('Unreachable: the page halted.');
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }

    public static function actor(): User
    {
        $actor = Filament::auth()->user();

        if (! $actor instanceof User) {
            throw new LogicException('Writing news needs a signed-in member.');
        }

        return $actor;
    }
}
