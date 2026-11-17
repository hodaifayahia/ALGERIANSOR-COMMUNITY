<?php

namespace App\Filament\Admin\Resources\Newsletter\Pages;

use App\Filament\Admin\Resources\Newsletter\NewsletterIssueResource;
use App\Models\NewsletterIssue;
use App\Support\Newsletter\NewsletterSender;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Edits a draft issue (NewsletterIssuePolicy::update refuses any other status) through NewsletterSender::saveDraft.
 */
class EditNewsletterIssue extends EditRecord
{
    protected static string $resource = NewsletterIssueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof NewsletterIssue) {
            throw new LogicException('The newsletter form edits newsletter issues.');
        }

        return app(NewsletterSender::class)->saveDraft(CreateNewsletterIssue::actor(), $record, $data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
