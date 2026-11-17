<?php

namespace App\Filament\Admin\Resources\Certificates;

use App\Enums\AccountStatus;
use App\Enums\HoursStatus;
use App\Enums\Locale;
use App\Enums\ProjectStatus;
use App\Filament\Admin\Resources\Certificates\Pages\ListCertificates;
use App\Filament\Admin\Resources\Certificates\Pages\ViewCertificate;
use App\Filament\Admin\Resources\Certificates\Schemas\CertificateInfolist;
use App\Filament\Admin\Resources\Certificates\Tables\CertificatesTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\Initiative;
use App\Models\Project;
use App\Models\User;
use App\Support\Certificates\CertificateIssuer;
use App\Support\Recognition\RecognitionException;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Certificates (Phase 8 contract §8.2, ADR P8-K): list of the institution (every institution when national), view
 * (print and verify links, QR preview), bulk issuance for an ended event, an initiative or a showcased project, manual
 * issuance for one member, and revocation with a reason. Every action re-reads its subject through the scoped query
 * and goes through CertificateIssuer (CertificatePolicy).
 */
class CertificateResource extends Resource
{
    protected static ?string $model = Certificate::class;

    /**
     * Not `certificates`: the shared MyCertificates page owns that slug in every panel, `/admin` included.
     */
    protected static ?string $slug = 'issued-certificates';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Recognition;

    protected static ?int $navigationSort = 30;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    private const int OPTIONS_LIMIT = 200;

    public static function getModelLabel(): string
    {
        return __('models.certificate.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.certificate.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.certificates');
    }

    public static function infolist(Schema $schema): Schema
    {
        return CertificateInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CertificatesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCertificates::route('/'),
            'view' => ViewCertificate::route('/{record}'),
        ];
    }

    public static function revokeAction(): Action
    {
        return Action::make('revoke')
            ->label(__('certificates.admin.actions.revoke'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (Certificate $record): bool => self::actor()?->can('revoke', $record) ?? false)
            ->modalHeading(__('certificates.admin.actions.revoke_heading'))
            ->modalDescription(__('certificates.admin.actions.revoke_description'))
            ->schema([
                Textarea::make('reason')
                    ->label(__('certificates.admin.fields.reason'))
                    ->required()
                    ->maxLength((int) config('asr.certificates.revocation_reason_max', 255)),
            ])
            ->action(function (Certificate $record, array $data): void {
                self::attempt(
                    function (CertificateIssuer $issuer, User $actor) use ($record, $data): void {
                        $issuer->revoke($actor, $record, (string) ($data['reason'] ?? ''));
                    },
                    fn (): string => __('certificates.admin.notifications.revoked'),
                );
            });
    }

    /**
     * Header actions of the list page.
     *
     * @return list<Action>
     */
    public static function issueActions(): array
    {
        return [
            self::bulkAction('issueForEvent', 'event_id', Heroicon::OutlinedCalendarDays,
                fn (): array => Event::query()
                    ->where('ends_at', '<=', now())
                    ->whereHas('registrations', fn (Builder $registrations): Builder => $registrations->whereNotNull('checked_in_at'))
                    ->latest('ends_at')
                    ->limit(self::OPTIONS_LIMIT)
                    ->pluck('title', 'id')
                    ->all(),
                fn (CertificateIssuer $issuer, User $actor, int $id): int => $issuer->issueForEvent($actor, Event::query()->findOrFail($id)),
            ),
            self::bulkAction('issueForInitiative', 'initiative_id', Heroicon::OutlinedHandRaised,
                fn (): array => Initiative::query()
                    ->whereHas('hours', fn (Builder $hours): Builder => $hours->where('status', HoursStatus::Approved->value))
                    ->latest('id')
                    ->limit(self::OPTIONS_LIMIT)
                    ->pluck('title', 'id')
                    ->all(),
                fn (CertificateIssuer $issuer, User $actor, int $id): int => $issuer->issueForInitiative($actor, Initiative::query()->findOrFail($id)),
            ),
            self::bulkAction('issueForProject', 'project_id', Heroicon::OutlinedLightBulb,
                fn (): array => Project::query()
                    ->whereIn('status', array_map(fn (ProjectStatus $status): string => $status->value, ProjectStatus::showcasedCases()))
                    ->latest('id')
                    ->limit(self::OPTIONS_LIMIT)
                    ->pluck('title', 'id')
                    ->all(),
                fn (CertificateIssuer $issuer, User $actor, int $id): int => $issuer->issueForProject($actor, Project::query()->findOrFail($id)),
            ),
            Action::make('issueManual')
                ->label(__('certificates.admin.actions.issueManual'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->visible(fn (): bool => self::actor()?->can('create', Certificate::class) ?? false)
                ->modalHeading(__('certificates.admin.actions.issueManual'))
                ->schema([
                    Select::make('user_id')
                        ->label(__('certificates.admin.fields.holder'))
                        ->required()
                        ->searchable()
                        ->native(false)
                        ->getSearchResultsUsing(fn (string $search): array => self::searchMembers($search))
                        ->getOptionLabelUsing(fn (mixed $value): ?string => self::memberQuery()->whereKey((int) $value)->first()?->display_name),
                    Tabs::make('title')
                        ->tabs(array_map(
                            fn (Locale $locale): Tab => Tab::make($locale->value)
                                ->label($locale->nativeName())
                                ->schema([
                                    TextInput::make('title.'.$locale->value)
                                        ->label(__('certificates.admin.fields.title'))
                                        ->required($locale === Locale::Ar)
                                        ->maxLength(200),
                                ]),
                            Locale::cases(),
                        )),
                ])
                ->action(function (array $data): void {
                    $holder = self::memberQuery()->whereKey((int) ($data['user_id'] ?? 0))->first();

                    if ($holder === null) {
                        Notification::make()->danger()->title(__('certificates.errors.not_eligible'))->send();

                        return;
                    }

                    self::attempt(
                        fn (CertificateIssuer $issuer, User $actor): mixed => $issuer->issueManual($actor, $holder, (array) ($data['title'] ?? [])),
                        fn (): string => __('certificates.admin.notifications.issued_one'),
                    );
                }),
        ];
    }

    /**
     * @param  Closure(): array<int|string, string>  $options
     * @param  Closure(CertificateIssuer, User, int): int  $issue
     */
    private static function bulkAction(string $name, string $field, Heroicon $icon, Closure $options, Closure $issue): Action
    {
        return Action::make($name)
            ->label(__('certificates.admin.actions.'.$name))
            ->icon($icon)
            ->color('gray')
            ->visible(fn (): bool => self::actor()?->can('create', Certificate::class) ?? false)
            ->modalHeading(__('certificates.admin.actions.'.$name))
            ->modalDescription(__('certificates.admin.actions.'.$name.'_help'))
            ->schema([
                Select::make($field)
                    ->label(__('certificates.admin.fields.'.$field))
                    ->options($options)
                    ->searchable()
                    ->required()
                    ->native(false),
            ])
            ->action(function (array $data) use ($field, $issue): void {
                $issued = 0;

                self::attempt(
                    function (CertificateIssuer $issuer, User $actor) use ($data, $field, $issue, &$issued): mixed {
                        return $issued = $issue($issuer, $actor, (int) ($data[$field] ?? 0));
                    },
                    function () use (&$issued): string {
                        return trans_choice('certificates.admin.notifications.issued', $issued, ['count' => $issued]);
                    },
                );
            });
    }

    /**
     * Runs an issuer call as the signed-in administrator and turns refusals into danger notifications.
     *
     * @param  Closure(CertificateIssuer, User): mixed  $callback
     * @param  Closure(): string  $success
     */
    private static function attempt(Closure $callback, Closure $success): void
    {
        $actor = self::actor();
        abort_if($actor === null, 403);

        try {
            $callback(app(CertificateIssuer::class), $actor);
        } catch (RecognitionException|AuthorizationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($success())->send();
    }

    /**
     * Active members of the current institution scope (every institution when national).
     *
     * @return Builder<User>
     */
    private static function memberQuery(): Builder
    {
        return User::query()
            ->where('status', AccountStatus::Active->value)
            ->whereNotNull('institution_id');
    }

    /**
     * @return array<int, string>
     */
    private static function searchMembers(string $search): array
    {
        $term = trim(str_replace(['%', '_'], ' ', mb_substr($search, 0, 100)));

        if ($term === '') {
            return [];
        }

        return self::memberQuery()
            ->where(fn (Builder $query): Builder => $query
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('name_ar', 'like', '%'.$term.'%')
                ->orWhere('email', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->mapWithKeys(fn (User $user): array => [$user->getKey() => $user->display_name.' — '.$user->email])
            ->all();
    }

    private static function actor(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }
}
