<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Institutions (ADR-041) and the primary institution row (the University of Ghardaïa), inserted here so the next
 * migrations can backfill `institution_id` and add NOT NULL / composite unique constraints. Its five registration
 * values are copied from the `registration` settings rows when they exist (ADR-043), else the Phase 1 defaults.
 */
return new class extends Migration
{
    private const string PRIMARY_CODE = 'UGHARDAIA';

    public function up(): void
    {
        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 20)->unique();
            $table->string('slug')->unique();
            $table->json('name');
            $table->json('short_name')->nullable();
            $table->json('city')->nullable();
            $table->string('website', 255)->nullable();
            $table->json('email_domains')->nullable()->comment('Lower-case domains without @, unique across institutions');
            $table->boolean('restrict_email_domains')->default(false);
            $table->boolean('registration_open')->default(true);
            $table->boolean('teachers_require_approval')->default(true);
            $table->boolean('staff_require_approval')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        $registration = $this->registrationValues();
        $now = now();

        DB::table('institutions')->insert([
            'uuid' => (string) Str::uuid7(),
            'code' => self::PRIMARY_CODE,
            'slug' => 'universite-de-ghardaia',
            'name' => json_encode(['ar' => 'جامعة غرداية', 'fr' => 'Université de Ghardaïa', 'en' => 'University of Ghardaïa'], JSON_UNESCAPED_UNICODE),
            'short_name' => json_encode(['ar' => 'جامعة غرداية', 'fr' => 'Univ. Ghardaïa', 'en' => 'Univ. of Ghardaïa'], JSON_UNESCAPED_UNICODE),
            'city' => json_encode(['ar' => 'غرداية', 'fr' => 'Ghardaïa', 'en' => 'Ghardaïa'], JSON_UNESCAPED_UNICODE),
            'website' => null,
            'email_domains' => json_encode($registration['email_domains']),
            'restrict_email_domains' => $registration['restrict_email_domains'],
            'registration_open' => $registration['registration_open'],
            'teachers_require_approval' => $registration['teachers_require_approval'],
            'staff_require_approval' => $registration['staff_require_approval'],
            'is_active' => true,
            'sort_order' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('institutions');
    }

    /**
     * The registration rules stored by spatie/laravel-settings (group `registration`), else the Phase 1 defaults.
     * Public so the copy can be tested (tests/Feature/Core/Institutions/InstitutionModelTest.php).
     *
     * @return array{email_domains: list<string>, restrict_email_domains: bool, registration_open: bool, teachers_require_approval: bool, staff_require_approval: bool}
     */
    public function registrationValues(): array
    {
        $values = [
            'email_domains' => ['univ-ghardaia.dz', 'univ-ghardaia.edu.dz'],
            'restrict_email_domains' => false,
            'registration_open' => true,
            'teachers_require_approval' => true,
            'staff_require_approval' => false,
        ];

        if (! Schema::hasTable('settings')) {
            return $values;
        }

        $rows = DB::table('settings')->where('group', 'registration')->pluck('payload', 'name');

        foreach (['restrict_email_domains', 'registration_open', 'teachers_require_approval', 'staff_require_approval'] as $name) {
            if ($rows->has($name)) {
                $values[$name] = (bool) json_decode((string) $rows->get($name), true);
            }
        }

        if ($rows->has('allowed_email_domains')) {
            $domains = json_decode((string) $rows->get('allowed_email_domains'), true);

            if (is_array($domains)) {
                $values['email_domains'] = array_values(array_unique(array_filter(array_map(
                    fn (mixed $domain): string => Str::lower(ltrim(trim((string) $domain), '@')),
                    $domains,
                ))));
            }
        }

        return $values;
    }
};
