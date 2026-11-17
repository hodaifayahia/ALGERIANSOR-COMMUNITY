<?php

namespace App\Http\Controllers\Talents;

use App\Http\Controllers\Controller;
use App\Models\TalentProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloads a talent portfolio file from the private disk (Phase 8 contract §7, §8.3): the media by UUID (portfolio
 * files only), its profile read through TalentProfile::visibleTo() (partners across institutions), 404 unless
 * TalentProfilePolicy::downloadPortfolio allows it. Throttled by `talent-files`.
 */
class TalentFileController extends Controller
{
    public function __invoke(Request $request, string $media): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 404);

        $file = Media::query()
            ->where('uuid', $media)
            ->where('model_type', (new TalentProfile)->getMorphClass())
            ->where('collection_name', TalentProfile::PORTFOLIO_COLLECTION)
            ->first();

        $profile = $file !== null
            ? TalentProfile::query()->visibleTo($user)->whereKey($file->model_id)->first()
            : null;

        abort_if($file === null || $profile === null || ! $user->can('downloadPortfolio', $profile), 404);

        $response = $file->toResponse($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
