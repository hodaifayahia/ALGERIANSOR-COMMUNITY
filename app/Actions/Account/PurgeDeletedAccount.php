<?php

namespace App\Actions\Account;

use App\Console\Commands\PurgePartnerApplicationsCommand;
use App\Console\Commands\PurgePublicDataCommand;
use App\Models\Activity;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\PartnerApplication;
use App\Models\Testimonial;
use App\Models\User;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use App\Notifications\Community\BestAnswerChosen;
use App\Notifications\Community\ContentAutoHidden;
use App\Notifications\Community\MembershipApproved;
use App\Notifications\Community\MembershipRequested;
use App\Notifications\Community\MentionedInContent;
use App\Notifications\Community\NewCommentOnPost;
use App\Notifications\Community\NewReplyToComment;
use App\Notifications\Community\SpaceInvitationReceived;
use App\Notifications\Incubator\MentorChosen;
use App\Notifications\Incubator\StageSubmitted;
use App\Notifications\Projects\ProjectMemberAdded;
use App\Notifications\Volunteering\VolunteerHoursSubmitted;
use App\Notifications\Volunteering\VolunteerSignedUp;
use App\Support\Announcements\AnnouncementEraser;
use App\Support\Certificates\CertificateEraser;
use App\Support\Community\CommunityEraser;
use App\Support\Events\EventEraser;
use App\Support\Incubator\IncubatorEraser;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Messaging\MessagingEraser;
use App\Support\Projects\ProjectEraser;
use App\Support\Recognition\RecognitionEraser;
use App\Support\Talents\TalentEraser;
use App\Support\Volunteering\VolunteeringEraser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * Erases a soft-deleted account for good (PurgeDeletedAccountsCommand): profile photo files, API tokens,
 * the member's notifications and those other members received about the account, sessions and password
 * reset tokens, the activity log entries about the member, the partner application that created the account,
 * the member's testimonials, contact messages and newsletter address (Phase 3), then the account itself (the profile, causes, passkeys and organisation memberships follow through their
 * foreign keys, roles through spatie/laravel-permission).
 *
 * Activity log entries the member made on other records are kept for the audit trail, without the
 * member: their causer is set to null.
 */
class PurgeDeletedAccount
{
    /**
     * Database notifications sent to other members about an account (the administrators' "awaiting
     * approval" entry). Their payload names the member and carries the account's public UUID (the link
     * to the member's page and `viewData.member_uuid`), which is how the purge finds them. The community
     * notifications (Phase 4) carry `viewData.actor_uuid` (ContentAutoHidden: the content author's UUID).
     *
     * @var list<string>
     */
    private const array NOTIFICATIONS_ABOUT_THE_ACCOUNT = [
        NewTeacherAwaitingApproval::class,
        // Community (Phase 4): they carry `viewData.actor_uuid` of the member who acted.
        MentionedInContent::class,
        NewCommentOnPost::class,
        NewReplyToComment::class,
        BestAnswerChosen::class,
        MembershipRequested::class,
        MembershipApproved::class,
        SpaceInvitationReceived::class,
        ContentAutoHidden::class,
        // Volunteering (Phases 5-6, ADR P56-M): sent to the supervisor about the volunteer (viewData.actor_uuid).
        VolunteerHoursSubmitted::class,
        VolunteerSignedUp::class,
        // Projects and incubator (Phase 7, ADR P7-H): they carry `viewData.actor_uuid` of the member who acted.
        ProjectMemberAdded::class,
        StageSubmitted::class,
        MentorChosen::class,
    ];

    /**
     * Runs unrestricted: the purge must reach every activity entry and notification of the account whatever the
     * institution view of whoever triggers it (a national administrator switched to one institution, the console).
     *
     * @throws LogicException when the account is not soft-deleted
     */
    public function handle(User $user): void
    {
        if (! $user->trashed()) {
            throw new LogicException('Only deleted accounts can be purged.');
        }

        CurrentInstitution::instance()->runUnrestricted(function () use ($user): void {
            $this->purge($user);
        });
    }

    private function purge(User $user): void
    {
        $testimonials = Testimonial::withTrashed()->where('user_id', $user->getKey())->get();

        // Outreach (Phase 8 contract §10) first, before the campus erasers trigger the points observers: the talent
        // profile with its files, the points ledger and held badges, and the certificates (verification then answers
        // "not found"). Authored agreements, news and newsletter issues stay, with a null author.
        app(TalentEraser::class)->erase($user);
        app(RecognitionEraser::class)->erase($user);
        app(CertificateEraser::class)->erase($user);

        // Community content first (Phase 4, ADR P4-O): posts with their attachments, comments, reactions, votes,
        // bookmarks, memberships and reports.
        app(CommunityEraser::class)->eraseMember($user);

        // Campus data (Phases 5-6, ADR P56-M): messages with their files, participations and blocks; announcement reads;
        // event registrations; volunteer rows and hours. Authored announcements, organised events and supervised
        // initiatives stay, with a null author.
        app(MessagingEraser::class)->eraseMember($user);
        app(AnnouncementEraser::class)->eraseMember($user);
        app(EventEraser::class)->eraseMember($user);
        app(VolunteeringEraser::class)->eraseMember($user);

        // Projects and incubator (Phase 7, ADR P7-H): team rows (lead promotion or project removal), votes, the
        // journey and the pitch scores given. Reviews and feedback written stay, with a null author.
        app(ProjectEraser::class)->eraseMember($user);
        app(IncubatorEraser::class)->eraseMember($user);

        // Files cannot be rolled back: remove the photos (originals and conversions) and the testimonials' consent
        // documents before the database work.
        $user->deleteAllMedia();
        $testimonials->each(fn (Testimonial $testimonial) => $testimonial->deleteAllMedia());

        DB::transaction(function () use ($user, $testimonials): void {
            $this->erasePublicSiteData($user, $testimonials);

            $morphClass = $user->getMorphClass();
            $userId = $user->getKey();

            Activity::query()
                ->where('causer_type', $morphClass)
                ->where('causer_id', $userId)
                ->update(['causer_type' => null, 'causer_id' => null]);

            Activity::query()
                ->where('subject_type', $morphClass)
                ->where('subject_id', $userId)
                ->delete();

            // API devices (Phase 9) first, then every access token (the FKs would cascade too).
            $user->devices()->delete();
            $user->tokens()->delete();
            $user->notifications()->delete();
            $this->deleteNotificationsAboutTheAccount($user);

            DB::table('sessions')->where('user_id', $userId)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            $this->erasePartnerApplications($user);

            // The account is gone for good: do not log one last entry carrying its name and e-mail.
            $user->disableLogging();
            $user->forceDelete();
        });
    }

    /**
     * The "Become a partner" applications that led to a partner account hold the contact person's name, e-mail,
     * phone and message: they are erased with the account (Law 18-07 right to erasure) by the retention command's
     * PurgePartnerApplicationsCommand::eraseApplication(), with their audit entries and the reviewers' bell entries.
     * The organisation stays, with its own audit trail.
     */
    private function erasePartnerApplications(User $user): void
    {
        PartnerApplication::withTrashed()
            ->where('user_id', $user->getKey())
            ->get()
            ->each(fn (PartnerApplication $application) => PurgePartnerApplicationsCommand::eraseApplication($application));
    }

    /**
     * What the member left on the public site (Law 18-07, Phase 3 contract §8.5): their testimonials (with their audit
     * entries), and the contact messages and newsletter address linked to the account or written with its e-mail
     * address (compared without case).
     *
     * @param  EloquentCollection<int, Testimonial>  $testimonials
     */
    private function erasePublicSiteData(User $user, EloquentCollection $testimonials): void
    {
        $email = Str::lower((string) $user->email);

        $testimonials->each(function (Testimonial $testimonial): void {
            Activity::query()
                ->where('subject_type', $testimonial->getMorphClass())
                ->where('subject_id', $testimonial->getKey())
                ->delete();

            activity()->withoutLogging(fn () => $testimonial->forceDelete());
        });

        ContactMessage::withTrashed()
            ->where(fn (Builder $query): Builder => $query
                ->where('user_id', $user->getKey())
                ->when($email !== '', fn (Builder $byEmail): Builder => $byEmail->orWhereRaw('lower(email) = ?', [$email])))
            ->get()
            ->each(fn (ContactMessage $message) => PurgePublicDataCommand::erase($message));

        NewsletterSubscriber::query()
            ->where(fn (Builder $query): Builder => $query
                ->where('user_id', $user->getKey())
                ->when($email !== '', fn (Builder $byEmail): Builder => $byEmail->orWhere('email', $email)))
            ->delete();
    }

    /**
     * The notifications other members received about the account, whoever they were sent to. The UUID is
     * checked first: an empty or malformed value would turn the LIKE pattern into a match-all.
     */
    private function deleteNotificationsAboutTheAccount(User $user): void
    {
        if (! Str::isUuid($user->uuid)) {
            return;
        }

        DatabaseNotification::query()
            ->whereIn('type', self::NOTIFICATIONS_ABOUT_THE_ACCOUNT)
            ->where('data', 'like', '%'.$user->uuid.'%')
            ->delete();
    }
}
