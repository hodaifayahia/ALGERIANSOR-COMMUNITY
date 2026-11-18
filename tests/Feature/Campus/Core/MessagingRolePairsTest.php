<?php

use App\Models\User;
use App\Support\Messaging\MessagingAccess;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * Role pairs of the messaging starting rules (ADR P56-D) not covered by MessagingAccessTest. Only national
 * administrators start conversations across institutions; everyone else stays inside their own institution, so the
 * institution-less national administrator cannot be reached first by institution members.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
    $this->access = app(MessagingAccess::class);
});

it('applies the starting rule to the role pair', function (Closure $pair, bool $allowed): void {
    /** @var array{0: User, 1: User} $users */
    $users = $pair($this->world);
    [$from, $to] = $users;

    $listed = $this->access->messageableUsersQuery($from)->pluck('users.id')->map(fn ($id): int => (int) $id)->all();

    expect($this->access->canStartWith($from, $to))->toBe($allowed)
        ->and(in_array($to->id, $listed, true))->toBe($allowed);
})->with([
    'teacher to national administrator' => [fn (CampusWorld $world): array => [$world->teacher['a'], $world->national], false],
    'institution administrator to national administrator' => [fn (CampusWorld $world): array => [$world->admin['a'], $world->national], false],
    'institution administrator to teacher of the same institution' => [fn (CampusWorld $world): array => [$world->admin['a'], $world->teacher['a']], true],
    'student to institution administrator of another institution' => [fn (CampusWorld $world): array => [$world->alone['a'], $world->admin['b']], false],
    'national administrator to teacher (reverse of the first pair)' => [fn (CampusWorld $world): array => [$world->national, $world->teacher['a']], true],
]);
