<?php

namespace App\Filament\Admin\Pages;

use App\Enums\ConversionEventType;
use App\Filament\Navigation\NavigationGroup;
use App\Models\ConversionEvent;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Throwable;
use UnitEnum;

/**
 * Conversion funnel report of the public site (contract §7.5): page views → "Join" clicks → sign-ups → activated
 * members; /app views → APK downloads → app sign-ins; partner, newsletter and contact conversions; top referrers and
 * UTM sources; the hero A/B table. Counts only (events are anonymous, P3-H/P3-Q); percentages are guarded against
 * division by zero. Each date range is cached for ten minutes and computed platform-wide (rule R1): the media cell,
 * a student of any institution, sees the same national numbers. Access: `View:ConversionFunnel` (fail closed).
 */
class ConversionFunnel extends Page
{
    public const string PERMISSION = 'View:ConversionFunnel';

    public const int CACHE_SECONDS = 600;

    public const int DEFAULT_DAYS = 30;

    public const int TOP_LIMIT = 10;

    protected static ?string $slug = 'reports/conversion-funnel';

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFunnel;

    protected static ?int $navigationSort = 100;

    protected string $view = 'filament.admin.conversion-funnel.page';

    public ?string $from = null;

    public ?string $until = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->checkPermissionTo(self::PERMISSION);
    }

    public static function getNavigationLabel(): string
    {
        return __('analytics.funnel.navigation');
    }

    public function getTitle(): string
    {
        return __('analytics.funnel.title');
    }

    public function getSubheading(): string
    {
        return __('analytics.funnel.subheading');
    }

    public function mount(): void
    {
        $this->until = CarbonImmutable::today()->toDateString();
        $this->from = CarbonImmutable::today()->subDays(self::DEFAULT_DAYS - 1)->toDateString();
    }

    /**
     * @return array{from: CarbonImmutable, until: CarbonImmutable}
     */
    public function range(): array
    {
        $until = $this->parseDate($this->until) ?? CarbonImmutable::today();
        $from = $this->parseDate($this->from) ?? $until->subDays(self::DEFAULT_DAYS - 1);

        if ($from->greaterThan($until)) {
            [$from, $until] = [$until, $from];
        }

        return ['from' => $from->startOfDay(), 'until' => $until->endOfDay()];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        ['from' => $from, 'until' => $until] = $this->range();

        return ['report' => self::report($from, $until)];
    }

    /**
     * The report of a date range (cached ten minutes per range).
     *
     * @return array{join: list<array{key: string, value: int, rate: float|null}>, app: list<array{key: string, value: int|null, rate: float|null}>, partners: list<array{key: string, value: int, rate: float|null}>, newsletter: list<array{key: string, value: int, rate: float|null}>, contact: int, referrers: list<array{label: string, value: int}>, utm_sources: list<array{label: string, value: int}>, ab: array<string, array{impressions: int, joins: int, ctr: float|null, sign_ups: int}>}
     */
    public static function report(CarbonImmutable $from, CarbonImmutable $until): array
    {
        return Cache::remember(
            'asr.conversion_funnel.'.$from->toDateString().'.'.$until->toDateString(),
            self::CACHE_SECONDS,
            fn (): array => CurrentInstitution::instance()->runUnrestricted(fn (): array => self::compute($from, $until)),
        );
    }

    /**
     * Rate of a step relative to the previous one, in percent with one decimal; null when the previous count is zero.
     */
    public static function rate(?int $value, ?int $previous): ?float
    {
        if ($value === null || $previous === null || $previous <= 0) {
            return null;
        }

        return round($value / $previous * 100, 1);
    }

    /**
     * @return array{join: list<array{key: string, value: int, rate: float|null}>, app: list<array{key: string, value: int|null, rate: float|null}>, partners: list<array{key: string, value: int, rate: float|null}>, newsletter: list<array{key: string, value: int, rate: float|null}>, contact: int, referrers: list<array{label: string, value: int}>, utm_sources: list<array{label: string, value: int}>, ab: array<string, array{impressions: int, joins: int, ctr: float|null, sign_ups: int}>}
     */
    protected static function compute(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $events = fn (ConversionEventType $type): Builder => ConversionEvent::query()
            ->where('event', $type->value)
            ->whereBetween('created_at', [$from, $until]);

        $count = fn (ConversionEventType $type): int => $events($type)->count();

        /** Platform-wide counts of accounts: the report is national whoever reads it. */
        $signUps = User::withoutInstitutionScope()->whereBetween('created_at', [$from, $until]);
        $signUpCount = (clone $signUps)->count();
        $activatedCount = (clone $signUps)->whereNotNull('email_verified_at')->whereNotNull('onboarded_at')->count();

        $pageViews = $count(ConversionEventType::PageView);
        $joins = $count(ConversionEventType::CtaJoin);
        $appViews = $events(ConversionEventType::PageView)->where('page', 'app')->count();
        $downloads = $count(ConversionEventType::ApkDownload);
        $appLogins = $count(ConversionEventType::AppLogin);
        $partnerClicks = $count(ConversionEventType::CtaBecomePartner);
        $applications = PartnerApplication::withTrashed()->whereBetween('created_at', [$from, $until])->count();
        $newsletterClicks = $count(ConversionEventType::CtaNewsletter);
        $subscribed = $count(ConversionEventType::NewsletterSubscribed);
        $confirmed = $count(ConversionEventType::NewsletterConfirmed);

        return [
            'join' => [
                ['key' => 'page_views', 'value' => $pageViews, 'rate' => null],
                ['key' => 'cta_join', 'value' => $joins, 'rate' => self::rate($joins, $pageViews)],
                ['key' => 'sign_ups', 'value' => $signUpCount, 'rate' => self::rate($signUpCount, $joins)],
                ['key' => 'activated', 'value' => $activatedCount, 'rate' => self::rate($activatedCount, $signUpCount)],
            ],
            'app' => [
                ['key' => 'app_page_views', 'value' => $appViews, 'rate' => null],
                ['key' => 'apk_downloads', 'value' => $downloads, 'rate' => self::rate($downloads, $appViews)],
                ['key' => 'app_logins', 'value' => $appLogins > 0 ? $appLogins : null, 'rate' => $appLogins > 0 ? self::rate($appLogins, $downloads) : null],
            ],
            'partners' => [
                ['key' => 'cta_become_partner', 'value' => $partnerClicks, 'rate' => null],
                ['key' => 'partner_applications', 'value' => $applications, 'rate' => self::rate($applications, $partnerClicks)],
            ],
            'newsletter' => [
                ['key' => 'cta_newsletter', 'value' => $newsletterClicks, 'rate' => null],
                ['key' => 'newsletter_subscribed', 'value' => $subscribed, 'rate' => self::rate($subscribed, $newsletterClicks)],
                ['key' => 'newsletter_confirmed', 'value' => $confirmed, 'rate' => self::rate($confirmed, $subscribed)],
            ],
            'contact' => $count(ConversionEventType::ContactSubmitted),
            'referrers' => self::top($events(ConversionEventType::PageView), 'referrer_host'),
            'utm_sources' => self::top(ConversionEvent::query()->whereBetween('created_at', [$from, $until]), 'utm_source'),
            'ab' => self::abTable($from, $until),
        ];
    }

    /**
     * @param  Builder<ConversionEvent>  $query
     * @return list<array{label: string, value: int}>
     */
    protected static function top(Builder $query, string $column): array
    {
        return $query->whereNotNull($column)
            ->selectRaw("{$column} as label, count(*) as total")
            ->groupBy($column)
            ->orderByDesc('total')
            ->orderBy($column)
            ->limit(self::TOP_LIMIT)
            ->get()
            ->map(fn (ConversionEvent $row): array => ['label' => (string) $row->getAttribute('label'), 'value' => (int) $row->getAttribute('total')])
            ->all();
    }

    /**
     * Per variant: hero impressions, "Join" clicks, click-through rate and sign-ups among consented visitors (the
     * variant stored on the sign-up, else the same visitor's last hero impression before it; joined on visitor id only).
     *
     * @return array<string, array{impressions: int, joins: int, ctr: float|null, sign_ups: int}>
     */
    protected static function abTable(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $table = [];
        $inRange = fn (): Builder => ConversionEvent::query()->whereBetween('created_at', [$from, $until]);

        foreach (['a', 'b'] as $variant) {
            $impressions = $inRange()->where('event', ConversionEventType::HeroImpression->value)->where('variant', $variant)->count();
            $joins = $inRange()->where('event', ConversionEventType::CtaJoin->value)->where('variant', $variant)->count();
            $signUps = $inRange()->where('event', ConversionEventType::SignUp->value)->where('variant', $variant)->count();

            $table[$variant] = ['impressions' => $impressions, 'joins' => $joins, 'ctr' => self::rate($joins, $impressions), 'sign_ups' => $signUps];
        }

        $unattributed = $inRange()
            ->where('event', ConversionEventType::SignUp->value)
            ->whereNull('variant')
            ->whereNotNull('visitor_id')
            ->get(['visitor_id', 'created_at']);

        foreach ($unattributed as $signUp) {
            $variant = ConversionEvent::query()
                ->where('event', ConversionEventType::HeroImpression->value)
                ->where('visitor_id', $signUp->visitor_id)
                ->whereIn('variant', ['a', 'b'])
                ->where('created_at', '<=', $signUp->created_at)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('variant');

            if (is_string($variant) && isset($table[$variant])) {
                $table[$variant]['sign_ups']++;
            }
        }

        return $table;
    }

    protected function parseDate(?string $value): ?CarbonImmutable
    {
        if ($value === null || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('Y-m-d', $value);

            return $date instanceof CarbonImmutable ? $date->startOfDay() : null;
        } catch (Throwable) {
            return null;
        }
    }
}
