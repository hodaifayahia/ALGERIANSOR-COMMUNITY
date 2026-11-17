<?php

namespace Database\Factories;

use App\Models\MfiFeedback;
use App\Models\MfiJourney;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MfiFeedback>
 */
class MfiFeedbackFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mfi_journey_id' => MfiJourney::factory(),
            'author_id' => null,
            'lean_canvas_id' => null,
            'body' => fake()->randomElement([
                'حدّد شريحة الزبائن بدقة أكبر قبل الانتقال إلى النموذج الأولي.',
                'فكرة واعدة، أنصحك بمقابلة عشرة زبائن محتملين على الأقل.',
                'راجع بنية التكاليف، فتكلفة النقل تبدو أقل من الواقع.',
            ]),
        ];
    }
}
