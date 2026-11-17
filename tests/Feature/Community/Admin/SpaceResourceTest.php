<?php

use App\Enums\ClubOffice;
use App\Enums\SpaceAccess;
use App\Enums\SpaceKind;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Filament\Admin\Resources\Spaces\Pages\CreateSpace;
use App\Filament\Admin\Resources\Spaces\Pages\EditSpace;
use App\Filament\Admin\Resources\Spaces\Pages\ListSpaces;
use App\Filament\Admin\Resources\Spaces\SpaceResource;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Settings\CommunitySettings;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Feature\Community\Support\CommunityWorld;

/*
 * Spaces and clubs resource (Phase 4 contract §8.3): access per role, CRUD with the owner and clubs, the
 * institution select of national administrators, soft deletion and institution isolation.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
});

function membershipOf(Space $space, User $user): ?SpaceMember
{
    return SpaceMember::query()->where('space_id', $space->id)->where('user_id', $user->id)->first();
}

describe('access', function (): void {
    it('opens the pages to national and institution administrators', function (string $who): void {
        $admin = $who === 'national' ? $this->world->national : $this->world->admin['a'];
        $this->actingAs($admin);

        $this->get(SpaceResource::getUrl('index'))->assertOk();
        $this->get(SpaceResource::getUrl('create'))->assertOk();
        $this->get(SpaceResource::getUrl('edit', ['record' => $this->world->club['a']]))->assertOk();
    })->with(['national', 'institution']);

    it('sends teachers and students back to their own panel', function (string $who, string $panel): void {
        $this->actingAs($this->world->{$who}['a']);

        $this->get(SpaceResource::getUrl('index'))->assertRedirect(url("/{$panel}"));
    })->with([
        'teacher' => ['owner', 'teacher'],
        'student' => ['student', 'student'],
    ]);

    it('keeps partners out of the resource', function (): void {
        $this->actingAs($this->world->partner);

        expect($this->get(SpaceResource::getUrl('index'))->status())->toBeIn([302, 403]);
    });
});

describe('list', function (): void {
    it('lists the spaces of the institution administrator only, with the institution column hidden', function (): void {
        $world = $this->world;
        $this->actingAs($world->admin['a']);

        Livewire::test(ListSpaces::class)
            ->assertCanSeeTableRecords([$world->open['a'], $world->request['a'], $world->invite['a'], $world->club['a']])
            ->assertCanNotSeeTableRecords([$world->open['b'], $world->club['b']])
            ->assertTableColumnHidden('institution.name')
            ->filterTable('kind', SpaceKind::Club->value)
            ->assertCanSeeTableRecords([$world->club['a']])
            ->assertCanNotSeeTableRecords([$world->open['a']]);
    });

    it('lists every institution for a national administrator', function (): void {
        $this->actingAs($this->world->national);

        Livewire::test(ListSpaces::class)
            ->assertCanSeeTableRecords([$this->world->open['a'], $this->world->open['b']]);
    });

    it('shows the owner and the active member count', function (): void {
        $this->actingAs($this->world->admin['a']);

        // Open space of A: owner, moderator, student and the muted member are active; the banned member is not.
        Livewire::test(ListSpaces::class)
            ->assertTableColumnStateSet('owner', $this->world->owner['a']->display_name, $this->world->open['a'])
            ->assertTableColumnStateSet('active_memberships_count', 4, $this->world->open['a']);
    });
});

describe('create', function (): void {
    it('creates a club in the administrator’s institution with its owner as first member', function (): void {
        $world = $this->world;
        $this->actingAs($world->admin['a']);

        Livewire::test(CreateSpace::class)
            ->assertFormFieldHidden('institution_id')
            ->fillForm([
                'kind' => SpaceKind::Club->value,
                'access' => SpaceAccess::Request->value,
                'name' => 'نادي الروبوتيك',
                'description' => 'نادٍ لتصميم الروبوتات وبرمجتها.',
                'rules' => 'الحضور المنتظم.',
                'owner_id' => $world->outsider['a']->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $club = Space::query()->where('name', 'نادي الروبوتيك')->sole();

        expect($club)
            ->institution_id->toBe($world->a->id)
            ->kind->toBe(SpaceKind::Club)
            ->access->toBe(SpaceAccess::Request)
            ->created_by->toBe($world->outsider['a']->id)
            ->and(membershipOf($club, $world->outsider['a']))
            ->role->toBe(SpaceRole::Owner)
            ->status->toBe(SpaceMemberStatus::Active);
    });

    it('lets a national administrator create a space in another institution', function (): void {
        $world = $this->world;
        $this->actingAs($world->national);

        Livewire::test(CreateSpace::class)
            ->assertFormFieldVisible('institution_id')
            ->fillForm([
                'institution_id' => $world->b->id,
                'kind' => SpaceKind::Community->value,
                'access' => SpaceAccess::Open->value,
                'name' => 'فضاء المؤسسة الثانية',
                'owner_id' => $world->student['b']->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $space = Space::withoutGlobalScopes()->where('name', 'فضاء المؤسسة الثانية')->sole();

        expect($space->institution_id)->toBe($world->b->id)
            ->and(membershipOf($space, $world->student['b'])?->role)->toBe(SpaceRole::Owner);
    });

    it('refuses an owner who does not take part in the community of the institution', function (Closure $owner): void {
        $this->actingAs($this->world->admin['a']);

        Livewire::test(CreateSpace::class)
            ->fillForm([
                'kind' => SpaceKind::Community->value,
                'access' => SpaceAccess::Open->value,
                'name' => 'فضاء جديد',
                'owner_id' => $owner($this->world)->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['owner_id']);

        expect(Space::query()->where('name', 'فضاء جديد')->exists())->toBeFalse();
    })->with([
        'member of another institution' => [fn (CommunityWorld $world): User => $world->student['b']],
        'institution administrator' => [fn (CommunityWorld $world): User => $world->admin['a']],
    ]);

    it('refuses a banned word in the name', function (): void {
        app(CommunitySettings::class)->fill(['banned_words_ar' => ['كلمةممنوعة']])->save();
        $this->actingAs($this->world->admin['a']);

        Livewire::test(CreateSpace::class)
            ->fillForm([
                'kind' => SpaceKind::Community->value,
                'access' => SpaceAccess::Open->value,
                'name' => 'فضاء كلمةممنوعة',
                'owner_id' => $this->world->owner['a']->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['name']);
    });

    it('validates the required fields', function (): void {
        $this->actingAs($this->world->admin['a']);

        Livewire::test(CreateSpace::class)
            ->fillForm(['name' => null, 'owner_id' => null])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'owner_id' => 'required']);
    });
});

describe('edit', function (): void {
    it('updates a space and transfers its ownership', function (): void {
        $world = $this->world;
        $space = $world->open['a'];
        $this->actingAs($world->admin['a']);

        Livewire::test(EditSpace::class, ['record' => $space->getRouteKey()])
            ->assertFormSet(['owner_id' => $world->owner['a']->id])
            ->assertFormFieldDisabled('institution_id')
            ->fillForm([
                'name' => 'فضاء مفتوح مجدَّد',
                'access' => SpaceAccess::Request->value,
                'owner_id' => $world->student['a']->id,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($space->refresh())
            ->name->toBe('فضاء مفتوح مجدَّد')
            ->access->toBe(SpaceAccess::Request)
            ->and(membershipOf($space, $world->student['a'])?->role)->toBe(SpaceRole::Owner)
            ->and(membershipOf($space, $world->owner['a'])?->role)->toBe(SpaceRole::Moderator);
    });

    it('clears the club offices of a club that becomes an ordinary space', function (): void {
        $world = $this->world;
        $club = $world->club['a'];
        membershipOf($club, $world->student['a'])?->forceFill(['club_office' => ClubOffice::President])->save();
        $this->actingAs($world->admin['a']);

        Livewire::test(EditSpace::class, ['record' => $club->getRouteKey()])
            ->fillForm(['kind' => SpaceKind::Community->value])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(membershipOf($club, $world->student['a'])?->club_office)->toBeNull();
    });

    it('refuses an owner from another institution', function (): void {
        $world = $this->world;
        $this->actingAs($world->national);

        Livewire::test(EditSpace::class, ['record' => $world->open['a']->getRouteKey()])
            ->fillForm(['owner_id' => $world->student['b']->id])
            ->call('save')
            ->assertHasFormErrors(['owner_id']);

        expect(membershipOf($world->open['a'], $world->owner['a'])?->role)->toBe(SpaceRole::Owner);
    });

    it('answers 404 for a space of another institution', function (): void {
        $this->actingAs($this->world->admin['a']);

        $this->get(SpaceResource::getUrl('edit', ['record' => $this->world->open['b']]))->assertNotFound();
    });
});

describe('deletion', function (): void {
    it('soft deletes, restores and erases a space', function (): void {
        $space = $this->world->request['a'];
        $this->actingAs($this->world->admin['a']);

        Livewire::test(ListSpaces::class)
            ->callAction(TestAction::make('delete')->table($space));

        $this->assertSoftDeleted($space);

        Livewire::test(ListSpaces::class)
            ->filterTable('trashed', false)
            ->assertCanSeeTableRecords([$space])
            ->callAction(TestAction::make('restore')->table($space));

        expect($space->refresh()->trashed())->toBeFalse();

        $space->delete();

        Livewire::test(EditSpace::class, ['record' => $space->getRouteKey()])
            ->callAction('forceDelete');

        expect(Space::withTrashed()->whereKey($space->id)->exists())->toBeFalse();
    });

    it('authorises each space of a bulk deletion', function (): void {
        $this->actingAs($this->world->admin['a']);
        $spaces = [$this->world->open['a'], $this->world->club['a']];

        Livewire::test(ListSpaces::class)
            ->selectTableRecords(array_map(fn (Space $space): int => $space->id, $spaces))
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        foreach ($spaces as $space) {
            $this->assertSoftDeleted($space);
        }
    });
});
