<?php

namespace App\Filament\Shared\Community\Schemas;

use App\Models\Space;
use App\Rules\NoBannedWords;
use App\Rules\RichTextMaxLength;
use App\Support\Community\CommunityContent;
use Filament\Forms\Components\RichEditor;

/**
 * The comment editor (Phase 4 contract §7): a small rich text toolbar, no file attachments, @mentions of the space's
 * active members, and the plain-length and banned-word rules. CommentService checks the text again on save.
 */
final class CommentForm
{
    public static function editor(Space $space, string $name = 'body'): RichEditor
    {
        $max = (int) config('asr.community.comment_body_max', 3000);

        return RichEditor::make($name)
            ->label(__('comments.fields.body'))
            ->hiddenLabel()
            ->placeholder(__('comments.fields.body_placeholder'))
            ->required()
            ->toolbarButtons([
                ['bold', 'italic', 'link'],
                ['bulletList', 'orderedList'],
                ['undo', 'redo'],
            ])
            ->fileAttachments(false)
            ->mentions(fn (): array => [app(CommunityContent::class)->mentionProvider($space)])
            ->rules([new RichTextMaxLength($max), new NoBannedWords]);
    }
}
