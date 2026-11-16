<?php

use App\Enums\Role;
use App\Models\Department;
use App\Models\Faculty;

/*
 * The teacher workspace (App\Filament\Teacher\Pages\Dashboard).
 */

it('shows the faculty and the department of the teacher', function (): void {
    $faculty = Faculty::factory()->create([
        'name' => ['ar' => 'كلية العلوم الاقتصادية والتجارية وعلوم التسيير', 'fr' => 'Faculté des sciences économiques', 'en' => 'Faculty of Economics'],
        'short_name' => ['ar' => 'ع.ا.ت.ت', 'fr' => 'FSECG', 'en' => 'FSECG'],
    ]);
    $department = Department::factory()->for($faculty)->create([
        'name' => ['ar' => 'قسم العلوم المالية والمحاسبة', 'fr' => 'Département de finance et comptabilité', 'en' => 'Department of Finance and Accounting'],
    ]);
    $teacher = createUser(Role::Teacher, ['locale' => 'fr'], [
        'faculty_id' => $faculty->id,
        'department_id' => $department->id,
        'employee_id' => 'ENS-00042',
    ]);

    $this->actingAs($teacher)
        ->get('/teacher')
        ->assertOk()
        ->assertSeeText(__('dashboard.teacher.placement.heading', [], 'fr'))
        ->assertSeeText('Faculté des sciences économiques')
        ->assertSeeText('Département de finance et comptabilité')
        ->assertSeeText('ENS-00042');
});

it('includes the academic details in the completion checklist', function (): void {
    $teacher = createUser(Role::Teacher, [], ['department_id' => null, 'bio' => null, 'skills' => null]);

    $this->actingAs($teacher)
        ->get('/teacher')
        ->assertOk()
        ->assertSeeText(__('dashboard.checklist.items.academic.label', [], 'ar'))
        ->assertSeeText(__('dashboard.teacher.placement.missing_department', [], 'ar'))
        ->assertSeeText(__('dashboard.completion.count', ['done' => 0, 'total' => 4], 'ar'))
        ->assertSeeText(__('dashboard.next.items.profile_teacher.title', [], 'ar'));
});

it('previews the teaching tools of the coming releases', function (string $locale): void {
    $teacher = createUser(Role::Teacher, ['locale' => $locale]);

    $this->actingAs($teacher)
        ->get('/teacher')
        ->assertOk()
        ->assertSeeText(__('dashboard.teasers.teacher.heading', [], $locale))
        ->assertSeeText(__('dashboard.teasers.teacher.items.spaces.title', [], $locale))
        ->assertSeeText(__('dashboard.teasers.teacher.items.hours.title', [], $locale))
        ->assertSeeText(__('dashboard.programme.pillars.prove.title', [], $locale));
})->with(['ar', 'fr', 'en']);
