<?php

namespace App\Support\Certificates;

use App\Models\Certificate;
use App\Models\User;

/**
 * Certificates of a member for the account purge and the personal-data export (Phase 8 contract §10): deletes them for
 * good (verification then answers "not found"); exports code, title, type, issue date and status.
 */
final class CertificateEraser
{
    public function erase(User $user): void
    {
        /** Purge runs outside any institution context: every certificate of the holder goes. */
        Certificate::withoutInstitutionScope()->where('user_id', $user->getKey())->delete();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function export(User $user): array
    {
        /** The holder's own certificates in every institution. */
        return Certificate::withoutInstitutionScope()
            ->where('user_id', $user->getKey())
            ->orderBy('issued_at')
            ->get()
            ->map(fn (Certificate $certificate): array => [
                'code' => $certificate->code,
                'title' => $certificate->getTranslations('title'),
                'type' => $certificate->type->value,
                'hours' => $certificate->hours,
                'issued_at' => $certificate->issued_at->toIso8601String(),
                'status' => $certificate->status()->value,
            ])
            ->values()
            ->all();
    }
}
