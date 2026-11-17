<?php

use App\Enums\AcademicLevel;
use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Faculty;
use App\Models\Space;
use App\Support\Announcements\AnnouncementService;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;

/*
 * AnnouncementService writes (Phases 5-6 contract §6, ADR P56-I): who may write what, validation, teachers limited to
 * the spaces they moderate, national announcements by national administrators only, audience locked once sent.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
    $this->service = app(AnnouncementService::class);
});

function p5AnnouncementData(array $overrides = []): array
{
    return [
        'title' => 'إعلان تجريبي',
        'body' => '<p>نص الإعلان <script>alert(1)</script></p>',
        'priority' => AnnouncementPriority::Normal->value,
        'audience' => AnnouncementAudience::All->value,
        ...$overrides,
    ];
}

it('lets an institution administrator write to their institution only', function (): void {
    $world = $this->world;
    actingAs($world->admin['a']);

    $announcement = $this->service->create($world->admin['a'], p5AnnouncementData(['institution_id' => $world->b->id]));

    expect($announcement->institution_id)->toBe($world->a->id)
        ->and($announcement->author_id)->toBe($world->admin['a']->id)
        ->and($announcement->notified_at)->toBeNull()
        ->and($announcement->body)->not->toContain('script')
        ->and($announcement->body)->toContain('نص الإعلان');
});

it('lets national administrators write national or institution announcements', function (): void {
    $world = $this->world;
    actingAs($world->national);

    $national = $this->service->create($world->national, p5AnnouncementData(['institution_id' => null]));
    $forB = $this->service->create($world->national, p5AnnouncementData(['institution_id' => $world->b->id]));

    expect($national->institution_id)->toBeNull()
        ->and($national->isNational())->toBeTrue()
        ->and($forB->institution_id)->toBe($world->b->id);

    expect(fn () => $this->service->create($world->national, p5AnnouncementData([
        'institution_id' => null,
        'audience' => AnnouncementAudience::Space->value,
        'space_id' => $world->space['a']->id,
    ])))->toThrow(ValidationException::class);
});

it('forces teachers to one of the spaces they moderate', function (): void {
    $world = $this->world;
    actingAs($world->teacher['a']);

    $announcement = $this->service->create($world->teacher['a'], p5AnnouncementData([
        'audience' => AnnouncementAudience::All->value,
        'space_id' => $world->space['a']->id,
        'institution_id' => $world->b->id,
    ]));

    expect($announcement->audience)->toBe(AnnouncementAudience::Space)
        ->and($announcement->space_id)->toBe($world->space['a']->id)
        ->and($announcement->institution_id)->toBe($world->a->id);

    $foreign = Space::factory()->forInstitution($world->a)->ownedBy($world->openTeacher['a'])->open()->create();

    expect(fn () => $this->service->create($world->teacher['a'], p5AnnouncementData(['space_id' => $foreign->id])))
        ->toThrow(ValidationException::class);
    expect(fn () => $this->service->create($world->teacher['a'], p5AnnouncementData(['space_id' => $world->space['b']->id])))
        ->toThrow(ValidationException::class);
});

it('refuses members who may not write', function (): void {
    $world = $this->world;

    foreach ([$world->openTeacher['a'], $world->shared['a'], $world->partner] as $user) {
        actingAs($user);
        expect(fn () => $this->service->create($user, p5AnnouncementData()))->toThrow(AuthorizationException::class);
    }
});

it('validates the fields of each audience and the dates', function (): void {
    $world = $this->world;
    actingAs($world->admin['a']);
    $faculty = Faculty::withoutGlobalScopes()->where('institution_id', $world->a->id)->first()
        ?? Faculty::factory()->create(['institution_id' => $world->a->id]);
    $otherFaculty = CurrentInstitution::instance()->runUnrestricted(fn () => Faculty::factory()->create(['institution_id' => $world->b->id]));

    $invalid = [
        ['title' => ''],
        ['title' => str_repeat('ب', 161)],
        ['body' => '<p>'.str_repeat('ب', 20001).'</p>'],
        ['audience' => AnnouncementAudience::Role->value],
        ['audience' => AnnouncementAudience::Role->value, 'audience_roles' => ['nobody']],
        ['audience' => AnnouncementAudience::Level->value, 'audience_levels' => []],
        ['audience' => AnnouncementAudience::Faculty->value, 'faculty_id' => $otherFaculty->id],
        ['audience' => AnnouncementAudience::Space->value, 'space_id' => $world->space['b']->id],
        ['publish_at' => now()->addDays(2)->toDateTimeString(), 'expires_at' => now()->addDay()->toDateTimeString()],
        ['expires_at' => now()->subHour()->toDateTimeString()],
    ];

    foreach ($invalid as $overrides) {
        expect(fn () => $this->service->create($world->admin['a'], p5AnnouncementData($overrides)))
            ->toThrow(ValidationException::class);
    }

    $roles = $this->service->create($world->admin['a'], p5AnnouncementData([
        'audience' => AnnouncementAudience::Role->value,
        'audience_roles' => [Role::Partner, Role::Teacher->value],
        'faculty_id' => $faculty->id,
    ]));
    $levels = $this->service->create($world->admin['a'], p5AnnouncementData([
        'audience' => AnnouncementAudience::Level->value,
        'audience_levels' => [AcademicLevel::L1->value, AcademicLevel::M2->value],
    ]));
    $byFaculty = $this->service->create($world->admin['a'], p5AnnouncementData([
        'audience' => AnnouncementAudience::Faculty->value,
        'faculty_id' => $faculty->id,
    ]));

    expect($roles->audience_roles)->toBe(['partner', 'teacher'])
        ->and($roles->faculty_id)->toBeNull()
        ->and($levels->audience_levels)->toBe(['l1', 'm2'])
        ->and($byFaculty->faculty_id)->toBe($faculty->id);
});

it('updates and deletes per role, locking the audience once sent', function (): void {
    $world = $this->world;
    actingAs($world->teacher['a']);
    $own = $this->service->create($world->teacher['a'], p5AnnouncementData(['space_id' => $world->space['a']->id]));

    $this->service->update($world->teacher['a'], $own, p5AnnouncementData(['title' => 'عنوان معدّل', 'space_id' => $world->space['a']->id]));
    expect($own->fresh()->title)->toBe('عنوان معدّل');

    actingAs($world->admin['a']);
    $sent = Announcement::factory()->forInstitution($world->a)->create(['author_id' => $world->admin['a']->id]);
    $this->service->update($world->admin['a'], $sent, p5AnnouncementData([
        'title' => 'تحديث',
        'audience' => AnnouncementAudience::Role->value,
        'audience_roles' => ['partner'],
    ]));

    expect($sent->fresh())
        ->title->toBe('تحديث')
        ->audience->toBe(AnnouncementAudience::All)
        ->audience_roles->toBeNull();

    $other = CurrentInstitution::instance()->runUnrestricted(fn () => Announcement::factory()->forInstitution($world->b)->create());
    $national = CurrentInstitution::instance()->runUnrestricted(fn () => Announcement::factory()->national()->create());

    expect(fn () => $this->service->update($world->admin['a'], $other, p5AnnouncementData()))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->delete($world->admin['a'], $national))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->delete($world->openTeacher['a'], $own))->toThrow(AuthorizationException::class);

    $this->service->delete($world->admin['a'], $own);
    expect($own->fresh()->trashed())->toBeTrue();

    actingAs($world->national);
    $this->service->delete($world->national, $national);
    expect($national->fresh()->trashed())->toBeTrue();
});
