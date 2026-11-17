<?php

use App\Models\Activity;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Contracts\PlatformLevel;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Spatie\Sluggable\HasSlug;
use Symfony\Component\Finder\Finder;

/*
 * Every model whose table has an institution_id column is institution-scoped (contract §9.1, §13): it uses
 * BelongsToInstitution, except Institution (scoped on its own id) and Activity (tagged by the D10 rule), which add
 * InstitutionScope directly. New modules extending the schema are covered automatically.
 */

/**
 * @return list<class-string<Model>>
 */
function applicationModels(): array
{
    $models = [];

    foreach (Finder::create()->files()->in(app_path('Models'))->depth(0)->name('*.php') as $file) {
        $class = 'App\\Models\\'.$file->getBasename('.php');

        if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
            $models[] = $class;
        }
    }

    sort($models);

    return $models;
}

it('scopes every model whose table has an institution column, and only those', function (): void {
    $problems = [];

    foreach (applicationModels() as $class) {
        $model = new $class;
        $hasColumn = Schema::hasColumn($model->getTable(), 'institution_id');
        $usesTrait = in_array(BelongsToInstitution::class, class_uses_recursive($class), true);

        if (in_array($class, [Institution::class, Activity::class], true)) {
            if (! array_key_exists(InstitutionScope::class, $model->getGlobalScopes())) {
                $problems[] = "{$class} must add InstitutionScope directly.";
            }

            continue;
        }

        // Platform-level models are never scoped; their institution_id is a plain link (Agreement, ADR P8-A).
        if ($model instanceof PlatformLevel) {
            if ($usesTrait) {
                $problems[] = "{$class} is platform-level but uses BelongsToInstitution.";
            }

            continue;
        }

        if ($hasColumn && ! $usesTrait) {
            $problems[] = "{$class} has institution_id but does not use BelongsToInstitution.";
        }

        if ($usesTrait && ! $hasColumn) {
            $problems[] = "{$class} uses BelongsToInstitution but its table has no institution_id.";
        }
    }

    expect(applicationModels())->toContain(Faculty::class, User::class)
        ->and($problems)->toBeEmpty(implode(PHP_EOL, $problems));
});

it('lists BelongsToInstitution before HasSlug, so the slug check sees the institution', function (): void {
    foreach (applicationModels() as $class) {
        $traits = array_values(class_uses($class));
        $institution = array_search(BelongsToInstitution::class, $traits, true);
        $slug = array_search(HasSlug::class, $traits, true);

        if ($institution !== false && $slug !== false) {
            expect($institution)->toBeLessThan($slug, "{$class} must use BelongsToInstitution before HasSlug.");
        }
    }
});

it('never queries the Spatie activity model directly', function (): void {
    $offenders = [];

    foreach (Finder::create()->files()->in(app_path())->name('*.php') as $file) {
        if ($file->getRealPath() === app_path('Models/Activity.php')) {
            continue;
        }

        if (str_contains($file->getContents(), 'Spatie\\Activitylog\\Models\\Activity')) {
            $offenders[] = str_replace(base_path().'/', '', $file->getRealPath());
        }
    }

    expect($offenders)->toBeEmpty('Use App\\Models\\Activity (global scopes are per class): '.implode(', ', $offenders))
        ->and(config('activitylog.activity_model'))->toBe(Activity::class);
});
