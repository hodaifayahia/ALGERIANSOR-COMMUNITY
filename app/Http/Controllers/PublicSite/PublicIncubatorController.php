<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Enums\Locale;
use App\Enums\MfiStage;
use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Support\Incubator\PublicIncubator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public incubator page `/incubator` in the three locales (Phase 7 contract §8.3, ADR P7-G): the five stages and the
 * public winners of closed pitch days of the public institution, without personal names. The payload never depends on
 * the viewer.
 */
class PublicIncubatorController extends Controller
{
    public function index(PublicIncubator $incubator): Response
    {
        $locale = Locale::tryFrom(app()->getLocale()) ?? Locale::default();

        return Inertia::render('incubator/Index', [
            'stages' => array_map(fn (MfiStage $stage): array => [
                'value' => $stage->value,
                'label' => $stage->getLabel(),
            ], MfiStage::cases()),
            'winners' => $incubator->winners(
                Institution::primaryId(),
                $locale,
                (int) config('asr.incubator.public_limit', 24),
            ),
        ]);
    }
}
