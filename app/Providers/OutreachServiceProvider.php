<?php

namespace App\Providers;

use App\Models\Agreement;
use App\Models\Badge;
use App\Models\Certificate;
use App\Models\Comment;
use App\Models\EventRegistration;
use App\Models\NewsletterIssue;
use App\Models\NewsPost;
use App\Models\PointEntry;
use App\Models\Project;
use App\Models\TalentProfile;
use App\Models\VolunteerHour;
use App\Observers\Recognition\CommentObserver;
use App\Observers\Recognition\EventRegistrationObserver;
use App\Observers\Recognition\ProjectObserver;
use App\Observers\Recognition\VolunteerHourObserver;
use App\Policies\AgreementPolicy;
use App\Policies\BadgePolicy;
use App\Policies\CertificatePolicy;
use App\Policies\NewsletterIssuePolicy;
use App\Policies\NewsPostPolicy;
use App\Policies\PointEntryPolicy;
use App\Policies\TalentProfilePolicy;
use App\Support\News\NewsFeaturedProvider;
use App\Support\PublicSite\Featured\FeaturedContent;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Wiring of the outreach modules (Phase 8 contract §5.2, §6, §8.3): talents, the agreements registry, news and the
 * newsletter, recognition (points, badges) and certificates. The policies, the private file and verification limiters,
 * the points observers of the existing modules and the live news items of the home page.
 */
class OutreachServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(TalentProfile::class, TalentProfilePolicy::class);
        Gate::policy(Agreement::class, AgreementPolicy::class);
        Gate::policy(NewsPost::class, NewsPostPolicy::class);
        Gate::policy(NewsletterIssue::class, NewsletterIssuePolicy::class);
        Gate::policy(PointEntry::class, PointEntryPolicy::class);
        Gate::policy(Badge::class, BadgePolicy::class);
        Gate::policy(Certificate::class, CertificatePolicy::class);

        RateLimiter::for('talent-files', fn (Request $request): Limit => Limit::perMinute(
            max(1, (int) config('asr.talents.limits.downloads_per_minute', 60)),
        )->by('talent-files|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('agreement-files', fn (Request $request): Limit => Limit::perMinute(
            max(1, (int) config('asr.agreements.limits.downloads_per_minute', 60)),
        )->by('agreement-files|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('certificate-verify', fn (Request $request): Limit => Limit::perMinute(
            max(1, (int) config('asr.certificates.verify_per_minute', 30)),
        )->by('certificate-verify|'.$request->ip()));

        // Points are written after commit by observers of the existing modules (ADR P8-H), never by their services.
        EventRegistration::observe(EventRegistrationObserver::class);
        VolunteerHour::observe(VolunteerHourObserver::class);
        Project::observe(ProjectObserver::class);
        Comment::observe(CommentObserver::class);

        $this->app->make(FeaturedContent::class)->extend(FeaturedContent::NEWS, NewsFeaturedProvider::class);
    }
}
