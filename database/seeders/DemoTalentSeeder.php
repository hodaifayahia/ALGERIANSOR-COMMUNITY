<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\TalentCategory;
use App\Enums\TalentVisibility;
use App\Models\Institution;
use App\Models\TalentProfile;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Arabic demo talent profiles (Phase 8 contract §12; DemoUserSeeder::ENVIRONMENTS only): student@'s public profile
 * «مصمّمة جرافيك ومطوّرة واجهات» (open to opportunities), then seven more students of the primary institution across
 * every visibility, one of them hidden by the institution administrator. Models only, unrestricted, idempotent (skipped
 * once student@ has a profile) and deterministic.
 */
class DemoTalentSeeder extends Seeder
{
    public const string MAIN_HEADLINE = 'مصمّمة جرافيك ومطوّرة واجهات';

    /**
     * headline => [visibility, open to opportunities, hidden, categories, skills].
     *
     * @var array<string, array{0: TalentVisibility, 1: bool, 2: bool, 3: list<TalentCategory>, 4: list<string>}>
     */
    public const array OTHER_PROFILES = [
        'مطوّر تطبيقات ويب' => [TalentVisibility::Public, true, false, [TalentCategory::Programming], ['Laravel', 'Vue.js', 'قواعد البيانات']],
        'مصوّر ومونتير فيديو' => [TalentVisibility::Partners, true, false, [TalentCategory::Media, TalentCategory::Arts], ['التصوير الفوتوغرافي', 'المونتاج', 'Premiere Pro']],
        'كاتبة محتوى ومترجمة' => [TalentVisibility::Institution, false, false, [TalentCategory::Writing, TalentCategory::Languages], ['الكتابة الإبداعية', 'الترجمة', 'التدقيق اللغوي']],
        'منظّم فعاليات تطوعية' => [TalentVisibility::Public, true, false, [TalentCategory::CommunityService], ['إدارة الفرق', 'التخطيط', 'التواصل']],
        'باحثة في الطاقات المتجددة' => [TalentVisibility::Partners, false, false, [TalentCategory::Research], ['تحليل البيانات', 'MATLAB', 'كتابة التقارير']],
        'رائد أعمال ناشئ' => [TalentVisibility::Private, true, false, [TalentCategory::Entrepreneurship], ['نموذج العمل', 'التسويق الرقمي']],
        'لاعب كرة طائرة ومدرّب' => [TalentVisibility::Institution, false, true, [TalentCategory::Sports], ['التدريب الرياضي', 'روح الفريق']],
    ];

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoTalentSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

            return;
        }

        $seeded = CurrentInstitution::instance()->runUnrestricted(fn (): bool => DB::transaction(fn (): bool => $this->seed()));

        if ($seeded) {
            $this->command?->info(sprintf('Seeded %d demo talent profiles.', count(self::OTHER_PROFILES) + 1));
        }
    }

    protected function seed(): bool
    {
        $institutionId = Institution::primaryId();
        $student = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->first();
        $moderator = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['institution_admin'])->first();

        if ($student === null) {
            $this->command?->warn('DemoTalentSeeder skipped: run DemoUserSeeder first.');

            return false;
        }

        if (TalentProfile::withoutGlobalScopes()->where('user_id', $student->getKey())->exists()) {
            $this->command?->info('The demo talent profiles already exist: skipping DemoTalentSeeder.');

            return false;
        }

        TalentProfile::query()->create([
            'institution_id' => $student->institution_id ?? $institutionId,
            'user_id' => $student->getKey(),
            'headline' => self::MAIN_HEADLINE,
            'bio' => 'طالبة في الإعلام الآلي، أصمّم الهويات البصرية والملصقات للجمعيات الطلابية وأطوّر واجهات مواقع بسيطة وسريعة. أبحث عن تدريب في التصميم أو تطوير الواجهات.',
            'categories' => [TalentCategory::Design->value, TalentCategory::Programming->value],
            'skills' => ['Figma', 'Illustrator', 'HTML و CSS', 'Tailwind CSS', 'تصميم الهويات البصرية'],
            'links' => [['label' => 'معرض أعمالي', 'url' => 'https://example.org/portfolio']],
            'is_open_to_opportunities' => true,
            'visibility' => TalentVisibility::Public,
            'public_consent_at' => now(),
        ]);

        $others = User::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->role(Role::Student->value)
            ->whereNotIn('email', DemoUserSeeder::NAMED_ACCOUNTS)
            ->whereNotIn('id', TalentProfile::withoutGlobalScopes()->withTrashed()->select('user_id'))
            ->orderBy('id')
            ->limit(count(self::OTHER_PROFILES))
            ->get()
            ->values();

        $index = 0;

        foreach (self::OTHER_PROFILES as $headline => [$visibility, $open, $hidden, $categories, $skills]) {
            $owner = $others->get($index++);

            if ($owner === null) {
                break;
            }

            TalentProfile::query()->create([
                'institution_id' => $institutionId,
                'user_id' => $owner->getKey(),
                'headline' => $headline,
                'bio' => 'طالب في جامعة غرداية يشارك في أنشطة المسؤولية الاجتماعية ويسعى إلى تطوير مهاراته في خدمة مجتمعه.',
                'categories' => array_map(fn (TalentCategory $category): string => $category->value, $categories),
                'skills' => $skills,
                'links' => [],
                'is_open_to_opportunities' => $open,
                'visibility' => $visibility,
                'public_consent_at' => $visibility === TalentVisibility::Public ? now() : null,
                'hidden_at' => $hidden ? now() : null,
                'hidden_by' => $hidden ? $moderator?->getKey() : null,
            ]);
        }

        return true;
    }
}
