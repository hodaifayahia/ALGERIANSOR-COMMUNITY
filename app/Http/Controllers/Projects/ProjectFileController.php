<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloads an SRFP project attachment from the private disk (Phase 7 contract §7, §8.3): the media by UUID (project
 * attachments only), its project loaded through the scoped query, 404 unless ProjectPolicy::downloadAttachments allows
 * it (team, assigned reviewers, committee). Throttled by `project-files`.
 */
class ProjectFileController extends Controller
{
    public function __invoke(Request $request, string $media): Response
    {
        $file = Media::query()
            ->where('uuid', $media)
            ->where('model_type', (new Project)->getMorphClass())
            ->where('collection_name', Project::ATTACHMENTS_COLLECTION)
            ->first();

        $project = $file !== null ? Project::query()->whereKey($file->model_id)->first() : null;
        $user = $request->user();

        abort_if($file === null || $project === null || $user === null || ! $user->can('downloadAttachments', $project), 404);

        $response = $file->toResponse($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
