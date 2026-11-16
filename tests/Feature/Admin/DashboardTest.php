<?php

use App\Enums\AccountStatus;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Widgets\MembersByFacultyChart;
use App\Filament\Admin\Widgets\MembersOverview;
use App\Filament\Admin\Widgets\PendingApprovals;
use App\Filament\Admin\Widgets\RegistrationsChart;
use App\Filament\Admin\Widgets\Support\MemberStatistics;
use App\Filament\Admin\Widgets\WelcomeCard;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Notifications\Admin\TeacherAccountApproved;
use App\Notifications\Admin\TeacherAccountRejected;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-16 10:00:00'));
});

/**
 * The cards of a rendered members overview widget, keyed by label.
 *
 * @return Collection<string, Stat>
 */
function membersOverviewCards(Testable $widget): Collection
{
    return collect(invade($widget->instance())->getStats())
        ->keyBy(fn (Stat $card): string => (string) $card->getLabel());
}

describe('member statistics', function (): void {
    it('counts members, member types, pending accounts and new registrations', function (): void {
        createUser(Role::Student);
        createUser(Role::Student, ['created_at' => now()->subMonths(3)]);
        createUser(Role::Teacher, ['created_at' => now()->subMonths(2)]);
        createStaff(['created_at' => now()->subYear()]);
        User::factory()->teacher()->pending()->create();
        User::factory()->student()->suspended()->create(['created_at' => now()->subMonths(5)]);
        createUser(Role::Student)->delete();
        User::factory()->alumni(2025)->create(['created_at' => now()->subYears(3)]);

        // Alumni are counted apart: "students" are current students only.
        expect((new MemberStatistics)->totals())->toBe([
            'members' => 5,
            'registered' => 7,
            'students' => 2,
            'teachers' => 1,
            'staff' => 1,
            'alumni' => 1,
            'pending' => 1,
            'new_this_month' => 2,
        ]);
    });

    it('builds twelve-month series, oldest month first', function (): void {
        createUser(Role::Student, ['created_at' => now()->subMonths(14)]);
        createUser(Role::Student, ['created_at' => now()->subMonths(11)->startOfMonth()]);
        createUser(Role::Teacher, ['created_at' => now()->subMonths(2)]);
        User::factory()->teacher()->pending()->create(['created_at' => now()->subMonths(2)]);
        createUser(Role::Student);

        $statistics = new MemberStatistics;

        expect($statistics->months())->toHaveCount(12)
            ->and($statistics->months()[0])->toBe('2025-12')
            ->and($statistics->months()[11])->toBe('2026-11')
            ->and($statistics->registrations())->toBe([1, 0, 0, 0, 0, 0, 0, 0, 0, 2, 0, 1])
            ->and($statistics->registrations(memberType: MemberType::Teacher))->toBe([0, 0, 0, 0, 0, 0, 0, 0, 0, 2, 0, 0])
            ->and($statistics->pendingRegistrations())->toBe([0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 0, 0])
            ->and($statistics->activeMembersGrowth())->toBe([2, 2, 2, 2, 2, 2, 2, 2, 2, 3, 3, 4])
            ->and($statistics->activeMembersGrowth(memberType: MemberType::Student))->toBe([2, 2, 2, 2, 2, 2, 2, 2, 2, 2, 2, 3]);
    });

    it('counts active members per faculty and member type', function (): void {
        $department = Department::factory()->create();
        $faculty = $department->faculty;
        $academic = ['faculty_id' => $faculty->id, 'department_id' => $department->id];

        createUser(Role::Student, [], $academic);
        createUser(Role::Student, [], $academic);
        createUser(Role::Teacher, [], $academic);
        User::factory()->student($academic)->suspended()->create();
        $alumnus = User::factory()->alumni()->create();
        $alumnus->profile?->update($academic);
        $emptyInactive = Faculty::factory()->inactive()->create();

        $rows = collect((new MemberStatistics)->membersByFaculty())->keyBy(fn (array $row): int => $row['faculty']->id);

        expect($rows[$faculty->id])->toMatchArray(['student' => 2, 'teacher' => 1, 'staff' => 0, 'alumni' => 1, 'total' => 4])
            ->and($rows->has($emptyInactive->id))->toBeFalse();
    });
});

describe('dashboard', function (): void {
    it('shows the membership widgets to administrators', function (): void {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

        expect(MembersOverview::canView())->toBeTrue()
            ->and(PendingApprovals::canView())->toBeTrue()
            ->and(RegistrationsChart::canView())->toBeTrue()
            ->and(MembersByFacultyChart::canView())->toBeTrue()
            ->and(WelcomeCard::canView())->toBeFalse();

        $this->get(Dashboard::getUrl())
            ->assertOk()
            ->assertSeeLivewire(MembersOverview::class)
            ->assertSeeLivewire(PendingApprovals::class)
            ->assertDontSee(__('admin.widgets.welcome.coming_heading'));
    });

    it('greets media cell members instead', function (): void {
        $member = createUser(Role::MediaCell);
        $this->actingAs($member);

        expect(MembersOverview::canView())->toBeFalse()
            ->and(PendingApprovals::canView())->toBeFalse()
            ->and(RegistrationsChart::canView())->toBeFalse()
            ->and(MembersByFacultyChart::canView())->toBeFalse()
            ->and(WelcomeCard::canView())->toBeTrue();

        $this->get(Dashboard::getUrl())
            ->assertOk()
            ->assertSee(__('admin.widgets.welcome.heading', ['name' => $member->display_name]))
            ->assertSee(__('admin.widgets.welcome.coming_heading'))
            ->assertDontSeeLivewire(MembersOverview::class);
    });

    it('refuses the membership widgets to media cell members', function (): void {
        $this->actingAs(createUser(Role::MediaCell));

        Livewire::test(MembersOverview::class)->assertForbidden();
    });

    it('renders the KPI values', function (): void {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
        User::factory()->teacher()->count(2)->create();
        User::factory()->student()->count(2)->create();
        createUser(Role::Student, ['created_at' => now()->subMonths(3)]);
        User::factory()->teacher()->pending()->count(4)->create();

        $widget = Livewire::test(MembersOverview::class);

        $widget->assertOk()
            ->assertSee(__('admin.widgets.members_overview.pending'))
            ->assertSee(__('admin.widgets.members_overview.pending_description'));

        $cards = membersOverviewCards($widget);

        expect($cards->map(fn (Stat $card): mixed => $card->getValue())->all())->toBe([
            __('admin.widgets.members_overview.members') => '6',
            __('admin.widgets.members_overview.students') => '3',
            __('admin.widgets.members_overview.teachers') => '2',
            __('admin.widgets.members_overview.staff') => '1',
            __('admin.widgets.members_overview.alumni') => '0',
            __('admin.widgets.members_overview.pending') => '4',
            __('admin.widgets.members_overview.new_this_month') => '9',
        ]);

        expect($cards[__('admin.widgets.members_overview.members')]->getDescription())
            ->toBe(__('admin.widgets.members_overview.members_description', ['count' => '10']));
    });

    it('formats the KPI values in the number format of the interface language', function (): void {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
        User::factory()->count(1000)->createQuietly();
        User::factory()->teacher()->pending()->count(2)->create();
        app()->setLocale('fr');

        $cards = membersOverviewCards(Livewire::test(MembersOverview::class)->assertOk());

        expect($cards[__('admin.widgets.members_overview.members')]->getValue())->toBe("1\u{202F}001");

        expect($cards[__('admin.widgets.members_overview.members')]->getDescription())
            ->toBe(__('admin.widgets.members_overview.members_description', ['count' => "1\u{202F}003"]));

        expect($cards[__('admin.widgets.members_overview.new_this_month')]->getValue())->toBe("1\u{202F}003");
    });

    it('renders the charts with a screen-reader table of their values', function (): void {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
        $department = Department::factory()->create();
        $department->faculty->update(['short_name' => ['ar' => 'كلية التجربة']]);
        createUser(Role::Student, [], ['faculty_id' => $department->faculty_id, 'department_id' => $department->id]);

        Livewire::test(MembersByFacultyChart::class)
            ->assertOk()
            ->assertSee(__('admin.widgets.members_by_faculty.heading'))
            ->assertSee('كلية التجربة')
            ->assertSee(MemberType::Student->getLabel());

        Livewire::test(RegistrationsChart::class)
            ->assertOk()
            ->assertSee(__('admin.widgets.registrations.month'))
            ->assertSee(__('admin.widgets.registrations.total'));
    });

    it('lets the registrations chart switch periods and ignores unknown ones', function (string $filter, int $months): void {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

        $chart = Livewire::test(RegistrationsChart::class)->set('filter', $filter);
        $data = invade($chart->instance())->getData();

        expect($data['labels'])->toHaveCount($months)
            ->and($data['datasets'])->toHaveCount(5);
    })->with([
        'six months' => ['6', 6],
        'two years' => ['24', 24],
        'unknown period' => ['999', 12],
    ]);
});

describe('pending approvals widget', function (): void {
    beforeEach(function (): void {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    });

    it('lists pending accounts, oldest first', function (): void {
        $older = User::factory()->teacher()->pending()->create(['created_at' => now()->subDays(5)]);
        $newer = User::factory()->teacher()->pending()->create(['created_at' => now()->subDay()]);
        $active = createUser(Role::Teacher);

        Livewire::test(PendingApprovals::class)
            ->assertCanSeeTableRecords([$older, $newer], inOrder: true)
            ->assertCanNotSeeTableRecords([$active]);
    });

    it('approves and rejects inline', function (): void {
        Notification::fake();
        $approved = User::factory()->teacher()->pending()->create();
        $rejected = User::factory()->teacher()->pending()->create();

        Livewire::test(PendingApprovals::class)
            ->callAction(TestAction::make('approve')->table($approved))
            ->callAction(TestAction::make('reject')->table($rejected), data: ['reason' => 'طلب مكرر.'])
            ->assertHasNoFormErrors()
            ->assertCanNotSeeTableRecords([$approved, $rejected]);

        expect($approved->refresh()->status)->toBe(AccountStatus::Active)
            ->and($rejected->refresh()->status)->toBe(AccountStatus::Rejected);

        Notification::assertSentTo($approved, TeacherAccountApproved::class);
        Notification::assertSentTo($rejected, TeacherAccountRejected::class);
    });
});
