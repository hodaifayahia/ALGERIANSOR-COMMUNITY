<?php

namespace App\Observers\Recognition;

use App\Enums\PointSource;
use App\Models\Comment;
use App\Models\PointEntry;
use App\Observers\Recognition\Concerns\RecordsPoints;

/**
 * Points for a best answer (Phase 8 contract §6, ADR P8-H): the author of the comment chosen as best answer earns
 * `best_answer`; unsetting it reverses the points. CommentService clears the previous best answer of the question with
 * a mass update (no model event), so choosing a new one also reverses the entries of the question's other comments.
 */
class CommentObserver
{
    use RecordsPoints;

    public function updated(Comment $comment): void
    {
        if (! $comment->wasChanged('best_answer_at')) {
            return;
        }

        $commentId = (int) $comment->getKey();
        $postId = (int) $comment->post_id;
        $userId = (int) $comment->user_id;
        $isBest = $comment->best_answer_at !== null;

        $this->afterCommit(function () use ($commentId, $postId, $userId, $isBest): void {
            $fresh = Comment::withTrashed()->find($commentId);

            if ($fresh === null) {
                return;
            }

            if (! $isBest) {
                $this->reversePoints($userId, PointSource::BestAnswer, $fresh);

                return;
            }

            PointEntry::withoutInstitutionScope()
                ->where('source', PointSource::BestAnswer->value)
                ->where('subject_type', $fresh->getMorphClass())
                ->whereIn('subject_id', Comment::withTrashed()
                    ->where('post_id', $postId)
                    ->whereKeyNot($commentId)
                    ->select('id'))
                ->delete();

            $this->awardPoints($userId, PointSource::BestAnswer, $fresh->trashed() ? null : $fresh);
        });
    }
}
