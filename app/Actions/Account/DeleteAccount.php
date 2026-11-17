<?php

namespace App\Actions\Account;

use App\Enums\Role;
use App\Enums\TestimonialStatus;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "Delete my account" (Law 18-07, right to erasure), first step: the account is soft-deleted, its API
 * tokens are revoked and its remember-me token rotated, so every session and device loses access at
 * once (the session guard no longer loads soft-deleted members). PurgeDeletedAccountsCommand erases
 * the data for good after `asr.privacy.account_purge_after_days` days; until then an administrator can
 * restore the account. The member's public testimonials are archived and their photos deleted at once.
 *
 * Refused for the last active national administrator, so the platform always keeps one.
 */
class DeleteAccount
{
    /**
     * @throws AccountDeletionRefused when the member is the last active administrator
     */
    public function handle(User $user): void
    {
        if (! $user->isAdmin()) {
            $this->softDelete($user);

            return;
        }

        // Two administrators deleting their accounts at the same time must not leave the platform without one.
        Cache::lock('asr:account-deletion:administrators', 10)->block(5, function () use ($user): void {
            if ($this->isLastActiveAdministrator($user)) {
                throw AccountDeletionRefused::lastAdministrator();
            }

            $this->softDelete($user);
        });
    }

    /**
     * Whether the member is a national administrator and no other active national administrator exists (D3: the
     * admin role holding `Access:AllInstitutions`). Counted without the institution scope on purpose: national
     * administrators belong to no institution, so a scoped count (a national admin switched to one institution's
     * view) would never find them. Institution administrators are not counted: they cannot replace a national one.
     */
    public function isLastActiveAdministrator(User $user): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        return ! User::withoutInstitutionScope()
            ->role(Role::Admin->value)
            ->permission('Access:AllInstitutions')
            ->active()
            ->whereKeyNot($user->getKey())
            ->exists();
    }

    protected function softDelete(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->setRememberToken(Str::random(60));
            $user->save();
            $user->delete();
        });

        $this->archiveTestimonials($user);
    }

    /**
     * The member's testimonials leave the public site at once (Law 18-07, Phase 3 contract §8.5): archived (the status
     * change is logged) and their photo deleted; PurgeDeletedAccount erases them for good with the account.
     * Testimonials are platform-level, so the look-up ignores the institution view.
     */
    protected function archiveTestimonials(User $user): void
    {
        CurrentInstitution::instance()->runUnrestricted(function () use ($user): void {
            Testimonial::withTrashed()
                ->where('user_id', $user->getKey())
                ->get()
                ->each(function (Testimonial $testimonial): void {
                    $testimonial->clearMediaCollection(Testimonial::PHOTO_COLLECTION);

                    if ($testimonial->status !== TestimonialStatus::Archived) {
                        $testimonial->forceFill(['status' => TestimonialStatus::Archived, 'is_featured' => false])->save();
                    }
                });
        });
    }
}
