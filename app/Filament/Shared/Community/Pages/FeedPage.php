<?php

namespace App\Filament\Shared\Community\Pages;

use App\Enums\FeedTab;
use App\Enums\PostType;
use App\Filament\Shared\Community\Concerns\HasPostStream;
use App\Filament\Shared\Community\Concerns\InteractsWithModeration;
use App\Filament\Shared\Community\Concerns\InteractsWithPostCards;
use App\Models\Post;
use App\Models\User;
use App\Support\Community\CommunityAccess;
use App\Support\Community\FeedQuery;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use LogicException;

/**
 * "My community": the feed of the member's institution (Phase 4 contract §8.1). Abstract base of the student and
 * teacher Feed pages (same URL in both panels, ADR P4-A): tabs latest / popular this week / my spaces / saved, a type
 * filter, the composer, post cards with "Load more" and the polled "new posts" indicator (ADR P4-F).
 */
abstract class FeedPage extends Page
{
    use HasPostStream;
    use InteractsWithModeration;
    use InteractsWithPostCards;

    protected static ?string $slug = 'community';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.community.pages.feed';

    #[Url]
    public string $tab = 'latest';

    /**
     * Type filter (`''` = every type).
     */
    #[Url(as: 'type')]
    public string $postType = '';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && app(CommunityAccess::class)->canParticipate($user);
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.community_feed');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.community_feed');
    }

    public function getSubheading(): string
    {
        return __('posts.feed.subheading');
    }

    public function updatedTab(): void
    {
        $this->resetPostStream();
    }

    public function updatedPostType(): void
    {
        $this->resetPostStream();
    }

    public function currentTab(): FeedTab
    {
        return FeedTab::tryFrom($this->tab) ?? FeedTab::Latest;
    }

    public function currentPostType(): ?PostType
    {
        return PostType::tryFrom($this->postType);
    }

    /**
     * @return array<string, string>
     */
    public function feedTabs(): array
    {
        $tabs = [];

        foreach (FeedTab::cases() as $tab) {
            $tabs[$tab->value] = (string) $tab->getLabel();
        }

        return $tabs;
    }

    /**
     * @return Builder<Post>
     */
    protected function postStreamQuery(): Builder
    {
        return app(FeedQuery::class)->feed($this->getMember(), $this->currentTab(), $this->currentPostType());
    }

    protected function getMember(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('The community needs a signed-in member.');
        }

        return $user;
    }
}
