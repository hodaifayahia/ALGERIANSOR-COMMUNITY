<?php

use App\Enums\AccountStatus;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

/*
 * GET /account/pending (account.pending): the Inertia page of verified accounts awaiting approval.
 * The Vue page belongs to B2, so the component file is not required to exist yet.
 */

it('shows the pending page to a verified account awaiting approval', function (): void {
    $teacher = User::factory()->pending()->teacher()->create();

    $this->actingAs($teacher)
        ->get(route('account.pending'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('account/Pending', false)
            ->where('account.status', AccountStatus::Pending->value)
            ->where('account.status_label', AccountStatus::Pending->getLabel())
            ->where('account.member_type', MemberType::Teacher->value)
            ->where('account.member_type_label', MemberType::Teacher->getLabel())
            ->where('account.submitted_at', $teacher->created_at?->toIso8601String()));
});

it('renders the pending page in the member language and direction', function (): void {
    $teacher = User::factory()->pending()->teacher()->create();

    $this->actingAs($teacher)
        ->get(route('account.pending'))
        ->assertSee('<html lang="ar" dir="rtl">', false);
});

it('sends accounts that are not awaiting approval to their home', function (Closure $makeMember, string $target): void {
    $this->actingAs($makeMember())
        ->get(route('account.pending'))
        ->assertRedirect(url($target));
})->with([
    'active teacher' => [fn (): User => createUser(Role::Teacher), '/teacher'],
    'active student' => [fn (): User => createUser(Role::Student), '/student'],
    'suspended student' => [fn (): User => User::factory()->suspended()->student()->create(), '/'],
]);

it('sends guests to the login page', function (): void {
    $this->get(route('account.pending'))->assertRedirect(route('login'));
});
