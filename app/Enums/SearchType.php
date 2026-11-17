<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Support\Search\Contracts\SearchSource;
use App\Support\Search\Sources\AnnouncementsSource;
use App\Support\Search\Sources\EventsSource;
use App\Support\Search\Sources\InitiativesSource;
use App\Support\Search\Sources\NewsSource;
use App\Support\Search\Sources\PostsSource;
use App\Support\Search\Sources\ProjectsSource;
use App\Support\Search\Sources\SpacesSource;
use App\Support\Search\Sources\TalentsSource;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * What the database search covers (Phase 9 contract §2, §6.1): one source per type, each behind the feature flag of
 * its module.
 */
enum SearchType: string implements HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Spaces = 'spaces';
    case Posts = 'posts';
    case Events = 'events';
    case Initiatives = 'initiatives';
    case Projects = 'projects';
    case News = 'news';
    case Talents = 'talents';
    case Announcements = 'announcements';

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Spaces => Heroicon::OutlinedUserGroup,
            self::Posts => Heroicon::OutlinedChatBubbleLeftRight,
            self::Events => Heroicon::OutlinedCalendarDays,
            self::Initiatives => Heroicon::OutlinedHandRaised,
            self::Projects => Heroicon::OutlinedLightBulb,
            self::News => Heroicon::OutlinedNewspaper,
            self::Talents => Heroicon::OutlinedSparkles,
            self::Announcements => Heroicon::OutlinedMegaphone,
        };
    }

    /**
     * The `FeatureSettings` flag of the module the type belongs to.
     */
    public function feature(): string
    {
        return match ($this) {
            self::Spaces, self::Posts => 'community',
            self::Events => 'events',
            self::Initiatives => 'initiatives',
            self::Projects => 'projects',
            self::News => 'news',
            self::Talents => 'talents',
            self::Announcements => 'announcements',
        };
    }

    /**
     * @return class-string<SearchSource>
     */
    public function sourceClass(): string
    {
        return match ($this) {
            self::Spaces => SpacesSource::class,
            self::Posts => PostsSource::class,
            self::Events => EventsSource::class,
            self::Initiatives => InitiativesSource::class,
            self::Projects => ProjectsSource::class,
            self::News => NewsSource::class,
            self::Talents => TalentsSource::class,
            self::Announcements => AnnouncementsSource::class,
        };
    }

    public function source(): SearchSource
    {
        return app($this->sourceClass());
    }
}
