<?php

namespace Tests;

use App\Models\Institution;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The primary institution's id is memoised in a static: every test starts from a fresh database.
        Institution::flushPrimaryCache();
    }

    /**
     * actingAs() switches users without a Login event: resolve the institution view again for the new user.
     *
     * @param  string|null  $guard
     * @return $this
     */
    public function be(UserContract $user, $guard = null)
    {
        parent::be($user, $guard);

        CurrentInstitution::instance()->forget();

        return $this;
    }
}
