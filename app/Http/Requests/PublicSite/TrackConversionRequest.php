<?php

namespace App\Http\Requests\PublicSite;

use App\Enums\ConversionEventType;
use App\Enums\Locale;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A first-party conversion event posted to `/_t` by resources/js/lib/tracking.ts (contract §7.1, §7.2): only the
 * events a browser may report (page views, hero impressions, CTA clicks), short and shaped fields; unknown keys are
 * ignored (only validated data is recorded). Anonymous: nothing here identifies the visitor.
 */
class TrackConversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $reportable = array_values(array_map(
            fn (ConversionEventType $type): string => $type->value,
            array_filter(ConversionEventType::cases(), fn (ConversionEventType $type): bool => $type->isClientReportable()),
        ));

        return [
            'event' => ['required', 'string', Rule::in($reportable)],
            'page' => ['nullable', 'string', 'regex:/^[a-z_]{1,40}$/'],
            'locale' => ['nullable', 'string', Rule::in(Locale::values())],
            'placement' => ['nullable', 'string', 'regex:/^[a-z_:]{1,40}$/'],
            'variant' => ['nullable', 'string', Rule::in(['a', 'b'])],
            'referrer' => ['nullable', 'string', 'max:2048'],
            'utm_source' => ['nullable', 'string', 'max:60'],
            'utm_medium' => ['nullable', 'string', 'max:60'],
            'utm_campaign' => ['nullable', 'string', 'max:80'],
        ];
    }
}
