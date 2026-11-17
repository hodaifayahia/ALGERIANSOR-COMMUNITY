<?php

namespace App\Http\Controllers\Messaging;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloads a message attachment from the private disk (Phases 5-6 contract §7, §8.4): the media by UUID (message
 * attachments only), its message loaded with the conversation, 404 unless the member can view the message (active
 * participant, not cleared, not deleted for them, not deleted for everyone). Throttled by `messaging-files`.
 */
class MessageFileController extends Controller
{
    public function __invoke(Request $request, string $media): Response
    {
        $file = Media::query()
            ->where('uuid', $media)
            ->where('model_type', (new Message)->getMorphClass())
            ->where('collection_name', Message::ATTACHMENTS_COLLECTION)
            ->first();

        $message = $file !== null ? Message::withoutInstitutionScope()->with('conversation')->whereKey($file->model_id)->first() : null;
        $user = $request->user();

        abort_if($file === null || $message === null || $user === null || ! $user->can('view', $message), 404);

        $response = $file->toResponse($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
