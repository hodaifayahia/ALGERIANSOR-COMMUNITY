<?php

namespace Database\Seeders;

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use App\Models\Agreement;
use App\Models\Institution;
use App\Models\Organization;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Database\Seeder;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Demo partnership agreements (Phase 8 contract §12): demo environments only, unrestricted, activity log off,
 * deterministic and idempotent (one agreement per demo reference, skipped when it exists, trashed included). Four
 * agreements with the demo partner organisations in various statuses (the first two with the organisation of
 * partner@example.com, one linked to the primary institution, one signed with a small generated PDF). The primary ASR
 * agreement (PublicSiteSeeder / settings migration) is never touched.
 */
class DemoAgreementSeeder extends Seeder
{
    /**
     * @var list<array{reference: string, organization: int, type: AgreementType, status: AgreementStatus, title: string, objectives: string, linked: bool, document: bool}>
     */
    private const array AGREEMENTS = [
        [
            'reference' => 'DEMO-AGR-2026-01',
            'organization' => 0,
            'type' => AgreementType::Partnership,
            'status' => AgreementStatus::Active,
            'title' => 'اتفاقية شراكة مع :name',
            'objectives' => 'تنظيم حملات تطوعية مشتركة لفائدة سكان الأحياء، وتأطير الطلبة المتطوعين في الميدان.',
            'linked' => true,
            'document' => true,
        ],
        [
            'reference' => 'DEMO-AGR-2026-02',
            'organization' => 0,
            'type' => AgreementType::Mou,
            'status' => AgreementStatus::UnderNegotiation,
            'title' => 'مذكرة تفاهم مع :name حول تربصات الطلبة',
            'objectives' => 'استقبال طلبة الجامعة في تربصات ميدانية مرتبطة بمشاريع المسؤولية الاجتماعية.',
            'linked' => false,
            'document' => false,
        ],
        [
            'reference' => 'DEMO-AGR-2026-03',
            'organization' => 1,
            'type' => AgreementType::Mou,
            'status' => AgreementStatus::Proposed,
            'title' => 'مذكرة تفاهم مع :name لمرافقة المشاريع الناشئة',
            'objectives' => 'مرافقة حاملي المشاريع من الطلبة وتقديم جلسات توجيه شهرية.',
            'linked' => false,
            'document' => false,
        ],
        [
            'reference' => 'DEMO-AGR-2025-04',
            'organization' => 2,
            'type' => AgreementType::Framework,
            'status' => AgreementStatus::Expired,
            'title' => 'اتفاقية إطار مع :name',
            'objectives' => 'دعم الأنشطة الثقافية والبيئية للنوادي الطلابية.',
            'linked' => false,
            'document' => false,
        ],
    ];

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoAgreementSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

            return;
        }

        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            CurrentInstitution::instance()->runUnrestricted(function (): void {
                $organizations = Organization::query()->orderBy('id')->limit(3)->get()->values();

                if ($organizations->isEmpty()) {
                    $this->command?->warn('DemoAgreementSeeder skipped: run DemoPartnerSeeder first.');

                    return;
                }

                foreach (self::AGREEMENTS as $index => $spec) {
                    if (Agreement::withTrashed()->where('reference', $spec['reference'])->exists()) {
                        continue;
                    }

                    $organization = $organizations->get($spec['organization']) ?? $organizations->first();
                    $this->seedAgreement($spec, $organization, $index);
                }
            });
        } finally {
            if ($wasLogging) {
                $activityLog->enable();
            }
        }
    }

    /**
     * @param  array{reference: string, organization: int, type: AgreementType, status: AgreementStatus, title: string, objectives: string, linked: bool, document: bool}  $spec
     */
    private function seedAgreement(array $spec, Organization $organization, int $index): void
    {
        $name = (string) ($organization->getTranslation('name', 'ar', false) ?: $organization->getTranslation('name', 'fr'));
        $signed = in_array($spec['status'], [AgreementStatus::Active, AgreementStatus::Signed, AgreementStatus::Expired], true);
        $start = $spec['status'] === AgreementStatus::Expired ? today()->subYears(2)->startOfMonth() : today()->subMonths(4 - $index)->startOfMonth();

        $agreement = Agreement::query()->create([
            'organization_id' => $organization->id,
            'institution_id' => $spec['linked'] ? Institution::primaryId() : null,
            'title' => ['ar' => str_replace(':name', $name, $spec['title'])],
            'type' => $spec['type'],
            'status' => $spec['status'],
            'reference' => $spec['reference'],
            'signed_at' => $signed ? $start->copy()->subWeek()->toDateString() : null,
            'start_date' => $signed ? $start->toDateString() : null,
            'end_date' => $signed ? $start->copy()->addYear()->subDay()->toDateString() : null,
            'objectives' => ['ar' => $spec['objectives']],
            'parties' => [
                ['name' => ['ar' => 'جامعة غرداية'], 'represented_by' => ['ar' => 'نيابة المديرية للعلاقات الخارجية']],
                ['name' => ['ar' => $name], 'represented_by' => null],
            ],
            'commitments' => [
                ['party' => 'university', 'text' => ['ar' => 'توفير فضاءات الجامعة وتأطير الطلبة المشاركين.'], 'progress' => $signed ? 60 : 0],
            ],
            'signatories' => $signed ? [
                ['party' => 'university', 'name' => 'مدير الجامعة (عرض تجريبي)', 'title' => ['ar' => 'مدير الجامعة']],
            ] : [],
            'responsible_persons' => 'منسق الشراكات بالجامعة (عرض تجريبي)',
            'is_primary' => false,
        ]);

        if ($spec['document']) {
            $agreement->addMediaFromString(self::demoPdf($spec['reference']))
                ->usingFileName(strtolower($spec['reference']).'.pdf')
                ->toMediaCollection(Agreement::DOCUMENT_COLLECTION);
        }
    }

    /**
     * A minimal one-page PDF (no library): the demo stand-in for a signed copy.
     */
    public static function demoPdf(string $reference): string
    {
        $text = 'Demo agreement '.$reference;
        $stream = 'BT /F1 18 Tf 72 720 Td ('.$text.') Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $number => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($number + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
