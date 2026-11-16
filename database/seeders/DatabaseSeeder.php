<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Model events stay enabled while seeding: slugs (spatie/laravel-sluggable) are generated in
 * `creating` listeners. The seeders switch the activity log off themselves.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            FacultySeeder::class,
            CauseSeeder::class,
        ]);

        if (app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->call(DemoUserSeeder::class);
        }
    }
}
