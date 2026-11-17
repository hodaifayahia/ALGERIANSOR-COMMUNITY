<?php

use App\Enums\Locale;
use App\Enums\NewsletterSubscriptionStatus;
use App\Enums\Role;
use App\Filament\Admin\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Filament\Admin\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Filament\Admin\Resources\NewsletterSubscribers\Pages\ViewNewsletterSubscriber;
use App\Filament\Admin\Resources\NewsletterSubscribers\Support\ConfirmedSubscribersExport;
use App\Models\Activity;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

/*
 * Newsletter subscribers in admin (Phase 3 contract §8.2, §9.2): list, filter, view and delete; the CSV export of
 * confirmed addresses is reserved to `Export:NewsletterSubscriber` (national administrators), escapes spreadsheet
 * formulas, starts with a UTF-8 BOM, writes nothing to disk and leaves one institution-less activity entry.
 */

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($this->admin);
});

it('lists, filters and deletes subscribers', function (): void {
    $pending = NewsletterSubscriber::factory()->create(['locale' => Locale::Fr]);
    $confirmed = NewsletterSubscriber::factory()->confirmed()->create(['locale' => Locale::Ar]);

    Livewire::test(ListNewsletterSubscribers::class)
        ->assertCanSeeTableRecords([$pending, $confirmed])
        ->filterTable('status', NewsletterSubscriptionStatus::Confirmed->value)
        ->assertCanSeeTableRecords([$confirmed])
        ->assertCanNotSeeTableRecords([$pending])
        ->resetTableFilters()
        ->filterTable('locale', Locale::Fr->value)
        ->assertCanSeeTableRecords([$pending])
        ->assertCanNotSeeTableRecords([$confirmed]);

    Livewire::test(ViewNewsletterSubscriber::class, ['record' => $pending->getRouteKey()])
        ->assertOk()
        ->callAction(DeleteAction::class);

    expect(NewsletterSubscriber::query()->whereKey($pending->id)->exists())->toBeFalse();
});

it('has no create or edit page', function (): void {
    expect(array_keys(NewsletterSubscriberResource::getPages()))->toBe(['index', 'view'])
        ->and(NewsletterSubscriberResource::canCreate())->toBeFalse();
});

it('exports only the confirmed addresses as a CSV with a BOM and escaped formulas', function (): void {
    NewsletterSubscriber::factory()->create(['email' => 'pending@example.com']);
    NewsletterSubscriber::factory()->confirmed()->create([
        'email' => 'reader@example.com',
        'locale' => Locale::Fr,
        'confirmed_at' => '2026-11-01 10:00:00',
    ]);
    NewsletterSubscriber::factory()->confirmed()->create([
        'email' => '=cmd@example.com',
        'locale' => Locale::Ar,
        'confirmed_at' => '2026-11-02 10:00:00',
    ]);

    $csv = ConfirmedSubscribersExport::csv();
    $lines = array_values(array_filter(explode("\n", substr($csv, 3))));

    expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF")
        ->and($lines[0])->toBe('email,locale,confirmed_at,consent_version,unsubscribe_url')
        ->and($lines)->toHaveCount(3)
        ->and($lines[1])->toStartWith('reader@example.com,fr,2026-11-01T10:00:00')
        ->and($lines[2])->toStartWith("'=cmd@example.com,ar,")
        ->and($csv)->not->toContain('pending@example.com');
});

it('gives every exported subscriber a working one-click unsubscribe link of their own', function (): void {
    $reader = NewsletterSubscriber::factory()->confirmed()->create(['email' => 'reader@example.com']);
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'other@example.com']);

    $rows = array_map(
        fn (string $line): array => str_getcsv($line, ',', '"', ''),
        array_values(array_filter(explode("\n", substr(ConfirmedSubscribersExport::csv(), 3)))),
    );
    $header = array_shift($rows);
    $links = array_column(array_map(fn (array $row): array => array_combine($header, $row), $rows), 'unsubscribe_url', 'email');

    expect($links)->toHaveCount(2)
        ->and($links['reader@example.com'])->toBe($reader->unsubscribeUrl())
        ->and($links['reader@example.com'])->not->toBe($links['other@example.com']);

    $this->post($links['reader@example.com'])->assertOk();

    expect(NewsletterSubscriber::query()->pluck('email')->all())->toBe(['other@example.com']);
});

it('exports every confirmed address exactly once across chunks, oldest confirmation first', function (): void {
    // Ids in the opposite order of the confirmation dates: the newest row confirmed first.
    $emails = [];

    foreach (range(1, 5) as $index) {
        $emails[] = NewsletterSubscriber::factory()->confirmed()->create([
            'email' => "reader{$index}@example.com",
            'confirmed_at' => now()->subDays($index),
        ])->email;
    }

    $lines = array_values(array_filter(explode("\n", substr(ConfirmedSubscribersExport::csv(chunkSize: 2), 3))));
    $exported = array_map(fn (string $line): string => explode(',', $line)[0], array_slice($lines, 1));

    expect($exported)->toBe(array_reverse($emails))
        ->and(count($exported))->toBe(ConfirmedSubscribersExport::count());
});

it('streams the export from the list page without writing a file and logs it once', function (): void {
    NewsletterSubscriber::factory()->confirmed()->count(2)->create();
    $csvFiles = fn (): int => collect(File::allFiles(storage_path('app')))
        ->filter(fn (SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.csv'))
        ->count();
    $csvBefore = $csvFiles();

    Livewire::test(ListNewsletterSubscribers::class)
        ->callAction(TestAction::make('exportConfirmed'))
        ->assertHasNoActionErrors()
        ->assertFileDownloaded(ConfirmedSubscribersExport::filename());

    $entry = Activity::query()->withoutGlobalScopes()->where('log_name', 'newsletter')->sole();

    expect($entry->event)->toBe('exported')
        ->and($entry->getProperty('count'))->toBe(2)
        ->and($entry->institution_id)->toBeNull()
        ->and($entry->causer_id)->toBe($this->admin->id)
        ->and(json_encode($entry->properties))->not->toContain('@example.com')
        ->and($csvFiles())->toBe($csvBefore);
});

it('hides the export from a member who may list subscribers but not export them', function (): void {
    $reader = createUser(Role::MediaCell);
    $reader->givePermissionTo(['ViewAny:NewsletterSubscriber', 'View:NewsletterSubscriber']);

    $this->actingAs($reader);

    Livewire::test(ListNewsletterSubscribers::class)
        ->assertOk()
        ->assertActionHidden(TestAction::make('exportConfirmed'));

    $this->actingAs($this->admin);

    Livewire::test(ListNewsletterSubscribers::class)->assertActionVisible(TestAction::make('exportConfirmed'));
});

it('refuses the subscribers list and the export to the media cell and the institution administrator', function (Closure $makeUser): void {
    $user = $makeUser();

    $this->actingAs($user)->get(NewsletterSubscriberResource::getUrl('index'))->assertForbidden();

    expect($user->can('export', NewsletterSubscriber::class))->toBeFalse()
        ->and($user->can('viewAny', NewsletterSubscriber::class))->toBeFalse();
})->with([
    'media cell' => [fn (): User => createUser(Role::MediaCell)],
    'institution administrator' => [fn (): User => User::factory()->institutionAdmin()->withTwoFactor()->create()],
]);

it('gives no other role access to subscribers', function (Role $role): void {
    $user = createUser($role);

    $this->actingAs($user);

    expect(NewsletterSubscriberResource::canViewAny())->toBeFalse()
        ->and($user->can('export', NewsletterSubscriber::class))->toBeFalse();
})->with([Role::Teacher, Role::Student, Role::Partner]);
