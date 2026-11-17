<?php

namespace App\Filament\Shared\Resources\Initiatives\RelationManagers;

use App\Models\Initiative;
use App\Models\User;
use App\Support\Volunteering\VolunteeringException;
use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Shared helpers of the initiative relation managers: the owner initiative, the signed-in actor and a write wrapper
 * that turns business refusals into a danger notification. Every write goes through the volunteering services, which
 * authorise again.
 */
abstract class InitiativeRelationManager extends RelationManager
{
    /**
     * Runs a service write and reports its outcome.
     *
     * @param  Closure(User): mixed  $write
     */
    protected function attempt(Closure $write, string $successKey): bool
    {
        try {
            $write($this->actor());
        } catch (VolunteeringException|AuthorizationException $exception) {
            $this->refuse($exception->getMessage());

            return false;
        } catch (ValidationException $exception) {
            $this->refuse((string) collect($exception->errors())->flatten()->first());

            return false;
        }

        Notification::make()->success()->title(__($successKey))->send();

        return true;
    }

    protected function refuse(string $message): void
    {
        Notification::make()->danger()->title($message)->send();
    }

    protected function canManage(): bool
    {
        return $this->actor()->can('update', $this->initiative());
    }

    protected function initiative(): Initiative
    {
        $initiative = $this->getOwnerRecord();

        if (! $initiative instanceof Initiative) {
            throw new LogicException('This relation manager belongs to an initiative.');
        }

        return $initiative;
    }

    protected function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('Initiative actions need a signed-in member.');
        }

        return $user;
    }
}
