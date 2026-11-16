<?php

namespace App\Actions\Account;

use RuntimeException;

/**
 * Thrown by DeleteAccount when an account must not be deleted (the message is translated).
 */
class AccountDeletionRefused extends RuntimeException
{
    public static function lastAdministrator(): self
    {
        return new self(__('privacy.delete.last_admin.body'));
    }
}
