<?php

namespace App\Filament\Admin\Resources\News\Pages;

use App\Filament\Admin\Resources\News\Actions\NewsPostActions;
use App\Filament\Admin\Resources\News\NewsPostResource;
use App\Models\NewsPost;
use App\Support\News\NewsException;
use App\Support\News\NewsService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Edits a news article through NewsService; header actions publish now / unpublish, view on site, delete, restore
 * and permanent deletion (each authorised by NewsPostPolicy).
 */
class EditNewsPost extends EditRecord
{
    protected static string $resource = NewsPostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            NewsPostActions::viewOnSite(),
            NewsPostActions::publish(),
            NewsPostActions::unpublish(),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof NewsPost) {
            throw new LogicException('The news form edits news articles.');
        }

        try {
            return app(NewsService::class)->save(CreateNewsPost::actor(), $record, $data);
        } catch (NewsException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
            $this->halt();
        }

        throw new LogicException('Unreachable: the page halted.');
    }
}
