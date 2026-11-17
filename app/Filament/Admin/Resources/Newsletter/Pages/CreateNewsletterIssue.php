<?php

namespace App\Filament\Admin\Resources\Newsletter\Pages;

use App\Filament\Admin\Resources\Newsletter\NewsletterIssueResource;
use App\Models\User;
use App\Support\Newsletter\NewsletterSender;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Composes a draft issue through NewsletterSender::saveDraft (sanitized body, creator = the actor), then opens its
 * send page.
 */
class CreateNewsletterIssue extends CreateRecord
{
    protected static string $resource = NewsletterIssueResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(NewsletterSender::class)->saveDraft(self::actor(), null, $data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    public static function actor(): User
    {
        $actor = Filament::auth()->user();

        if (! $actor instanceof User) {
            throw new LogicException('The newsletter needs a signed-in administrator.');
        }

        return $actor;
    }
}
