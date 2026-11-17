<?php

use App\Enums\HoursStatus;
use App\Enums\PointSource;
use App\Models\EventRegistration;
use App\Models\PointEntry;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Outreach\Support\OutreachWorld;

/*
 * Points on create (Phase 9 contract P9-I, amends ADR-114): a registration created already checked in and an hours
 * entry created already approved award their points once, through the same idempotent ledger call; nothing when the
 * row is created in another state or the gamification module is off.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = OutreachWorld::create();
});

function pointsOnCreate(Closure $callback): mixed
{
    return CurrentInstitution::instance()->runUnrestricted($callback);
}

function pointsOnCreateEntries(User $user, PointSource $source): int
{
    return PointEntry::withoutInstitutionScope()->where('user_id', $user->getKey())->where('source', $source->value)->count();
}

function pointsOnCreateRegistration(OutreachWorld $world, User $user, bool $checkedIn): EventRegistration
{
    return pointsOnCreate(fn () => EventRegistration::factory()->state(['checked_in_at' => $checkedIn ? now() : null])->create([
        'event_id' => $world->event['a']->getKey(),
        'user_id' => $user->getKey(),
    ]));
}

function pointsOnCreateHours(OutreachWorld $world, User $user, HoursStatus $status): VolunteerHour
{
    return pointsOnCreate(fn () => VolunteerHour::factory()->create([
        'institution_id' => $world->a->getKey(),
        'initiative_id' => $world->initiative['a']->getKey(),
        'user_id' => $user->getKey(),
        'hours' => '2.00',
        'status' => $status,
    ]));
}

it('awards event points once for a registration created checked in', function (): void {
    $world = $this->world;
    $member = $world->publicStudent['a'];
    $registration = pointsOnCreateRegistration($world, $member, checkedIn: true);

    expect(pointsOnCreateEntries($member, PointSource::EventAttended))->toBe(1);

    pointsOnCreate(fn () => $registration->forceFill(['checked_in_at' => now()->addMinute()])->save());

    expect(pointsOnCreateEntries($member, PointSource::EventAttended))->toBe(1);
});

it('awards hours points once for an entry created approved', function (): void {
    $world = $this->world;
    $member = $world->publicStudent['a'];
    $hour = pointsOnCreateHours($world, $member, HoursStatus::Approved);

    $entry = PointEntry::withoutInstitutionScope()->where('user_id', $member->getKey())->where('source', PointSource::VolunteerHours->value)->sole();
    expect($entry->subject_id)->toBe($hour->getKey());

    pointsOnCreate(fn () => $hour->forceFill(['hours' => '2.00', 'description' => 'تحديث'])->save());

    expect(pointsOnCreateEntries($member, PointSource::VolunteerHours))->toBe(1);
});

it('awards nothing for rows created in another state', function (): void {
    $world = $this->world;
    $member = $world->publicStudent['a'];

    pointsOnCreateRegistration($world, $member, checkedIn: false);
    pointsOnCreateHours($world, $member, HoursStatus::Pending);

    expect(pointsOnCreateEntries($member, PointSource::EventAttended))->toBe(0)
        ->and(pointsOnCreateEntries($member, PointSource::VolunteerHours))->toBe(0);
});

it('awards nothing on create when the module is off', function (): void {
    $world = $this->world;
    $member = $world->publicStudent['a'];
    OutreachWorld::moduleOff('gamification');

    pointsOnCreateRegistration($world, $member, checkedIn: true);
    pointsOnCreateHours($world, $member, HoursStatus::Approved);

    expect(pointsOnCreateEntries($member, PointSource::EventAttended))->toBe(0)
        ->and(pointsOnCreateEntries($member, PointSource::VolunteerHours))->toBe(0);
});
