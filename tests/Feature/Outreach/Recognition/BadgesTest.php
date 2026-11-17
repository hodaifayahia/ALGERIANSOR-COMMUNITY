<?php

use App\Enums\BadgeMetric;
use App\Enums\NotificationCategory;
use App\Enums\PointSource;
use App\Filament\Admin\Resources\Badges\BadgeResource;
use App\Filament\Admin\Resources\Badges\Pages\CreateBadge;
use App\Filament\Admin\Resources\Badges\Pages\EditBadge;
use App\Filament\Admin\Resources\Badges\RelationManagers\HoldersRelationManager;
use App\Filament\Admin\Resources\PointEntries\Pages\ListPointEntries;
use App\Filament\Admin\Resources\PointEntries\PointEntryResource;
use App\Models\Badge;
use App\Models\Event;
use App\Models\PointEntry;
use App\Models\UserBadge;
use App\Notifications\Recognition\BadgeEarned;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Recognition\BadgeAwarder;
use App\Support\Recognition\PointsLedger;
use App\Support\Recognition\RecognitionException;
use Database\Seeders\BadgeSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Outreach\Support\OutreachWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Badges (Phase 8 contract §6, §8.2, §9, §12, §13 p8-recognition, ADR P8-I): threshold evaluation per metric, once
 * only, manual award / revoke, BadgeEarned, the default catalogue, BadgeResource and PointEntryResource.
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
    Notification::fake();
});

function badgeByKey(string $key): Badge
{
    return Badge::query()->where('key', $key)->firstOrFail();
}

it('seeds the default catalogue once without overwriting administrator edits', function (): void {
    expect(Badge::query()->count())->toBe(count(BadgeSeeder::BADGES));

    $badge = badgeByKey('csr_star');
    $badge->update(['threshold' => 500]);
    badgeByKey('asr_ambassador')->delete();

    (new BadgeSeeder)->run();

    expect(Badge::withTrashed()->count())->toBe(count(BadgeSeeder::BADGES))
        ->and(badgeByKey('csr_star')->threshold)->toBe(500)
        ->and(badgeByKey('initiator')->metric)->toBe(BadgeMetric::ProjectsAccepted)
        ->and(Badge::onlyTrashed()->where('key', 'asr_ambassador')->exists())->toBeTrue()
        ->and(collect(BadgeSeeder::BADGES)->every(fn (array $row): bool => collect(Heroicon::cases())->contains('name', $row[2])))->toBeTrue();
});

it('awards rule badges once when each metric reaches its threshold and notifies the holder', function (): void {
    $world = $this->world;
    $owner = $world->owner['a'];
    $ledger = app(PointsLedger::class);
    $awarder = app(BadgeAwarder::class);

    expect($awarder->evaluate($owner))->toBe([]);

    $ledger->award($owner, PointSource::ProjectAccepted, $world->project['a']);
    expect(collect($awarder->evaluate($owner))->pluck('key')->all())->toBe(['initiator'])
        ->and($awarder->evaluate($owner))->toBe([]);

    $events = CurrentInstitution::instance()->runUnrestricted(fn () => Event::factory()->count(5)->forInstitution($world->a)->organisedBy($world->teacher['a'])->create());
    foreach ($events->take(4) as $event) {
        $ledger->award($owner, PointSource::EventAttended, $event);
    }
    expect($awarder->evaluate($owner))->toBe([]);

    $ledger->award($owner, PointSource::EventAttended, $events->last());
    $ledger->adjust($world->admin['a'], $owner, 300, 'مساهمة استثنائية');

    expect(collect($awarder->evaluate($owner))->pluck('key')->sort()->values()->all())->toBe(['active_participant', 'csr_star'])
        ->and(UserBadge::query()->where('user_id', $owner->getKey())->count())->toBe(3)
        ->and(UserBadge::query()->where('user_id', $owner->getKey())->whereNotNull('awarded_by')->exists())->toBeFalse();

    Notification::assertSentToTimes($owner, BadgeEarned::class, 3);
    Notification::assertNotSentTo($world->owner['b'], BadgeEarned::class);
});

it('measures volunteer hours and best answers for their badges and ignores inactive ones', function (): void {
    $world = $this->world;
    $owner = $world->owner['b'];
    badgeByKey('inspiring_answerer')->update(['is_active' => false]);

    PointEntry::withoutInstitutionScope()->insert([
        ['uuid' => (string) Str::uuid(), 'institution_id' => $world->b->getKey(), 'user_id' => $owner->getKey(), 'source' => PointSource::VolunteerHours->value, 'points' => 100, 'quantity' => 20, 'subject_type' => 'hour', 'subject_id' => 1, 'created_at' => now()],
        ['uuid' => (string) Str::uuid(), 'institution_id' => $world->b->getKey(), 'user_id' => $owner->getKey(), 'source' => PointSource::BestAnswer->value, 'points' => 15, 'quantity' => 1, 'subject_type' => 'comment', 'subject_id' => 1, 'created_at' => now()],
        ['uuid' => (string) Str::uuid(), 'institution_id' => $world->b->getKey(), 'user_id' => $owner->getKey(), 'source' => PointSource::BestAnswer->value, 'points' => 15, 'quantity' => 1, 'subject_type' => 'comment', 'subject_id' => 2, 'created_at' => now()],
        ['uuid' => (string) Str::uuid(), 'institution_id' => $world->b->getKey(), 'user_id' => $owner->getKey(), 'source' => PointSource::BestAnswer->value, 'points' => 15, 'quantity' => 1, 'subject_type' => 'comment', 'subject_id' => 3, 'created_at' => now()],
    ]);

    expect(collect(app(BadgeAwarder::class)->evaluate($owner))->pluck('key')->all())->toBe(['dedicated_volunteer']);

    OutreachWorld::moduleOff('gamification');
    badgeByKey('inspiring_answerer')->update(['is_active' => true]);
    expect(app(BadgeAwarder::class)->evaluate($owner))->toBe([]);
});

it('lets administrators award and revoke badges manually within their institution, with a reason', function (): void {
    $world = $this->world;
    $badge = badgeByKey('asr_ambassador');
    $awarder = app(BadgeAwarder::class);

    $awarder->award($world->admin['a'], $badge, $world->owner['a'], 'تمثيل الجامعة في الملتقى الوطني');

    $held = UserBadge::query()->where('user_id', $world->owner['a']->getKey())->sole();
    expect($held->awarded_by)->toBe($world->admin['a']->getKey())
        ->and($held->reason)->toBe('تمثيل الجامعة في الملتقى الوطني')
        ->and(Activity::query()->where('event', 'badge_awarded')->where('subject_id', $world->owner['a']->getKey())->exists())->toBeTrue();
    Notification::assertSentTo($world->owner['a'], BadgeEarned::class, function (BadgeEarned $notification, array $channels) use ($world): bool {
        return $notification::category() === NotificationCategory::Recognition
            && $notification->shouldSend($world->owner['a'], 'database');
    });

    expect(fn () => $awarder->award($world->admin['a'], $badge, $world->owner['a'], 'مرة ثانية'))->toThrow(RecognitionException::class)
        ->and(fn () => $awarder->award($world->admin['a'], $badge, $world->owner['b'], 'سبب'))->toThrow(AuthorizationException::class)
        ->and(fn () => $awarder->award($world->teacher['a'], $badge, $world->owner['a'], 'سبب'))->toThrow(AuthorizationException::class)
        ->and(fn () => $awarder->award($world->admin['a'], $badge, $world->outsider['a'], ' '))->toThrow(RecognitionException::class);

    $awarder->revoke($world->admin['a'], $badge, $world->owner['a'], 'منح بالخطأ');

    expect(UserBadge::query()->where('user_id', $world->owner['a']->getKey())->exists())->toBeFalse()
        ->and(Activity::query()->where('event', 'badge_revoked')->exists())->toBeTrue()
        ->and((new BadgeEarned($badge))->shouldSend($world->owner['a'], 'database'))->toBeFalse()
        ->and(fn () => $awarder->revoke($world->admin['a'], $badge, $world->owner['a'], 'سبب'))->toThrow(RecognitionException::class);

    $awarder->award($world->national, $badge, $world->owner['b'], 'مساهمة وطنية');
    expect(UserBadge::query()->where('user_id', $world->owner['b']->getKey())->exists())->toBeTrue();
});

it('renders the badge notification in the holder language with a link to their achievements', function (): void {
    $world = $this->world;
    $badge = badgeByKey('initiator');

    $message = (new BadgeEarned($badge))->toFilament($world->owner['a']);

    expect($message->getTitle())->toBe(__('recognition.notifications.badge_earned.title'))
        ->and($message->getBody())->toContain('صاحب المبادرة')
        ->and($message->getActions()[0]->getUrl())->toEndWith('/student/achievements')
        ->and(BadgeEarned::category())->toBe(NotificationCategory::Recognition);
});

it('manages the catalogue and its holders from BadgeResource', function (): void {
    $world = $this->world;
    actingAs($world->national);
    Filament::setCurrentPanel('admin');

    Livewire::test(CreateBadge::class)
        ->fillForm([
            'key' => 'green_campus',
            'name' => ['ar' => 'الحرم الأخضر', 'fr' => 'Campus vert', 'en' => 'Green campus'],
            'icon' => 'OutlinedGlobeAlt',
            'color' => 'success',
            'metric' => BadgeMetric::EventsAttended->value,
            'threshold' => 2,
            'sort_order' => 70,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $badge = badgeByKey('green_campus');
    expect($badge->getTranslation('name', 'ar'))->toBe('الحرم الأخضر')
        ->and($badge->threshold)->toBe(2);

    Livewire::test(CreateBadge::class)
        ->fillForm(['key' => 'Bad Key', 'name' => ['ar' => 'شارة'], 'icon' => 'NotAnIcon', 'color' => 'primary', 'metric' => BadgeMetric::TotalPoints->value, 'threshold' => null, 'sort_order' => 0])
        ->call('create')
        ->assertHasFormErrors(['key', 'icon', 'threshold']);

    get(BadgeResource::getUrl(panel: 'admin'))->assertOk()->assertSee('الحرم الأخضر');
    get(BadgeResource::getUrl('edit', ['record' => $badge->uuid], panel: 'admin'))->assertOk();
});

it('awards and revokes from the holders relation manager of the administrator institution only', function (): void {
    $world = $this->world;
    $badge = badgeByKey('asr_ambassador');
    $badge->users()->attach($world->owner['b']->getKey(), ['awarded_at' => now()]);
    actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');

    $component = Livewire::test(HoldersRelationManager::class, ['ownerRecord' => $badge, 'pageClass' => EditBadge::class])
        ->assertCanNotSeeTableRecords([$world->owner['b']])
        ->callAction(TestAction::make('award')->table(), ['user_id' => $world->owner['a']->getKey(), 'reason' => 'سفير الجامعة'])
        ->assertHasNoActionErrors()
        ->assertCanSeeTableRecords([$world->owner['a']]);

    Livewire::test(HoldersRelationManager::class, ['ownerRecord' => $badge, 'pageClass' => EditBadge::class])
        ->callAction(TestAction::make('award')->table(), ['user_id' => $world->outsider['b']->getKey(), 'reason' => 'محاولة']);

    expect(UserBadge::query()->where('user_id', $world->outsider['b']->getKey())->exists())->toBeFalse();

    $component->callAction(TestAction::make('revoke')->table($world->owner['a']), ['reason' => 'منح بالخطأ'])
        ->assertHasNoActionErrors();

    expect(UserBadge::query()->where('badge_id', $badge->getKey())->pluck('user_id')->all())->toBe([$world->owner['b']->getKey()]);
});

it('lists the institution ledger and adjusts points from PointEntryResource', function (): void {
    $world = $this->world;
    app(PointsLedger::class)->award($world->owner['a'], PointSource::EventAttended, $world->event['a']);
    app(PointsLedger::class)->award($world->owner['b'], PointSource::EventAttended, $world->event['b']);
    actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');

    get(PointEntryResource::getUrl(panel: 'admin'))->assertOk();

    $entries = CurrentInstitution::instance()->runUnrestricted(fn () => PointEntry::query()->orderBy('id')->get());

    Livewire::test(ListPointEntries::class)
        ->assertCanSeeTableRecords($entries->where('user_id', $world->owner['a']->getKey()))
        ->assertCanNotSeeTableRecords($entries->where('user_id', $world->owner['b']->getKey()))
        ->callAction('adjust', ['user_id' => $world->owner['a']->getKey(), 'points' => 300, 'reason' => 'تنظيم الملتقى'])
        ->assertHasNoActionErrors();

    Livewire::test(ListPointEntries::class)
        ->callAction('adjust', ['user_id' => $world->owner['a']->getKey(), 'points' => 0, 'reason' => ''])
        ->assertHasActionErrors(['points', 'reason']);

    Livewire::test(ListPointEntries::class)
        ->callAction('adjust', ['user_id' => $world->owner['b']->getKey(), 'points' => 5, 'reason' => 'خارج المؤسسة']);

    expect(app(PointsLedger::class)->total($world->owner['a']))->toBe(310)
        ->and(app(PointsLedger::class)->total($world->owner['b']))->toBe(10)
        ->and(UserBadge::query()->where('user_id', $world->owner['a']->getKey())->where('badge_id', badgeByKey('csr_star')->getKey())->exists())->toBeTrue();

    actingAs($world->mediaCell);
    get(PointEntryResource::getUrl(panel: 'admin'))->assertForbidden();
});
