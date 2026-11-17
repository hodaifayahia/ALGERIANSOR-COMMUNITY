<?php

namespace Database\Factories;

use App\Enums\CertificateType;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\Initiative;
use App\Models\Institution;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A valid manual certificate; pass the holder with forUser() (holder name snapshotted from it).
 *
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fn (): string => Certificate::generateCode(),
            'user_id' => User::factory()->student(),
            'institution_id' => fn (array $attributes): int => self::institutionOf($attributes['user_id']),
            'type' => CertificateType::Manual,
            'subject_type' => null,
            'subject_id' => null,
            'holder_name' => 'أمينة بن عيسى',
            'title' => [
                'ar' => 'شهادة تقدير لعضوية خلية الإعلام',
                'fr' => 'Certificat de reconnaissance pour l’engagement à la cellule médias',
                'en' => 'Certificate of recognition for the media cell membership',
            ],
            'hours' => null,
            'issued_at' => now(),
            'issued_by' => null,
            'revoked_at' => null,
            'revoked_by' => null,
            'revocation_reason' => null,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $user->getKey(),
            'institution_id' => $user->institution_id ?? Institution::primaryId(),
            'holder_name' => $user->name_ar !== '' ? $user->name_ar : $user->name,
        ]);
    }

    public function revoked(?User $by = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'revoked_at' => now(),
            'revoked_by' => $by?->getKey(),
            'revocation_reason' => 'صدرت عن طريق الخطأ.',
        ]);
    }

    public function forEvent(Event $event): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => CertificateType::EventAttendance,
            'subject_type' => $event->getMorphClass(),
            'subject_id' => $event->getKey(),
            'title' => ['ar' => 'شهادة حضور: '.$event->title, 'fr' => 'Attestation de présence : '.$event->title, 'en' => 'Certificate of attendance: '.$event->title],
        ]);
    }

    public function forInitiative(Initiative $initiative, string $hours = '6.00'): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => CertificateType::VolunteerHours,
            'subject_type' => $initiative->getMorphClass(),
            'subject_id' => $initiative->getKey(),
            'hours' => $hours,
            'title' => ['ar' => 'شهادة تطوع: '.$initiative->title, 'fr' => 'Attestation de bénévolat : '.$initiative->title, 'en' => 'Volunteering certificate: '.$initiative->title],
        ]);
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => CertificateType::ProjectAccepted,
            'subject_type' => $project->getMorphClass(),
            'subject_id' => $project->getKey(),
            'title' => ['ar' => 'شهادة مشروع: '.$project->title, 'fr' => 'Attestation de projet : '.$project->title, 'en' => 'Project certificate: '.$project->title],
        ]);
    }

    private static function institutionOf(mixed $userId): int
    {
        /** The holder may belong to any institution: read it unscoped. */
        $institutionId = User::withoutInstitutionScope()->whereKey($userId)->value('institution_id');

        return is_numeric($institutionId) ? (int) $institutionId : Institution::primaryId();
    }
}
