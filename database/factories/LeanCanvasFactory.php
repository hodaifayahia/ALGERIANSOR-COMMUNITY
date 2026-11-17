<?php

namespace Database\Factories;

use App\Models\LeanCanvas;
use App\Models\MfiJourney;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeanCanvas>
 */
class LeanCanvasFactory extends Factory
{
    /**
     * Version 1 of a canvas with every block filled.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mfi_journey_id' => MfiJourney::factory(),
            'version' => 1,
            'problem' => 'يبيع الفلاحون تمورهم بأسعار منخفضة للوسطاء.',
            'customer_segments' => 'الأسر في المدن الكبرى والمتاجر المتخصصة.',
            'unique_value_proposition' => 'تمور طازجة من الواحة مباشرة وبسعر عادل للفلاح.',
            'solution' => 'متجر إلكتروني وشبكة توصيل بالتعاون مع تعاونيات الفلاحين.',
            'channels' => 'شبكات التواصل الاجتماعي والمعارض المحلية.',
            'revenue_streams' => 'هامش على كل طلبية واشتراكات شهرية.',
            'cost_structure' => 'التغليف والنقل والتسويق.',
            'key_metrics' => 'عدد الطلبيات الشهرية ونسبة الزبائن العائدين.',
            'unfair_advantage' => 'علاقة مباشرة مع فلاحي الواحة.',
            'author_id' => null,
        ];
    }

    public function forJourney(MfiJourney $journey, int $version = 1): static
    {
        return $this->state(fn (array $attributes): array => [
            'mfi_journey_id' => $journey->getKey(),
            'version' => $version,
            'author_id' => $journey->user_id,
        ]);
    }
}
