<?php

use App\Enums\AccountStatus;
use App\Filament\Shared\Pages\Talents\TalentDirectory;
use App\Filament\Shared\Pages\Talents\TalentProfileView;
use App\Models\TalentProfile;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Talents\TalentDirectory as TalentDirectoryQuery;
use App\Support\Talents\TalentProfileService;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Outreach\Support\OutreachWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

/*
 * Talent directory and public page (Phase 8 contract §8.1, §8.3, §13 p8-talents, ADR P8-B): visibility per viewer,
 * search filters, the administrators' hide action, the profile view, and the public `/talents` page.
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
});

/**
 * UUIDs of the directory as seen by a viewer, read the way the page does (signed in, scoped).
 *
 * @param  array<string, mixed>  $filters
 * @return list<string>
 */
function directoryFor(User $viewer, array $filters = []): array
{
    actingAs($viewer);
    CurrentInstitution::instance()->resolveFor($viewer);

    return app(TalentDirectoryQuery::class)->search($viewer, $filters)->pluck('uuid')->sort()->values()->all();
}

/**
 * @param  list<TalentProfile>  $profiles
 * @return list<string>
 */
function uuidsOf(array $profiles): array
{
    return collect($profiles)->pluck('uuid')->sort()->values()->all();
}

it('shows each viewer the profiles of the visibility rules', function (): void {
    $w = $this->world;

    expect(directoryFor($w->outsider['a']))->toBe(uuidsOf([$w->ownerProfile['a'], $w->publicProfile['a']]))
        ->and(directoryFor($w->privateStudent['a']))->toBe(uuidsOf([$w->ownerProfile['a'], $w->publicProfile['a'], $w->privateProfile['a']]))
        ->and(directoryFor($w->teacher['b']))->toBe(uuidsOf([$w->ownerProfile['b'], $w->publicProfile['b']]))
        ->and(directoryFor($w->partner))->toBe(uuidsOf([$w->publicProfile['a'], $w->publicProfile['b']]))
        ->and(directoryFor($w->national))->toBe(uuidsOf([$w->ownerProfile['a'], $w->publicProfile['a'], $w->ownerProfile['b'], $w->publicProfile['b']]))
        ->and(directoryFor($w->admin['a']))->toBe(uuidsOf([$w->ownerProfile['a'], $w->publicProfile['a']]));
});

it('keeps hidden profiles and inactive owners out, except for moderators and the owner', function (): void {
    $w = $this->world;
    $w->ownerProfile['a']->forceFill(['hidden_at' => now(), 'hidden_by' => $w->admin['a']->getKey()])->save();
    $w->publicStudent['a']->forceFill(['status' => AccountStatus::Suspended])->save();

    expect(directoryFor($w->outsider['a']))->toBe([])
        ->and(directoryFor($w->owner['a']))->toBe(uuidsOf([$w->ownerProfile['a']]))
        ->and(directoryFor($w->admin['a']))->toBe(uuidsOf([$w->ownerProfile['a']]));
});

it('filters by text, category and openness', function (): void {
    $w = $this->world;
    DB::table('talent_profiles')->where('id', $w->ownerProfile['a']->getKey())->update([
        'headline' => 'مصمّمة جرافيك',
        'skills' => json_encode(['Figma', 'رسم رقمي']),
        'categories' => json_encode(['design']),
        'is_open_to_opportunities' => false,
    ]);
    DB::table('talent_profiles')->where('id', $w->publicProfile['a']->getKey())->update([
        'headline' => 'مطوّر ويب',
        'skills' => json_encode(['Laravel']),
        'categories' => json_encode(['programming']),
        'is_open_to_opportunities' => true,
    ]);
    $viewer = $w->teacher['a'];

    expect(directoryFor($viewer, ['q' => 'جرافيك']))->toBe(uuidsOf([$w->ownerProfile['a']]))
        ->and(directoryFor($viewer, ['q' => 'رسم']))->toBe(uuidsOf([$w->ownerProfile['a']]))
        ->and(directoryFor($viewer, ['q' => 'laravel']))->toBe(uuidsOf([$w->publicProfile['a']]))
        ->and(directoryFor($viewer, ['q' => $w->publicStudent['a']->name]))->toContain($w->publicProfile['a']->uuid)
        ->and(directoryFor($viewer, ['category' => 'design']))->toBe(uuidsOf([$w->ownerProfile['a']]))
        ->and(directoryFor($viewer, ['open' => true]))->toBe(uuidsOf([$w->publicProfile['a']]))
        ->and(directoryFor($viewer, ['q' => '%']))->toHaveCount(2);
});

it('renders the directory cards and the profile view within the rules', function (): void {
    $w = $this->world;

    actingAs($w->outsider['a']);
    get(TalentDirectory::getUrl(panel: 'student'))
        ->assertOk()
        ->assertSee($w->ownerProfile['a']->headline)
        ->assertDontSee('data-talent="'.$w->privateProfile['a']->uuid.'"', false)
        ->assertDontSee('data-talent="'.$w->ownerProfile['b']->uuid.'"', false);

    get(TalentProfileView::getUrl(['profile' => $w->ownerProfile['a']->uuid], panel: 'student'))
        ->assertOk()
        ->assertSee('rel="noopener nofollow ugc"', false);
    get(TalentProfileView::getUrl(['profile' => $w->privateProfile['a']->uuid], panel: 'student'))->assertNotFound();
    get(TalentProfileView::getUrl(['profile' => $w->ownerProfile['b']->uuid], panel: 'student'))->assertNotFound();

    actingAs($w->partner);
    get(TalentProfileView::getUrl(['profile' => $w->ownerProfile['a']->uuid], panel: 'partner'))->assertNotFound();
});

it('lets administrators of the institution hide and show a profile', function (): void {
    $w = $this->world;
    actingAs($w->admin['a']);
    Filament::setCurrentPanel('admin');

    livewire(TalentDirectory::class)
        ->call('toggleHidden', $w->ownerProfile['a']->uuid)
        ->assertNotified(__('talents.directory.hidden_done'));

    expect($w->ownerProfile['a']->refresh()->isHidden())->toBeTrue()
        ->and($w->ownerProfile['a']->hidden_by)->toBe($w->admin['a']->getKey())
        ->and(DB::table('activity_log')->where('event', TalentProfileService::EVENT_HIDDEN)->count())->toBe(1);

    livewire(TalentDirectory::class)->call('toggleHidden', $w->ownerProfile['a']->uuid);
    expect($w->ownerProfile['a']->refresh()->isHidden())->toBeFalse();

    livewire(TalentDirectory::class)->call('toggleHidden', $w->ownerProfile['b']->uuid)->assertNotFound();
    expect($w->ownerProfile['b']->refresh()->isHidden())->toBeFalse();
});

it('refuses the hide action to students and teachers', function (): void {
    $w = $this->world;
    actingAs($w->teacher['a']);
    Filament::setCurrentPanel('teacher');

    livewire(TalentDirectory::class)->call('toggleHidden', $w->ownerProfile['a']->uuid)->assertNotFound();
    expect($w->ownerProfile['a']->refresh()->isHidden())->toBeFalse();
});

it('lists only public profiles on the public page, without contact data or files', function (string $path): void {
    $w = $this->world;
    $w->publicProfile['b']->forceFill(['hidden_at' => now()])->save();

    $response = get($path)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('talents/Index')
            ->has('talents', 1)
            ->where('talents.0.uuid', $w->publicProfile['a']->uuid)
            ->where('talents.0.headline', $w->publicProfile['a']->headline)
            ->missing('talents.0.email')
            ->missing('talents.0.links'));

    $content = (string) $response->getContent();
    expect($content)->not->toContain($w->publicStudent['a']->email)
        ->and($content)->not->toContain($w->ownerProfile['a']->uuid)
        ->and($content)->not->toContain('talents/files');
})->with(['/talents', '/fr/talents', '/en/talents']);

it('answers 404 on the public page while the module is off', function (): void {
    OutreachWorld::moduleOff('talents');

    get('/talents')->assertNotFound();
});
