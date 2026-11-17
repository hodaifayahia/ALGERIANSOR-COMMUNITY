<?php

use App\Enums\ContactCategory;
use App\Enums\ContactMessageStatus;
use App\Enums\Role;
use App\Filament\Admin\Resources\ContactMessages\Actions\ContactMessageActions;
use App\Filament\Admin\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Admin\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Admin\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Models\Activity;
use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\PublicSite\NewContactMessage;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
 * The contact inbox (Phase 3 contract §8.1, §9.2): national administrators list, filter, read and handle messages
 * (status, assignment, internal note, mailto reply, delete, restore, erase); institution administrators, the media
 * cell, teachers, students and partners have no access.
 */

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($this->admin);
});

it('lists messages newest first and filters them by status and topic', function (): void {
    $old = ContactMessage::factory()->create(['category' => ContactCategory::Press, 'created_at' => now()->subDays(2)]);
    $answered = ContactMessage::factory()->status(ContactMessageStatus::Answered)->create(['category' => ContactCategory::Technical]);
    $new = ContactMessage::factory()->create(['category' => ContactCategory::Press]);

    Livewire::test(ListContactMessages::class)
        ->assertCanSeeTableRecords([$new, $answered, $old], inOrder: true)
        ->filterTable('status', ContactMessageStatus::Answered->value)
        ->assertCanSeeTableRecords([$answered])
        ->assertCanNotSeeTableRecords([$new, $old])
        ->resetTableFilters()
        ->filterTable('category', ContactCategory::Press->value)
        ->assertCanSeeTableRecords([$new, $old])
        ->assertCanNotSeeTableRecords([$answered]);
});

it('shows a message on its page with the reply link', function (): void {
    $message = ContactMessage::factory()->create([
        'email' => 'sender@example.com',
        'subject' => 'Partenariat',
        'message' => 'Le texte complet du message.',
    ]);

    $this->get(ContactMessageResource::getUrl('view', ['record' => $message]))
        ->assertOk()
        ->assertSee('Le texte complet du message.');

    expect(ContactMessageActions::mailto($message))->toStartWith('mailto:sender@example.com?subject=');
});

it('changes the status, records when it was handled and logs the change without the message', function (): void {
    $message = ContactMessage::factory()->create(['message' => 'Texte privé du visiteur.']);

    Livewire::test(ViewContactMessage::class, ['record' => $message->getRouteKey()])
        ->callAction(TestAction::make('status_answered'))
        ->assertHasNoActionErrors();

    $message->refresh();

    expect($message->status)->toBe(ContactMessageStatus::Answered)
        ->and($message->handled_at)->not->toBeNull();

    $entry = Activity::query()->withoutGlobalScopes()
        ->where('subject_type', $message->getMorphClass())
        ->where('subject_id', $message->id)
        ->where('event', 'updated')
        ->sole();

    expect($entry->log_name)->toBe('engagement')
        ->and($entry->institution_id)->toBeNull()
        ->and(json_encode($entry->attribute_changes))->not->toContain('Texte privé');

    Livewire::test(ViewContactMessage::class, ['record' => $message->getRouteKey()])
        ->callAction(TestAction::make('status_in_progress'));

    expect($message->fresh()->status)->toBe(ContactMessageStatus::InProgress)
        ->and($message->fresh()->handled_at)->toBeNull();
});

it('marks a message as spam from the table', function (): void {
    $message = ContactMessage::factory()->create();

    Livewire::test(ListContactMessages::class)
        ->callAction(TestAction::make('status_spam')->table($message));

    expect($message->fresh()->status)->toBe(ContactMessageStatus::Spam);
});

it('assigns a message to the administrator and keeps an internal note', function (): void {
    $message = ContactMessage::factory()->create();

    Livewire::test(ViewContactMessage::class, ['record' => $message->getRouteKey()])
        ->callAction(TestAction::make('assignToMe'))
        ->callAction(TestAction::make('note'), data: ['admin_note' => 'Rappeler mardi.'])
        ->assertHasNoActionErrors();

    expect($message->fresh()->assigned_to)->toBe($this->admin->id)
        ->and($message->fresh()->admin_note)->toBe('Rappeler mardi.');
});

it('deletes, restores and erases a message', function (): void {
    $message = ContactMessage::factory()->create();

    Livewire::test(ViewContactMessage::class, ['record' => $message->getRouteKey()])
        ->callAction(DeleteAction::class);

    expect($message->fresh()->trashed())->toBeTrue();

    Livewire::test(ViewContactMessage::class, ['record' => $message->getRouteKey()])
        ->callAction(RestoreAction::class);

    expect($message->fresh()->trashed())->toBeFalse();

    $message->delete();

    Livewire::test(ViewContactMessage::class, ['record' => $message->getRouteKey()])
        ->callAction(ForceDeleteAction::class);

    expect(ContactMessage::withTrashed()->whereKey($message->id)->exists())->toBeFalse();
});

it('erases the bell entries and audit entries of a message erased from the view page, the table or in bulk', function (Closure $erase): void {
    $messages = ContactMessage::factory()->count(2)->create();
    $kept = ContactMessage::factory()->create();

    foreach ([...$messages, $kept] as $message) {
        $this->admin->notify(new NewContactMessage($message));
        $message->forceFill(['status' => ContactMessageStatus::InProgress])->save();
    }

    $messages->each->delete();

    $erase($messages);

    $bellUuids = DB::table('notifications')->where('type', NewContactMessage::class)->pluck('data')
        ->map(fn (string $data): mixed => data_get(json_decode($data, true), 'viewData.'.NewContactMessage::UUID_KEY))
        ->all();
    $erasedEntries = Activity::query()->withoutGlobalScopes()
        ->where('subject_type', $kept->getMorphClass())
        ->whereIn('subject_id', $messages->modelKeys());

    expect(ContactMessage::withTrashed()->whereKey($messages->modelKeys())->exists())->toBeFalse()
        ->and($bellUuids)->toBe([$kept->uuid])
        ->and($erasedEntries->exists())->toBeFalse()
        ->and(Activity::query()->withoutGlobalScopes()->where('subject_type', $kept->getMorphClass())->where('subject_id', $kept->id)->exists())->toBeTrue();
})->with([
    'view page' => [function (Collection $messages): void {
        foreach ($messages as $message) {
            Livewire::test(ViewContactMessage::class, ['record' => $message->getRouteKey()])
                ->callAction(ForceDeleteAction::class)
                ->assertHasNoActionErrors();
        }
    }],
    'table row' => [function (Collection $messages): void {
        foreach ($messages as $message) {
            Livewire::test(ListContactMessages::class)
                ->filterTable('trashed', false)
                ->callAction(TestAction::make('forceDelete')->table($message))
                ->assertHasNoActionErrors();
        }
    }],
    'bulk action' => [function (Collection $messages): void {
        Livewire::test(ListContactMessages::class)
            ->filterTable('trashed', false)
            ->selectTableRecords($messages->modelKeys())
            ->callAction(TestAction::make(ForceDeleteBulkAction::class)->table()->bulk())
            ->assertHasNoActionErrors();
    }],
]);

it('has no create or edit page', function (): void {
    expect(array_keys(ContactMessageResource::getPages()))->toBe(['index', 'view'])
        ->and(ContactMessageResource::canCreate())->toBeFalse();
});

it('shows the number of new messages in the navigation', function (): void {
    ContactMessage::factory()->count(2)->create();
    ContactMessage::factory()->status(ContactMessageStatus::Closed)->create();

    expect(ContactMessageResource::getNavigationBadge())->toBe('2');
});

it('refuses the inbox to the institution administrator and the media cell', function (Closure $makeUser): void {
    $message = ContactMessage::factory()->create();
    $user = $makeUser();

    $this->actingAs($user)->get(ContactMessageResource::getUrl('index'))->assertForbidden();
    $this->actingAs($user)->get(ContactMessageResource::getUrl('view', ['record' => $message]))->assertForbidden();
})->with([
    'institution administrator' => [fn (): User => User::factory()->institutionAdmin()->withTwoFactor()->create()],
    'media cell' => [fn (): User => createUser(Role::MediaCell)],
]);

it('gives no other role access to contact messages', function (Role $role): void {
    $user = createUser($role);
    $message = ContactMessage::factory()->create();

    $this->actingAs($user);

    expect(ContactMessageResource::canViewAny())->toBeFalse()
        ->and($user->can('view', $message))->toBeFalse()
        ->and($user->can('update', $message))->toBeFalse()
        ->and($user->can('delete', $message))->toBeFalse();
})->with([Role::InstitutionAdmin, Role::MediaCell, Role::Teacher, Role::Student, Role::Partner]);
