<?php

namespace App\Support\Institutions;

use App\Models\Institution;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;

/**
 * The institution view of the current request, job or command (ADR-041, contract §4.1, D2, D18).
 *
 * Registered as a scoped singleton (InstitutionServiceProvider) and mirrored into hidden Laravel Context, so queued
 * jobs (Filament exports, notifications) run with the state of the request that dispatched them: the worker forgets
 * scoped instances before each job and hydrates the Context on JobProcessing.
 *
 * Resolution order of the state: (1) the innermost runFor()/runUnrestricted(); (2) the memoised state; (3) the hidden
 * Context key (queued jobs); (4) lazily, the signed-in user of the default guard (and the request's session), then
 * memoised; (5) otherwise unrestricted (guests, console, jobs without context), not memoised.
 *
 * Always reach it through instance() or injection.
 */
final class CurrentInstitution
{
    /** Hidden Context key: ['mode' => InstitutionMode value, 'id' => ?int]. */
    public const string CONTEXT_KEY = 'asr.institution';

    /** Session key of a national admin's choice: an institution id (int) or self::ALL. */
    public const string SESSION_KEY = 'asr.current_institution';

    public const string ALL = 'all';

    /** @var array{mode: InstitutionMode, id: int|null}|null */
    private ?array $state = null;

    /** @var list<array{mode: InstitutionMode, id: int|null}> */
    private array $overrides = [];

    private bool $resolving = false;

    private ?Institution $institution = null;

    public static function instance(): self
    {
        return app(self::class);
    }

    public function mode(): InstitutionMode
    {
        return $this->state()['mode'];
    }

    /**
     * Reads are filtered: member, national or closed mode.
     */
    public function isRestricted(): bool
    {
        return $this->mode() !== InstitutionMode::Unrestricted;
    }

    /**
     * A national admin viewing one institution.
     */
    public function isNationalView(): bool
    {
        return $this->mode() === InstitutionMode::National;
    }

    /**
     * Member or closed mode: the creating/updating guards of BelongsToInstitution apply.
     */
    public function fencesWrites(): bool
    {
        return in_array($this->mode(), [InstitutionMode::Member, InstitutionMode::Closed], true);
    }

    /**
     * The institution id in member or national mode, else null.
     */
    public function id(): ?int
    {
        $state = $this->state();

        return in_array($state['mode'], [InstitutionMode::Member, InstitutionMode::National], true) ? $state['id'] : null;
    }

    /**
     * The institution of id() (loaded without scopes, memoised), or null.
     */
    public function get(): ?Institution
    {
        $id = $this->id();

        if ($id === null) {
            return null;
        }

        if ($this->institution?->getKey() !== $id) {
            $this->institution = Institution::withoutGlobalScopes()->find($id);
        }

        return $this->institution;
    }

    /**
     * Default institution_id of a scoped row created now: id() in member or national mode, else null.
     */
    public function idForWrites(): ?int
    {
        return $this->id();
    }

    /**
     * Derives the state from a user (and a national admin's session choice). Used by the middleware and the lazy resolution.
     */
    public function resolveFor(?User $user, ?Session $session = null): void
    {
        if ($user === null) {
            $this->forget();

            return;
        }

        $this->resolving = true;

        try {
            if (! $user->canAccessAllInstitutions()) {
                $this->restrictTo($user->institution_id);

                return;
            }

            $choice = $session?->get(self::SESSION_KEY);

            if ($choice === null || $choice === self::ALL || ! is_numeric($choice)) {
                $this->unrestricted();

                return;
            }

            $institutionId = (int) $choice;

            if (Institution::withoutGlobalScopes()->whereKey($institutionId)->exists()) {
                $this->viewAs($institutionId);

                return;
            }

            $session?->forget(self::SESSION_KEY);
            $this->unrestricted();
        } finally {
            $this->resolving = false;
        }
    }

    /**
     * Member mode restricted to the institution; null means closed (fail-closed).
     */
    public function restrictTo(?int $institutionId): void
    {
        $this->remember($institutionId === null
            ? ['mode' => InstitutionMode::Closed, 'id' => null]
            : ['mode' => InstitutionMode::Member, 'id' => $institutionId]);
    }

    /**
     * National mode: reads filtered to the institution, writes not fenced.
     */
    public function viewAs(int $institutionId): void
    {
        $this->remember(['mode' => InstitutionMode::National, 'id' => $institutionId]);
    }

    public function unrestricted(): void
    {
        $this->remember(['mode' => InstitutionMode::Unrestricted, 'id' => null]);
    }

    /**
     * Back to "unresolved": clears the memoised state, the memoised institution and the Context key.
     */
    public function forget(): void
    {
        $this->state = null;
        $this->institution = null;
        Context::forgetHidden(self::CONTEXT_KEY);
    }

    /**
     * Runs the callback restricted to the institution (member mode), restoring the previous state afterwards.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function runFor(Institution|int $institution, Closure $callback): mixed
    {
        $id = $institution instanceof Institution ? (int) $institution->getKey() : $institution;

        return $this->runWith(['mode' => InstitutionMode::Member, 'id' => $id], $callback);
    }

    /**
     * Runs the callback unrestricted (cross-institution code: approvals of national records, console work, public
     * pages), restoring the previous state afterwards.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function runUnrestricted(Closure $callback): mixed
    {
        return $this->runWith(['mode' => InstitutionMode::Unrestricted, 'id' => null], $callback);
    }

    public function canSwitch(?User $user): bool
    {
        return $user?->canAccessAllInstitutions() ?? false;
    }

    /**
     * @return array{mode: InstitutionMode, id: int|null}
     */
    private function state(): array
    {
        if ($this->resolving) {
            return self::unrestrictedState();
        }

        if ($this->overrides !== []) {
            return $this->overrides[array_key_last($this->overrides)];
        }

        if ($this->state !== null) {
            return $this->state;
        }

        $fromContext = self::fromContext(Context::getHidden(self::CONTEXT_KEY));

        if ($fromContext !== null) {
            return $fromContext;
        }

        $guard = Auth::guard();

        if ($guard->hasUser()) {
            $user = $guard->user();

            if ($user instanceof User) {
                $request = request();
                $this->resolveFor($user, $request->hasSession() ? $request->session() : null);

                return $this->state ?? self::unrestrictedState();
            }
        }

        return self::unrestrictedState();
    }

    /**
     * @param  array{mode: InstitutionMode, id: int|null}  $state
     */
    private function remember(array $state): void
    {
        $this->state = $state;

        if ($this->institution !== null && $this->institution->getKey() !== $state['id']) {
            $this->institution = null;
        }

        self::writeContext($state);
    }

    /**
     * @template TReturn
     *
     * @param  array{mode: InstitutionMode, id: int|null}  $state
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    private function runWith(array $state, Closure $callback): mixed
    {
        $hadContext = Context::hasHidden(self::CONTEXT_KEY);
        $previousContext = Context::getHidden(self::CONTEXT_KEY);

        $this->overrides[] = $state;
        self::writeContext($state);

        try {
            return $callback();
        } finally {
            array_pop($this->overrides);

            if ($hadContext) {
                Context::addHidden(self::CONTEXT_KEY, $previousContext);
            } else {
                Context::forgetHidden(self::CONTEXT_KEY);
            }
        }
    }

    /**
     * @param  array{mode: InstitutionMode, id: int|null}  $state
     */
    private static function writeContext(array $state): void
    {
        Context::addHidden(self::CONTEXT_KEY, ['mode' => $state['mode']->value, 'id' => $state['id']]);
    }

    /**
     * @return array{mode: InstitutionMode, id: int|null}|null
     */
    private static function fromContext(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $mode = InstitutionMode::tryFrom((string) ($value['mode'] ?? ''));

        if ($mode === null) {
            return null;
        }

        $id = isset($value['id']) && is_numeric($value['id']) ? (int) $value['id'] : null;

        if (in_array($mode, [InstitutionMode::Member, InstitutionMode::National], true) && $id === null) {
            return ['mode' => InstitutionMode::Closed, 'id' => null];
        }

        return ['mode' => $mode, 'id' => in_array($mode, [InstitutionMode::Member, InstitutionMode::National], true) ? $id : null];
    }

    /**
     * @return array{mode: InstitutionMode, id: int|null}
     */
    private static function unrestrictedState(): array
    {
        return ['mode' => InstitutionMode::Unrestricted, 'id' => null];
    }
}
