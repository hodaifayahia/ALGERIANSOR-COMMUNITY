<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Enums\Locale;
use App\Enums\ProjectCategory;
use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Support\Campus\CampusParticipation;
use App\Support\Projects\PublicProjects;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public SRFP showcase `/projects` in the three locales (Phase 7 contract §8.3, ADR P7-G): public showcased projects
 * of the public institution (PublicProjects), without personal names; 404 while the `projects` module is off. The
 * payload never depends on the viewer.
 */
class PublicProjectController extends Controller
{
    public function index(PublicProjects $projects): Response
    {
        abort_unless(CampusParticipation::featureOn('projects'), 404);

        $locale = Locale::tryFrom(app()->getLocale()) ?? Locale::default();

        return Inertia::render('projects/Index', [
            'projects' => $projects->cards(Institution::primaryId(), $locale, (int) config('asr.projects.public_limit', 24)),
            'categories' => ProjectCategory::options(),
        ]);
    }
}
