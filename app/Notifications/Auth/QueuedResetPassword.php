<?php

namespace App\Notifications\Auth;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

/**
 * Laravel's password reset link, queued once the surrounding transaction has committed (master prompt §13, queued
 * e-mails): a slow or unavailable mail server no longer fails the request that sends it. Sent by
 * User::sendPasswordResetNotification() (forgot-password page, admin "send a reset link", accounts created without
 * a password).
 *
 * The queued job carries the plain reset token (the database keeps only its hash), so it is encrypted. The text
 * comes from ResetPassword::toMailUsing() (FortifyServiceProvider), which applies to this subclass too; the link is
 * built by the queue worker with APP_URL.
 */
class QueuedResetPassword extends ResetPassword implements ShouldBeEncrypted, ShouldQueueAfterCommit
{
    use Queueable;
}
