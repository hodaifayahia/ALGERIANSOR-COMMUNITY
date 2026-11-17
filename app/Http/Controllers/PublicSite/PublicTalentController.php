<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Campus\CampusParticipation;
use App\Support\Talents\TalentDirectory;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public talents page `/talents` in the three locales (Phase 8 contract §8.3, ADR P8-B): only profiles whose owner chose
 * `public` with consent, without contact data or files; 404 while the `talents` module is off. The payload never
 * depends on the viewer.
 */
class PublicTalentController extends Controller
{
    public function index(TalentDirectory $directory): Response
    {
        abort_unless(CampusParticipation::featureOn('talents'), 404);

        return Inertia::render('talents/Index', [
            'talents' => $directory->publicCards((int) config('asr.talents.public_limit', 48)),
        ]);
    }
}
