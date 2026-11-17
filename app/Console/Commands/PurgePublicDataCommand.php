<?php

namespace App\Console\Commands;

use App\Enums\ContactMessageStatus;
use App\Models\Activity;
use App\Models\ContactMessage;
use App\Models\ConversionEvent;
use App\Models\NewsletterSubscriber;
use App\Notifications\PublicSite\NewContactMessage;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * `asr:purge-public-data` (Phase 3 contract §8.4, Law 18-07), daily at 03:30 (routes/console.php): nothing collected
 * by the public site is kept forever.
 *
 * - newsletter addresses never confirmed, `asr.privacy.newsletter_pending_days` days after the last request;
 * - contact messages answered, closed or marked as spam, `asr.privacy.contact_retention_days` days after they arrived;
 * - open contact messages (new, in progress), after twice that period;
 * - contact messages in the trash, `asr.privacy.contact_trash_days` days after their deletion;
 * - conversion events, `asr.privacy.conversion_retention_days` days after they were counted.
 *
 * Erasing a contact message also erases its audit entries and the bell entries about it. Runs unrestricted: this data
 * is platform-level.
 */
#[Signature('asr:purge-public-data')]
#[Description('Erase public-site personal data whose retention period is over (newsletter, contact messages, conversion events).')]
class PurgePublicDataCommand extends Command
{
    public function handle(): int
    {
        $counts = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
            'newsletter' => $this->purgePendingSubscribers(),
            'handled' => $this->eraseMessages(ContactMessage::withTrashed()
                ->whereIn('status', [ContactMessageStatus::Answered->value, ContactMessageStatus::Closed->value, ContactMessageStatus::Spam->value])
                ->where('created_at', '<', $this->cutoff('asr.privacy.contact_retention_days'))),
            'open' => $this->eraseMessages(ContactMessage::withTrashed()
                ->whereIn('status', [ContactMessageStatus::New->value, ContactMessageStatus::InProgress->value])
                ->where('created_at', '<', $this->cutoff('asr.privacy.contact_retention_days', factor: 2))),
            'trashed' => $this->eraseMessages(ContactMessage::onlyTrashed()
                ->where('deleted_at', '<', $this->cutoff('asr.privacy.contact_trash_days'))),
            'conversions' => ConversionEvent::query()
                ->where('created_at', '<', $this->cutoff('asr.privacy.conversion_retention_days'))
                ->delete(),
        ]);

        $this->components->info(sprintf(
            'Public site data: %d unconfirmed newsletter addresses, %d handled contact messages, %d open contact messages, %d trashed contact messages, %d conversion events erased.',
            $counts['newsletter'],
            $counts['handled'],
            $counts['open'],
            $counts['trashed'],
            $counts['conversions'],
        ));

        return self::SUCCESS;
    }

    /**
     * Pending addresses whose last request (`consented_at`, renewed when the e-mail is sent again) is too old.
     */
    protected function purgePendingSubscribers(): int
    {
        return NewsletterSubscriber::query()
            ->pending()
            ->where('consented_at', '<', $this->cutoff('asr.privacy.newsletter_pending_days'))
            ->delete();
    }

    /**
     * Force-deletes the messages with their audit entries and the bell entries about them.
     *
     * @param  Builder<ContactMessage>  $query
     */
    protected function eraseMessages(Builder $query): int
    {
        $erased = 0;

        $query->chunkById(100, function (Collection $messages) use (&$erased): void {
            foreach ($messages as $message) {
                self::erase($message);
                $erased++;
            }
        });

        return $erased;
    }

    /**
     * Erases one contact message for good: audit entries, the readers' bell entries (NewContactMessage keeps the
     * message's UUID in `viewData.contact_message_uuid`), then the row, without logging a last entry. Shared with the
     * account purge (App\Actions\Account\PurgeDeletedAccount).
     */
    public static function erase(ContactMessage $message): void
    {
        Activity::query()
            ->withoutGlobalScopes()
            ->where('subject_type', $message->getMorphClass())
            ->where('subject_id', $message->getKey())
            ->delete();

        DB::table('notifications')
            ->where('type', NewContactMessage::class)
            ->where('data->viewData->'.NewContactMessage::UUID_KEY, $message->uuid)
            ->delete();

        activity()->withoutLogging(fn () => $message->forceDelete());
    }

    protected function cutoff(string $configKey, int $factor = 1): Carbon
    {
        return now()->subDays(max(0, (int) config($configKey)) * $factor);
    }
}
