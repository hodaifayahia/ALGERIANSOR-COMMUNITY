<?php

namespace App\Http\Controllers\Incubator;

use App\Http\Controllers\Controller;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloads an MFI stage-submission evidence file from the private disk (Phase 7 contract §7, §8.3): the media by UUID
 * (evidence only), its submission and journey loaded through the scoped query, 404 unless the member can view the
 * journey. Throttled by `incubator-files`.
 */
class IncubatorFileController extends Controller
{
    public function __invoke(Request $request, string $media): Response
    {
        $file = Media::query()
            ->where('uuid', $media)
            ->where('model_type', (new MfiStageSubmission)->getMorphClass())
            ->where('collection_name', MfiStageSubmission::EVIDENCE_COLLECTION)
            ->first();

        $submission = $file !== null ? MfiStageSubmission::query()->whereKey($file->model_id)->first() : null;
        $journey = $submission !== null ? MfiJourney::query()->whereKey($submission->mfi_journey_id)->first() : null;
        $user = $request->user();

        abort_if($file === null || $journey === null || $user === null || ! $user->can('view', $journey), 404);

        $response = $file->toResponse($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
