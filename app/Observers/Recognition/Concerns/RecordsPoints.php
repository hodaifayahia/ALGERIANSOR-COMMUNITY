<?php

namespace App\Observers\Recognition\Concerns;

use App\Enums\PointSource;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Recognition\BadgeAwarder;
use App\Support\Recognition\PointsLedger;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Shared writing path of the recognition observers (Phase 8 contract §6, ADR P8-H): after the surrounding transaction
 * commits, unrestricted (the entry belongs to the member's institution), through PointsLedger, then badge evaluation.
 */
trait RecordsPoints
{
    /**
     * @param  Closure(): void  $callback
     */
    protected function afterCommit(Closure $callback): void
    {
        DB::afterCommit(function () use ($callback): void {
            CurrentInstitution::instance()->runUnrestricted(function () use ($callback): bool {
                $callback();

                return true;
            });
        });
    }

    protected function awardPoints(?int $userId, PointSource $source, ?Model $subject, ?float $quantity = null): void
    {
        $user = $this->member($userId);

        if ($user === null || $subject === null) {
            return;
        }

        if (app(PointsLedger::class)->award($user, $source, $subject, $quantity) !== null) {
            app(BadgeAwarder::class)->evaluate($user);
        }
    }

    protected function reversePoints(?int $userId, PointSource $source, Model $subject): void
    {
        $user = $this->member($userId);

        if ($user !== null) {
            app(PointsLedger::class)->revoke($user, $source, $subject);
        }
    }

    private function member(?int $userId): ?User
    {
        return $userId === null ? null : User::withoutInstitutionScope()->find($userId);
    }
}
