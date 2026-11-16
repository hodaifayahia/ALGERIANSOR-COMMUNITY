<?php

use App\Enums\Role;
use App\Models\Faculty;
use App\Models\Institution;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

/*
 * Public pages are platform-wide whatever the visitor's auth state (contract D20): public routes carry
 * `institution.public`, which runs the rest of the route pipeline unrestricted.
 */

function registerCountRoutes(): void
{
    $counts = fn (): JsonResponse => response()->json([
        'institutions' => Institution::query()->count(),
        'faculties' => Faculty::query()->count(),
    ]);

    Route::middleware(['web', 'institution.public'])->get('/__test/public-counts', $counts);
    Route::middleware('web')->get('/__test/member-counts', $counts);
    Route::getRoutes()->refreshNameLookups();
}

it('gives a signed-in member the national figures on a public route', function (): void {
    $other = createInstitution();
    Faculty::factory()->count(2)->forInstitution($other)->create();
    $student = createUser(Role::Student);
    registerCountRoutes();

    $national = ['institutions' => Institution::withoutGlobalScopes()->count(), 'faculties' => Faculty::withoutInstitutionScope()->count()];
    $own = ['institutions' => 1, 'faculties' => Faculty::withoutInstitutionScope()->where('institution_id', primaryInstitution()->id)->count()];

    $this->actingAs($student)->getJson('/__test/public-counts')->assertOk()->assertExactJson($national);
    $this->actingAs($student)->getJson('/__test/member-counts')->assertOk()->assertExactJson($own);
});

it('marks every public route platform-wide', function (string $name): void {
    $route = Route::getRoutes()->getByName($name);

    expect($route)->not->toBeNull()
        ->and($route?->gatherMiddleware())->toContain('institution.public');
})->with(['home', 'privacy', 'terms', 'partners.apply.create', 'partners.apply.store', 'partners.withdraw.show', 'partners.withdraw.store']);

it('keeps the account and panel routes out of the platform-wide middleware', function (string $name): void {
    expect(Route::getRoutes()->getByName($name)?->gatherMiddleware())->not->toContain('institution.public');
})->with(['dashboard', 'account.pending', 'institution.switch', 'invitation.accept', 'filament.admin.pages.dashboard']);
