<?php

namespace App\Http\Requests\PublicSite;

use App\Enums\ContactCategory;
use App\Rules\AlgerianPhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The public contact form (Phase 3 contract §8.1). Guests and signed-in visitors may write; the explicit consent is
 * recorded with its version by the controller.
 *
 * Anti-spam without third parties: the `throttle:contact` limiter and an accessible honeypot (HONEYPOT_FIELD,
 * off-screen, out of the tab order, `autocomplete="off"`; not `website`, which browsers autofill). A filled honeypot
 * skips validation (isSpam()) so the controller answers a bot exactly as it answers a person, without storing
 * anything (the Phase 2 D16 pattern).
 */
class StoreContactMessageRequest extends FormRequest
{
    public const string HONEYPOT_FIELD = 'hp_field';

    public const int MESSAGE_MIN_LENGTH = 10;

    public const int MESSAGE_MAX_LENGTH = 5000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Whether the honeypot was filled: the submission comes from a bot and is dropped silently.
     */
    public function isSpam(): bool
    {
        return filled($this->input(self::HONEYPOT_FIELD));
    }

    protected function prepareForValidation(): void
    {
        $input = [];

        foreach (['name', 'organization', 'subject'] as $field) {
            if (is_string($this->input($field))) {
                $input[$field] = Str::squish($this->input($field));
            }
        }

        if (is_string($this->input('email'))) {
            $input['email'] = trim($this->input('email'));
        }

        if (is_string($this->input('message'))) {
            $input['message'] = trim($this->input('message'));
        }

        if ($this->has('phone')) {
            $input['phone'] = AlgerianPhoneNumber::normalizeOrNull($this->input('phone'));
        }

        $this->merge($input);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isSpam()) {
            return [];
        }

        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'string', 'max:255', 'email:rfc'],
            'phone' => ['nullable', 'string', 'max:20', new AlgerianPhoneNumber],
            'organization' => ['nullable', 'string', 'max:150'],
            'category' => ['required', 'string', Rule::enum(ContactCategory::class)],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:'.self::MESSAGE_MIN_LENGTH, 'max:'.self::MESSAGE_MAX_LENGTH],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'consent.accepted' => __('engagement.contact.validation.consent'),
        ];
    }
}
