<?php

use App\Models\User;
use App\Settings\FeatureSettings;
use App\Settings\MessagingSettings;
use App\Support\Messaging\MessagingAccess;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * The messaging rules (Phases 5-6 contract §5.2, ADR P56-D/H): who may start a conversation with whom, and the user
 * picker query expressing the same rules.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
    $this->access = app(MessagingAccess::class);
});

it('lets administrators, teachers and students use messaging, never partners', function (): void {
    $world = $this->world;

    expect($this->access->canUseMessaging($world->national))->toBeTrue()
        ->and($this->access->canUseMessaging($world->admin['a']))->toBeTrue()
        ->and($this->access->canUseMessaging($world->teacher['a']))->toBeTrue()
        ->and($this->access->canUseMessaging($world->alone['a']))->toBeTrue()
        ->and($this->access->canUseMessaging($world->partner))->toBeFalse();

    $settings = app(FeatureSettings::class);
    $settings->messaging = false;
    $settings->save();

    expect($this->access->canUseMessaging($world->teacher['a']))->toBeFalse();
});

it('applies the starting rules of each role', function (): void {
    $world = $this->world;
    $can = fn (User $from, User $to): bool => $this->access->canStartWith($from, $to);

    // National administrators reach anyone but partners; institution administrators their institution.
    expect($can($world->national, $world->alone['b']))->toBeTrue()
        ->and($can($world->national, $world->partner))->toBeFalse()
        ->and($can($world->admin['a'], $world->alone['a']))->toBeTrue()
        ->and($can($world->admin['a'], $world->alone['b']))->toBeFalse()
        // Teachers: teachers, students and administrators of their institution, unless blocked.
        ->and($can($world->teacher['a'], $world->alone['a']))->toBeTrue()
        ->and($can($world->teacher['a'], $world->admin['a']))->toBeTrue()
        ->and($can($world->teacher['a'], $world->openTeacher['a']))->toBeTrue()
        ->and($can($world->teacher['a'], $world->blocked['a']))->toBeFalse()
        ->and($can($world->teacher['a'], $world->teacher['b']))->toBeFalse()
        // Students: administrators, teachers sharing a context or with an open inbox, students sharing a context.
        ->and($can($world->alone['a'], $world->admin['a']))->toBeTrue()
        ->and($can($world->alone['a'], $world->teacher['a']))->toBeFalse()
        ->and($can($world->alone['a'], $world->openTeacher['a']))->toBeTrue()
        ->and($can($world->shared['a'], $world->teacher['a']))->toBeTrue()
        ->and($can($world->shared['a'], $world->blocked['a']))->toBeTrue()
        ->and($can($world->shared['a'], $world->alone['a']))->toBeFalse()
        ->and($can($world->blocked['a'], $world->teacher['a']))->toBeFalse()
        ->and($can($world->shared['a'], $world->shared['b']))->toBeFalse()
        ->and($can($world->shared['a'], $world->national))->toBeFalse()
        // Nobody writes to themselves; partners never message.
        ->and($can($world->alone['a'], $world->alone['a']))->toBeFalse()
        ->and($can($world->partner, $world->admin['a']))->toBeFalse();
});

it('detects shared spaces, events and initiatives', function (): void {
    $world = $this->world;

    expect($this->access->sharesContext($world->shared['a'], $world->teacher['a']))->toBeTrue()
        ->and($this->access->sharesContext($world->shared['a'], $world->openTeacher['a']))->toBeTrue()
        ->and($this->access->sharesContext($world->alone['a'], $world->teacher['a']))->toBeFalse()
        ->and($this->access->isBlocked($world->blocked['a'], $world->teacher['a']))->toBeTrue()
        ->and($this->access->isBlocked($world->teacher['a'], $world->blocked['a']))->toBeTrue()
        ->and($this->access->isBlocked($world->shared['a'], $world->teacher['a']))->toBeFalse();
});

it('stops student-to-student messages when the setting is off', function (): void {
    $settings = app(MessagingSettings::class);
    $settings->students_can_message_students = false;
    $settings->save();

    expect($this->access->canStartWith($this->world->shared['a'], $this->world->blocked['a']))->toBeFalse()
        ->and($this->access->messageableUsersQuery($this->world->shared['a'])->pluck('id')->all())
        ->not->toContain($this->world->blocked['a']->id);
});

it('lists exactly the members canStartWith allows', function (): void {
    $everyone = $this->world->everyone();

    foreach ($everyone as $label => $from) {
        $listed = $this->access->messageableUsersQuery($from)->pluck('users.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
        $expected = collect($everyone)
            ->filter(fn (User $to): bool => $this->access->canStartWith($from, $to))
            ->map(fn (User $to): int => $to->id)
            ->sort()
            ->values()
            ->all();

        expect($listed)->toBe($expected, "messageable users of {$label}");
    }
});

it('searches the messageable members by name', function (): void {
    $world = $this->world;
    $world->openTeacher['a']->update(['name' => 'Zakaria Benamor']);

    expect($this->access->messageableUsersQuery($world->alone['a'], 'benam')->pluck('users.id')->all())
        ->toBe([$world->openTeacher['a']->id]);
});
