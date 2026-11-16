<?php

namespace App\Console\Commands;

use App\Actions\Account\PurgeDeletedAccount;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

/**
 * Daily (routes/console.php): erase the accounts deleted more than `asr.privacy.account_purge_after_days`
 * days ago (Law 18-07). Until then an administrator can still restore a deleted account.
 */
#[Signature('asr:purge-deleted-accounts')]
#[Description('Permanently erase accounts deleted more than asr.privacy.account_purge_after_days days ago')]
class PurgeDeletedAccountsCommand extends Command
{
    public function handle(PurgeDeletedAccount $purgeDeletedAccount): int
    {
        $retentionDays = max(0, (int) config('asr.privacy.account_purge_after_days'));
        $cutoff = now()->subDays($retentionDays);
        $purged = 0;

        User::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->chunkById(100, function (Collection $users) use ($purgeDeletedAccount, &$purged): void {
                foreach ($users as $user) {
                    $purgeDeletedAccount->handle($user);
                    $purged++;
                }
            });

        $this->components->info(sprintf(
            'Purged %d account(s) deleted before %s (retention: %d days).',
            $purged,
            $cutoff->toDateTimeString(),
            $retentionDays,
        ));

        return self::SUCCESS;
    }
}
