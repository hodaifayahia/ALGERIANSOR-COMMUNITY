<?php

namespace App\Http\Controllers\Partners;

use App\Http\Controllers\Controller;
use App\Models\Agreement;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloads the signed copy of an agreement from the private disk (Phase 8 contract §7, §8.3): the media by UUID
 * (agreement signed documents only), its agreement (trashed ones excluded), 404 unless AgreementPolicy::downloadDocument
 * allows it (registry viewers, or the partner of the agreement's organisation). Throttled by `agreement-files`.
 */
class AgreementFileController extends Controller
{
    public function __invoke(Request $request, string $media): Response
    {
        $file = Media::query()
            ->where('uuid', $media)
            ->where('model_type', (new Agreement)->getMorphClass())
            ->where('collection_name', Agreement::DOCUMENT_COLLECTION)
            ->first();

        $agreement = $file !== null ? Agreement::query()->whereKey($file->model_id)->first() : null;
        $user = $request->user();

        abort_if($file === null || $agreement === null || $user === null || ! $user->can('downloadDocument', $agreement), 404);

        $response = $file->toResponse($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
