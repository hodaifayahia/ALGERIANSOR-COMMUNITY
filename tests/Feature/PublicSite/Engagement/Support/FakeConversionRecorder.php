<?php

namespace Tests\Feature\PublicSite\Engagement\Support;

use App\Enums\ConversionEventType;
use App\Support\PublicSite\Tracking\ConversionRecorder;
use Illuminate\Http\Request;

/**
 * Records the conversions the engagement endpoints report, instead of storing them (T6 owns the real recorder).
 */
final class FakeConversionRecorder implements ConversionRecorder
{
    /**
     * @var list<array{type: ConversionEventType, attributes: array<string, mixed>}>
     */
    public array $events = [];

    /**
     * Binds a fresh fake in the container and returns it.
     */
    public static function bind(): self
    {
        $recorder = new self;
        app()->instance(ConversionRecorder::class, $recorder);

        return $recorder;
    }

    public function record(ConversionEventType $type, Request $request, array $attributes = []): void
    {
        $this->events[] = ['type' => $type, 'attributes' => $attributes];
    }

    /**
     * @return list<ConversionEventType>
     */
    public function types(): array
    {
        return array_map(fn (array $event): ConversionEventType => $event['type'], $this->events);
    }
}
