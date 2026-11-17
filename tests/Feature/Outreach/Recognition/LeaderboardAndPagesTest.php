<?php

use App\Enums\LeaderboardPeriod;
use App\Enums\PointSource;
use App\Enums\ProfileVisibility;
use App\Filament\Shared\Pages\Recognition\LeaderboardPage;
use App\Filament\Shared\Pages\Recognition\MyAchievements;
use App\Filament\Shared\Widgets\RecognitionSummary;
use App\Filament\Student\Pages\Dashboard as StudentDashboard;
use App\Filament\Teacher\Pages\Dashboard as TeacherDashboard;
use App\Models\Badge;
use App\Models\PointEntry;
use App\Models\User;
use App\Models\UserBadge;
use App\Settings\FeatureSettings;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Recognition\BadgeAwarder;
use App\Support\Recognition\Leaderboard;
use App\Support\Recognition\PointsLedger;
use App\Support\Recognition\RecognitionEraser;
use Carbon\CarbonInterface;
use Database\Seeders\DemoRecognitionSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Outreach\Support\OutreachWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Leaderboard, member pages, widget, eraser and demo seeder (Phase 8 contract §6, §8.1, §10, §12, §13 p8-recognition,
 * ADR P8-J): institution only, students only, month vs all time, anonymised private profiles, own rank.
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
    Notification::fake();
});

function recognitionAdjust(User $member, int $points, ?CarbonInterface $at = null): void
{
    $entry = app(PointsLedger::class)->adjust(test()->world->national, $member, $points, 'نشاط');

    if ($at !== null) {
        PointEntry::withoutInstitutionScope()->whereKey($entry->getKey())->update(['created_at' => $at]);
    }
}

it('ranks the students of one institution by period, anonymising private profiles', function (): void {
    $w = $this->world;
    CurrentInstitution::instance()->runUnrestricted(fn () => $w->privateStudent['a']->profile?->update(['visibility' => ProfileVisibility::Private]));

    recognitionAdjust($w->owner['a'], 50);
    recognitionAdjust($w->publicStudent['a'], 80);
    recognitionAdjust($w->privateStudent['a'], 50);
    recognitionAdjust($w->outsider['a'], 100, now()->subMonths(2));
    recognitionAdjust($w->teacher['a'], 500);
    recognitionAdjust($w->owner['b'], 900);

    $board = app(Leaderboard::class);
    $all = $board->top($w->a->getKey(), LeaderboardPeriod::AllTime, 20);

    expect(array_column($all, 'user_id'))->toBe([
        $w->outsider['a']->getKey(), $w->publicStudent['a']->getKey(),
        min($w->owner['a']->getKey(), $w->privateStudent['a']->getKey()), max($w->owner['a']->getKey(), $w->privateStudent['a']->getKey()),
    ])
        ->and(array_column($all, 'rank'))->toBe([1, 2, 3, 3])
        ->and(array_column($all, 'points'))->toBe([100, 80, 50, 50]);

    $private = collect($all)->firstWhere('user_id', $w->privateStudent['a']->getKey());
    expect($private['anonymous'])->toBeTrue()
        ->and($private['name'])->toBe(__('recognition.leaderboard.anonymous'))
        ->and(collect($all)->firstWhere('user_id', $w->owner['a']->getKey())['name'])->toBe($w->owner['a']->display_name);

    $month = $board->top($w->a->getKey(), LeaderboardPeriod::Month, 2);
    expect(array_column($month, 'user_id'))->toHaveCount(2)
        ->and($month[0]['user_id'])->toBe($w->publicStudent['a']->getKey())
        ->and($board->rankOf($w->owner['a'], LeaderboardPeriod::AllTime))->toBe(3)
        ->and($board->rankOf($w->owner['a'], LeaderboardPeriod::Month))->toBe(2)
        ->and($board->rankOf($w->outsider['a'], LeaderboardPeriod::Month))->toBeNull()
        ->and($board->rankOf($w->teacher['a'], LeaderboardPeriod::AllTime))->toBeNull()
        ->and($board->rankOf($w->owner['b'], LeaderboardPeriod::AllTime))->toBe(1);
});

it('shows the leaderboard with the viewer row appended when outside the top', function (): void {
    $w = $this->world;
    config()->set('asr.recognition.leaderboard_size', 1);
    recognitionAdjust($w->publicStudent['a'], 80);
    recognitionAdjust($w->owner['a'], 20);
    recognitionAdjust($w->owner['b'], 999);

    actingAs($w->owner['a']);
    Filament::setCurrentPanel('student');

    Livewire::test(LeaderboardPage::class)
        ->assertSee($w->publicStudent['a']->display_name)
        ->assertSee($w->owner['a']->display_name)
        ->assertSee(__('recognition.leaderboard.you'))
        ->assertDontSee($w->owner['b']->display_name)
        ->call('setPeriod', 'bogus')
        ->assertSet('period', 'all')
        ->call('setPeriod', 'month')
        ->assertSet('period', 'month');

    actingAs($w->national);
    Filament::setCurrentPanel('admin');
    Livewire::test(LeaderboardPage::class)
        ->set('institution', $w->b->getKey())
        ->assertSee($w->owner['b']->display_name)
        ->assertDontSee($w->publicStudent['a']->display_name);

    actingAs($w->admin['a']);
    Livewire::test(LeaderboardPage::class)
        ->set('institution', $w->b->getKey())
        ->assertSee($w->publicStudent['a']->display_name)
        ->assertDontSee($w->owner['b']->display_name);

    OutreachWorld::moduleOff('gamification');
    actingAs($w->owner['a']);
    get(LeaderboardPage::getUrl(panel: 'student'))->assertForbidden();
});

it('shows the member achievements: totals, rank, earned and locked badges, ledger', function (): void {
    $w = $this->world;
    $owner = $w->owner['a'];
    app(PointsLedger::class)->award($owner, PointSource::EventAttended, $w->event['a']);
    app(PointsLedger::class)->award($owner, PointSource::ProjectAccepted, $w->project['a']);
    app(BadgeAwarder::class)->evaluate($owner);

    actingAs($owner);
    Filament::setCurrentPanel('student');

    Livewire::test(MyAchievements::class)
        ->assertSee('صاحب المبادرة')
        ->assertSee('المشارك النشيط')
        ->assertSee(__('recognition.sources.event_attended', ['subject' => $w->event['a']->title]))
        ->assertSee(__('recognition.sources.project_accepted', ['subject' => $w->project['a']->title]))
        ->assertSee(__('recognition.achievements.progress', ['value' => '1', 'threshold' => '5']))
        ->assertSee(__('recognition.widget.rank_value', ['rank' => 1]));

    actingAs($w->teacher['a']);
    Filament::setCurrentPanel('teacher');
    Livewire::test(MyAchievements::class)->assertSee(__('recognition.achievements.ledger_empty'));

    OutreachWorld::moduleOff('gamification');
    actingAs($owner);
    get(MyAchievements::getUrl(panel: 'student'))->assertForbidden();
});

it('summarises points, rank and latest badges on the student and teacher dashboards', function (): void {
    $w = $this->world;
    app(PointsLedger::class)->award($w->owner['a'], PointSource::ProjectAccepted, $w->project['a']);
    app(BadgeAwarder::class)->evaluate($w->owner['a']);

    expect((new StudentDashboard)->getWidgets())->toContain(RecognitionSummary::class)
        ->and((new TeacherDashboard)->getWidgets())->toContain(RecognitionSummary::class);

    actingAs($w->owner['a']);
    Filament::setCurrentPanel('student');
    expect(RecognitionSummary::canView())->toBeTrue();
    Livewire::test(RecognitionSummary::class)
        ->assertSee('50')
        ->assertSee(__('recognition.widget.rank_value', ['rank' => 1]))
        ->assertSee('صاحب المبادرة');

    OutreachWorld::moduleOff('gamification');
    expect(RecognitionSummary::canView())->toBeFalse();
});

it('erases and exports the recognition data of a member', function (): void {
    $w = $this->world;
    $owner = $w->owner['a'];
    app(PointsLedger::class)->award($owner, PointSource::ProjectAccepted, $w->project['a']);
    recognitionAdjust($owner, 5);
    app(BadgeAwarder::class)->evaluate($owner);
    $eraser = app(RecognitionEraser::class);

    $export = $eraser->export($owner);
    expect($export['total_points'])->toBe(55)
        ->and($export['entries_by_source'])->toBe(['manual' => 1, 'project_accepted' => 1])
        ->and($export['badges'][0]['name'])->toBe('صاحب المبادرة');

    $eraser->erase($owner);

    expect(PointEntry::withoutInstitutionScope()->where('user_id', $owner->getKey())->exists())->toBeFalse()
        ->and(UserBadge::query()->where('user_id', $owner->getKey())->exists())->toBeFalse()
        ->and(PointEntry::withoutInstitutionScope()->where('user_id', $w->owner['b']->getKey())->exists())->toBeFalse();
});

it('seeds demo recognition idempotently without notifications', function (): void {
    $w = $this->world;
    OutreachWorld::moduleOff('gamification');

    (new DemoRecognitionSeeder)->run();
    $count = PointEntry::withoutInstitutionScope()->count();
    (new DemoRecognitionSeeder)->run();

    expect($count)->toBeGreaterThan(0)
        ->and(PointEntry::withoutInstitutionScope()->count())->toBe($count)
        ->and(PointEntry::withoutInstitutionScope()->where('user_id', $w->owner['a']->getKey())->where('source', PointSource::EventAttended->value)->count())->toBe(1)
        ->and(UserBadge::query()->where('user_id', $w->owner['a']->getKey())->where('badge_id', Badge::query()->where('key', 'initiator')->value('id'))->exists())->toBeTrue()
        ->and(app(FeatureSettings::class)->gamification)->toBeFalse();

    Notification::assertNothingSent();
});
