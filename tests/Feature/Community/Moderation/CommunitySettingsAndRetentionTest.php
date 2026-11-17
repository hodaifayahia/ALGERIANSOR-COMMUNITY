<?php

use App\Enums\ReportReason;
use App\Filament\Admin\Pages\Settings\ManageCommunitySettings;
use App\Models\ContentReport;
use App\Notifications\Community\ContentAutoHidden;
use App\Settings\CommunitySettings;
use App\Support\Community\CommunityContent;
use App\Support\Community\ReportService;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The community settings page (Phase 4 contract §8.3: national administrators only) and its effect, the
 * ContentAutoHidden notification payload, and the daily pruning of resolved reports (§10, ADR P4-O).
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
    Filament::setCurrentPanel('admin');
});

it('opens the page to national administrators only, with its translated title', function (): void {
    actingAs($this->world->admin['a']);
    get(ManageCommunitySettings::getUrl(panel: 'admin'))->assertForbidden();

    actingAs($this->world->national);
    get(ManageCommunitySettings::getUrl(panel: 'admin'))
        ->assertOk()
        ->assertSee(__('settings.pages.community.title'))
        ->assertSee(__('moderation.settings.fields.auto_hide_threshold.label'));

    foreach (['ar', 'fr', 'en'] as $locale) {
        expect(__('settings.pages.community.navigation', [], $locale))->not->toBe('settings.pages.community.navigation')
            ->and(__('settings.groups.community', [], $locale))->not->toBe('settings.groups.community');
    }
});

it('saves trimmed, deduplicated lists and the threshold, and the filter applies them at once', function (): void {
    actingAs($this->world->national);

    Livewire::test(ManageCommunitySettings::class)
        ->fillForm([
            'banned_words_ar' => ['  كلمة   مسيئة ', 'كلمة مسيئة', ''],
            'banned_words_fr' => ['Abruti', 'abruti', 'crétin'],
            'auto_hide_threshold' => 5,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(CommunitySettings::class)->refresh();

    expect($settings->banned_words_ar)->toBe(['كلمة مسيئة'])
        ->and($settings->banned_words_fr)->toBe(['Abruti', 'crétin'])
        ->and($settings->auto_hide_threshold)->toBe(5)
        ->and(CommunitySettings::autoHideThreshold())->toBe(5);

    expect(fn () => app(CommunityContent::class)->checkPlain('Quel ABRUTI !', 'title', 160))
        ->toThrow(ValidationException::class);

    app(CommunityContent::class)->checkPlain('Un conseil utile', 'title', 160);
});

it('validates the threshold and the size of the lists', function (): void {
    actingAs($this->world->national);

    Livewire::test(ManageCommunitySettings::class)
        ->fillForm(['auto_hide_threshold' => 1])
        ->call('save')
        ->assertHasFormErrors(['auto_hide_threshold']);

    Livewire::test(ManageCommunitySettings::class)
        ->fillForm(['auto_hide_threshold' => 21])
        ->call('save')
        ->assertHasFormErrors(['auto_hide_threshold']);

    Livewire::test(ManageCommunitySettings::class)
        ->fillForm(['banned_words_fr' => [str_repeat('a', 61)]])
        ->call('save')
        ->assertHasFormErrors();

    Livewire::test(ManageCommunitySettings::class)
        ->fillForm(['banned_words_fr' => array_map(fn (int $i): string => 'mot'.$i, range(1, 201))])
        ->call('save')
        ->assertHasFormErrors(['banned_words_fr']);
});

it('builds the automatic hide notification in the Filament format, naming no reporter', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    $owner = $world->owner['a'];

    $payload = (new ContentAutoHidden($post))->toDatabase($owner);

    expect($payload['viewData'])->toBe(['actor_uuid' => $world->student['a']->uuid, 'target_uuid' => $post->uuid, 'category' => 'community'])
        ->and($payload['title'])->toBe(__('moderation.notifications.auto_hidden.title_post'))
        ->and($payload['body'])->toContain($world->open['a']->name)
        ->and($payload['actions'][0]['url'])->toContain($post->uuid)
        ->and((new ContentAutoHidden($post))->shouldSend($owner, 'database'))->toBeTrue()
        ->and((new ContentAutoHidden($post))->shouldSend($world->owner['b'], 'database'))->toBeFalse()
        ->and((new ContentAutoHidden($post))->via($owner))->toBe(['database']);
});

it('stores the automatic hide notification for the moderators', function (): void {
    $world = $this->world;
    $settings = app(CommunitySettings::class);
    $settings->auto_hide_threshold = 2;
    $settings->save();

    $reports = app(ReportService::class);
    $reports->report($world->outsider['a'], $world->comments['a']['poll'], ReportReason::Spam);
    $reports->report($world->requester['a'], $world->comments['a']['poll'], ReportReason::Spam);

    expect($world->owner['a']->notifications()->where('type', ContentAutoHidden::class)->count())->toBe(1)
        ->and($world->moderator['a']->notifications()->where('type', ContentAutoHidden::class)->count())->toBe(1)
        ->and($world->student['a']->notifications()->count())->toBe(0);
});

it('prunes resolved reports daily', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'model:prune')
            && str_contains((string) $event->command, ContentReport::class));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('45 3 * * *');
});
