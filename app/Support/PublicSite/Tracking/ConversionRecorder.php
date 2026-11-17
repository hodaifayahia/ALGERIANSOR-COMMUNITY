<?php

namespace App\Support\PublicSite\Tracking;

use App\Enums\ConversionEventType;
use Illuminate\Http\Request;

/**
 * First-party conversion events (contract §7.2, P3-H, P3-Q). Never stores a user id, never throws.
 */
interface ConversionRecorder
{
    /**
     * @param  array{page?: string|null, placement?: string|null, variant?: string|null}  $attributes
     */
    public function record(ConversionEventType $type, Request $request, array $attributes = []): void;
}
