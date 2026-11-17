<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloads a post attachment from the private disk (Phase 4 contract §8.2, ADR P4-L): the media by UUID (post
 * attachments only), its post loaded through the scoped query, 404 unless the member can view the post. Throttled
 * by the `community-files` limiter.
 */
class CommunityFileController extends Controller
{
    public function __invoke(Request $request, string $media): Response
    {
        $file = Media::query()
            ->where('uuid', $media)
            ->where('model_type', (new Post)->getMorphClass())
            ->where('collection_name', Post::ATTACHMENTS_COLLECTION)
            ->first();

        $post = $file !== null ? Post::query()->whereKey($file->model_id)->first() : null;
        $user = $request->user();

        abort_if($file === null || $post === null || $user === null || ! $user->can('view', $post), 404);

        $response = $file->toResponse($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
