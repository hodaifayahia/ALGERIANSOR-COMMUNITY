<?php

namespace App\Filament\Shared\Community\Schemas;

use App\Enums\PostType;
use App\Enums\Role;
use App\Models\Post;
use App\Models\Space;
use App\Models\User;
use App\Rules\NoBannedWords;
use App\Rules\RichTextMaxLength;
use App\Support\Community\CommunityAccess;
use App\Support\Community\CommunityContent;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * The post composer and editor (Phase 4 contract §7, §8.1): space (feed only), type limited to what the member may
 * publish there (ADR P4-M), title, rich body with mentions, link and private attachments for resources, poll options,
 * mode and deadline. PostService checks everything again.
 */
final class PostForm
{
    /**
     * @param  Space|null  $space  the fixed space (space page), or null to let the member choose (feed)
     * @param  Post|null  $post  the post being edited (type and space fixed)
     * @return list<Component>
     */
    public static function components(User $member, ?Space $space, ?Post $post = null): array
    {
        $editing = $post !== null;
        $space ??= $post?->space;
        $pollLocked = $post !== null && $post->type === PostType::Poll
            && DB::table('poll_votes')->where('post_id', $post->getKey())->exists();

        $spaceFor = static fn (Get $get): ?Space => $space ?? self::postableSpace($member, $get('space'));
        $typeFor = static fn (Get $get): PostType => $post->type ?? PostType::tryFrom((string) $get('type')) ?? PostType::Discussion;

        return [
            Select::make('space')
                ->label(__('posts.fields.space'))
                ->options(fn (): array => self::postableSpaceOptions($member))
                ->required()
                ->native(false)
                ->live()
                ->hidden($editing || $space !== null),

            ToggleButtons::make('type')
                ->label(__('posts.fields.type'))
                ->options(fn (Get $get): array => self::typeOptions($member, $spaceFor($get)))
                ->default(PostType::Discussion->value)
                ->required()
                ->inline()
                ->live()
                ->hidden($editing),

            TextInput::make('title')
                ->label(__('posts.fields.title'))
                ->maxLength((int) config('asr.community.title_max', 160))
                ->required(fn (Get $get): bool => $typeFor($get)->requiresTitle())
                ->rule(new NoBannedWords),

            RichEditor::make('body')
                ->label(__('posts.fields.body'))
                ->toolbarButtons([
                    ['bold', 'italic', 'underline', 'strike', 'link'],
                    ['h2', 'h3'],
                    ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                    ['undo', 'redo'],
                ])
                ->fileAttachments(false)
                ->mentions(function (Get $get) use ($spaceFor): array {
                    $target = $spaceFor($get);

                    return $target === null ? [] : [app(CommunityContent::class)->mentionProvider($target)];
                })
                ->required(fn (Get $get): bool => $typeFor($get)->requiresBody())
                ->rules([new RichTextMaxLength((int) config('asr.community.post_body_max', 20000)), new NoBannedWords]),

            TextInput::make('link_url')
                ->label(__('posts.fields.link_url'))
                ->url()
                ->maxLength(2048)
                ->extraInputAttributes(['dir' => 'ltr'])
                ->required(fn (Get $get): bool => $typeFor($get) === PostType::Resource
                    && blank($get('attachments'))
                    && ($post === null || $post->getMedia(Post::ATTACHMENTS_COLLECTION)->isEmpty()))
                ->helperText(__('posts.help.resource'))
                ->visible(fn (Get $get): bool => $typeFor($get) === PostType::Resource),

            SpatieMediaLibraryFileUpload::make('attachments')
                ->label(__('posts.fields.attachments'))
                ->collection(Post::ATTACHMENTS_COLLECTION)
                ->disk('local')
                ->visibility('private')
                ->multiple()
                ->maxFiles((int) config('asr.community.attachments_max_files', 5))
                ->maxSize((int) config('asr.community.attachment_max_kb', 10240))
                ->acceptedFileTypes(Post::attachmentMimeTypes())
                ->helperText(__('posts.help.attachments', [
                    'count' => (int) config('asr.community.attachments_max_files', 5),
                    'size' => (int) round((int) config('asr.community.attachment_max_kb', 10240) / 1024),
                ]))
                ->visible(fn (Get $get): bool => $typeFor($get)->allowsAttachments()),

            Repeater::make('poll_options')
                ->label(__('posts.fields.poll_options'))
                ->simple(
                    TextInput::make('label')
                        ->label(__('posts.fields.poll_option'))
                        ->required()
                        ->maxLength((int) config('asr.community.poll_option_max', 200))
                        ->rule(new NoBannedWords),
                )
                ->defaultItems(2)
                ->minItems((int) config('asr.community.poll_options_min', 2))
                ->maxItems((int) config('asr.community.poll_options_max', 10))
                ->addActionLabel(__('posts.actions.add_option'))
                ->reorderable(false)
                ->disabled($pollLocked)
                ->dehydrated(! $pollLocked)
                ->helperText($pollLocked ? __('posts.help.poll_locked') : null)
                ->visible(fn (Get $get): bool => $typeFor($get) === PostType::Poll),

            Toggle::make('poll_allows_multiple')
                ->label(__('posts.fields.poll_allows_multiple'))
                ->disabled($pollLocked)
                ->visible(fn (Get $get): bool => $typeFor($get) === PostType::Poll),

            DateTimePicker::make('poll_closes_at')
                ->label(__('posts.fields.poll_closes_at'))
                ->seconds(false)
                ->helperText(__('posts.help.poll_closes_at', ['days' => (int) config('asr.community.poll_max_days', 90)]))
                ->visible(fn (Get $get): bool => $typeFor($get) === PostType::Poll),
        ];
    }

    /**
     * Spaces where the member may publish now: active, not muted memberships of their institution.
     *
     * @return array<string, string> uuid => name
     */
    public static function postableSpaceOptions(User $member): array
    {
        $access = app(CommunityAccess::class);

        $spaces = Space::query()
            ->whereIn('id', $access->memberSpaceIdsQuery($member))
            ->ordered()
            ->get();

        $access->preload($member, $spaces);

        return $spaces
            ->filter(fn (Space $space): bool => Gate::forUser($member)->allows('post', $space))
            ->mapWithKeys(fn (Space $space): array => [$space->uuid => $space->name])
            ->all();
    }

    /**
     * A space the member may publish in, by UUID (scoped), or null.
     */
    public static function postableSpace(User $member, mixed $uuid): ?Space
    {
        if (! is_string($uuid) || $uuid === '') {
            return null;
        }

        $space = Space::query()->where('uuid', $uuid)->first();

        return $space !== null && Gate::forUser($member)->allows('post', $space) ? $space : null;
    }

    /**
     * The types the member may publish in the space (before a space is chosen: by role only).
     *
     * @return array<string, string>
     */
    public static function typeOptions(User $member, ?Space $space): array
    {
        $options = [];
        $isTeacher = $member->primaryRole() === Role::Teacher;

        foreach (PostType::cases() as $type) {
            $allowed = $space === null
                ? $isTeacher || ! in_array($type, [PostType::Reflection, PostType::Poll], true)
                : Gate::forUser($member)->allows('createIn', [Post::class, $space, $type]);

            if ($allowed) {
                $options[$type->value] = (string) $type->getLabel();
            }
        }

        return $options;
    }
}
