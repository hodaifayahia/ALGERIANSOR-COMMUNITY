<?php

namespace Database\Factories;

use App\Enums\MfiStage;
use App\Models\MfiJourney;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PitchEntry>
 */
class PitchEntryFactory extends Factory
{
    /**
     * An unranked entry of a journey at the pitch stage.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pitch_day_id' => PitchDay::factory(),
            'mfi_journey_id' => MfiJourney::factory()->atStage(MfiStage::Pitch),
            'average_score' => null,
            'rank' => null,
            'is_winner' => false,
        ];
    }
}
