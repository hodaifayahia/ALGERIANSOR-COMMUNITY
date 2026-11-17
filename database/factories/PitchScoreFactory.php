<?php

namespace Database\Factories;

use App\Models\PitchEntry;
use App\Models\PitchScore;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PitchScore>
 */
class PitchScoreFactory extends Factory
{
    /**
     * Every criterion at 4 (total 80).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pitch_entry_id' => PitchEntry::factory(),
            'juror_id' => User::factory()->teacher(),
            'scores' => ['problem' => 4, 'solution' => 4, 'market' => 4, 'team' => 4, 'presentation' => 4],
            'total' => '80.00',
            'comment' => 'عرض مقنع وفريق متحمس.',
        ];
    }
}
