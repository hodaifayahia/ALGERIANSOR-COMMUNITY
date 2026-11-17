<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Initiative;
use App\Models\InitiativeSession;
use App\Models\InitiativeVolunteer;
use App\Models\Message;
use App\Models\MessageDeletion;
use App\Models\NotificationPreference;
use App\Models\UserBlock;
use App\Models\VolunteerHour;
use App\Policies\AnnouncementPolicy;
use App\Policies\AnnouncementReadPolicy;
use App\Policies\ConversationParticipantPolicy;
use App\Policies\ConversationPolicy;
use App\Policies\EventPolicy;
use App\Policies\EventRegistrationPolicy;
use App\Policies\InitiativePolicy;
use App\Policies\InitiativeSessionPolicy;
use App\Policies\InitiativeVolunteerPolicy;
use App\Policies\MessageDeletionPolicy;
use App\Policies\MessagePolicy;
use App\Policies\NotificationPreferencePolicy;
use App\Policies\UserBlockPolicy;
use App\Policies\VolunteerHourPolicy;
use App\Support\Events\PublicEventsProvider;
use App\Support\Messaging\MessagingAccess;
use App\Support\PublicSite\Featured\FeaturedContent;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Wiring of the campus modules (Phases 5-6 contract §5, §8.4): messaging, notifications, announcements, events,
 * volunteering and calendar. The scoped MessagingAccess (blocks and contexts memoised per request or job), the
 * policies, the download limiters and the public events provider of the `featured_now.events` slot.
 */
class CampusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(MessagingAccess::class);
    }

    public function boot(): void
    {
        Gate::policy(Conversation::class, ConversationPolicy::class);
        Gate::policy(ConversationParticipant::class, ConversationParticipantPolicy::class);
        Gate::policy(Message::class, MessagePolicy::class);
        Gate::policy(MessageDeletion::class, MessageDeletionPolicy::class);
        Gate::policy(UserBlock::class, UserBlockPolicy::class);
        Gate::policy(NotificationPreference::class, NotificationPreferencePolicy::class);
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        Gate::policy(AnnouncementRead::class, AnnouncementReadPolicy::class);
        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(EventRegistration::class, EventRegistrationPolicy::class);
        Gate::policy(Initiative::class, InitiativePolicy::class);
        Gate::policy(InitiativeSession::class, InitiativeSessionPolicy::class);
        Gate::policy(InitiativeVolunteer::class, InitiativeVolunteerPolicy::class);
        Gate::policy(VolunteerHour::class, VolunteerHourPolicy::class);

        RateLimiter::for('messaging-files', fn (Request $request): Limit => Limit::perMinute(
            max(1, (int) config('asr.messaging.limits.downloads_per_minute', 60)),
        )->by('messaging-files|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('announcement-files', fn (Request $request): Limit => Limit::perMinute(
            max(1, (int) config('asr.announcements.downloads_per_minute', 60)),
        )->by('announcement-files|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->app->make(FeaturedContent::class)->extend(FeaturedContent::EVENTS, PublicEventsProvider::class);
    }
}
