<?php

namespace App\Providers;

use App\Models\LeanCanvas;
use App\Models\MfiFeedback;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\PitchScore;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectReview;
use App\Models\ProjectVote;
use App\Policies\LeanCanvasPolicy;
use App\Policies\MfiFeedbackPolicy;
use App\Policies\MfiJourneyPolicy;
use App\Policies\MfiStageSubmissionPolicy;
use App\Policies\PitchDayPolicy;
use App\Policies\PitchEntryPolicy;
use App\Policies\PitchScorePolicy;
use App\Policies\ProjectMemberPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\ProjectReviewPolicy;
use App\Policies\ProjectVotePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Wiring of the projects modules (Phase 7 contract §5.2, §8.3): SRFP projects, the MFI incubator and pitch days. The
 * policies and the private file download limiters.
 */
class ProjectsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(ProjectMember::class, ProjectMemberPolicy::class);
        Gate::policy(ProjectReview::class, ProjectReviewPolicy::class);
        Gate::policy(ProjectVote::class, ProjectVotePolicy::class);
        Gate::policy(MfiJourney::class, MfiJourneyPolicy::class);
        Gate::policy(LeanCanvas::class, LeanCanvasPolicy::class);
        Gate::policy(MfiStageSubmission::class, MfiStageSubmissionPolicy::class);
        Gate::policy(MfiFeedback::class, MfiFeedbackPolicy::class);
        Gate::policy(PitchDay::class, PitchDayPolicy::class);
        Gate::policy(PitchEntry::class, PitchEntryPolicy::class);
        Gate::policy(PitchScore::class, PitchScorePolicy::class);

        RateLimiter::for('project-files', fn (Request $request): Limit => Limit::perMinute(
            max(1, (int) config('asr.projects.limits.downloads_per_minute', 60)),
        )->by('project-files|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('incubator-files', fn (Request $request): Limit => Limit::perMinute(
            max(1, (int) config('asr.incubator.limits.downloads_per_minute', 60)),
        )->by('incubator-files|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }
}
