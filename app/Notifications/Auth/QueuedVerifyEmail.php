<?php

namespace App\Notifications\Auth;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

/**
 * Laravel's e-mail verification link, queued once the surrounding transaction has committed (master prompt §13,
 * queued e-mails): a slow or unavailable mail server no longer fails the registration or the resend that sends it.
 * Sent by User::sendEmailVerificationNotification(). (An e-mail change on the profile page is confirmed through
 * Filament's VerifyEmailChange instead.)
 *
 * The text comes from VerifyEmail::toMailUsing() (FortifyServiceProvider), which applies to this subclass too. The
 * signed link is built by the queue worker, so the worker must run with the same APP_URL as the web server.
 */
class QueuedVerifyEmail extends VerifyEmail implements ShouldQueueAfterCommit
{
    use Queueable;
}
