<?php

namespace App\Http\Controllers\Announcements;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloads an announcement attachment from the private disk (Phases 5-6 contract §7, §8.4): the media by UUID
 * (announcement attachments only), its announcement loaded through the scoped query (national ones included), 404
 * unless the member can view the announcement. Throttled by `announcement-files`.
 */
class AnnouncementFileController extends Controller
{
    public function __invoke(Request $request, string $media): Response
    {
        $file = Media::query()
            ->where('uuid', $media)
            ->where('model_type', (new Announcement)->getMorphClass())
            ->where('collection_name', Announcement::ATTACHMENTS_COLLECTION)
            ->first();

        $announcement = $file !== null ? Announcement::query()->whereKey($file->model_id)->first() : null;
        $user = $request->user();

        abort_if($file === null || $announcement === null || $user === null || ! $user->can('view', $announcement), 404);

        $response = $file->toResponse($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
