<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Models\User;
use Filament\Support\Contracts\HasLabel;
use LogicException;

/**
 * A guide of the help centre (Phase 11 contract §2, ADR-131): one guide per role (with a printable quick-start sheet)
 * and the topic guides. Content lives in `resources/help/{locale}/{slug}.md`; titles, summaries and keywords in
 * `lang/{locale}/help.php`.
 */
enum HelpGuide: string implements HasLabel
{
    use HasTranslatedLabel;

    case Student = 'student';
    case Teacher = 'teacher';
    case Admin = 'admin';
    case InstitutionAdmin = 'institution_admin';
    case Partner = 'partner';
    case GettingStarted = 'getting_started';
    case Community = 'community';
    case MessagesAnnouncements = 'messages_announcements';
    case Notifications = 'notifications';
    case EventsVolunteering = 'events_volunteering';
    case ProjectsIncubator = 'projects_incubator';
    case Talents = 'talents';
    case Recognition = 'recognition';
    case NewsNewsletter = 'news_newsletter';
    case MobileApp = 'mobile_app';
    case Privacy = 'privacy';

    /**
     * The URL segment, e.g. `institution-admin`.
     */
    public function slug(): string
    {
        return str_replace('_', '-', $this->value);
    }

    public static function fromSlug(string $slug): ?self
    {
        if ($slug === '' || str_contains($slug, '_')) {
            return null;
        }

        return self::tryFrom(str_replace('-', '_', $slug));
    }

    public function isRole(): bool
    {
        return match ($this) {
            self::Student, self::Teacher, self::Admin, self::InstitutionAdmin, self::Partner => true,
            default => false,
        };
    }

    public function hasPrintSheet(): bool
    {
        return $this->isRole();
    }

    /**
     * The roles the guide is written for (the chips of its card).
     *
     * @return list<Role>
     */
    public function roles(): array
    {
        return match ($this) {
            self::Student => [Role::Student],
            self::Teacher => [Role::Teacher],
            self::Admin => [Role::Admin],
            self::InstitutionAdmin => [Role::InstitutionAdmin],
            self::Partner => [Role::Partner],
            self::Community, self::EventsVolunteering, self::ProjectsIncubator => [Role::Student, Role::Teacher, Role::Admin, Role::InstitutionAdmin],
            self::Talents => [Role::Student, Role::Partner, Role::Admin, Role::InstitutionAdmin],
            self::NewsNewsletter => [Role::Admin, Role::InstitutionAdmin, Role::MediaCell],
            self::GettingStarted, self::MessagesAnnouncements, self::Notifications, self::Recognition, self::MobileApp, self::Privacy => Role::cases(),
        };
    }

    /**
     * @return list<self>
     */
    public static function roleGuides(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $guide): bool => $guide->isRole()));
    }

    /**
     * @return list<self>
     */
    public static function topics(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $guide): bool => ! $guide->isRole()));
    }

    /**
     * The role guide of a member, by his primary role (none for the media cell or a guest).
     */
    public static function forUser(?User $user): ?self
    {
        return match ($user?->primaryRole()) {
            Role::Admin => self::Admin,
            Role::InstitutionAdmin => self::InstitutionAdmin,
            Role::Teacher => self::Teacher,
            Role::Student => self::Student,
            Role::Partner => self::Partner,
            default => null,
        };
    }

    public function file(Locale $locale): string
    {
        return resource_path("help/{$locale->value}/{$this->slug()}.md");
    }

    public function quickStartFile(Locale $locale): string
    {
        if (! $this->isRole()) {
            throw new LogicException("The topic guide [{$this->value}] has no quick-start sheet.");
        }

        return resource_path("help/{$locale->value}/quick-start/{$this->slug()}.md");
    }
}
