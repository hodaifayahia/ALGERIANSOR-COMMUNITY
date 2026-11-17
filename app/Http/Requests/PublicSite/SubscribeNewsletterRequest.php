<?php

namespace App\Http\Requests\PublicSite;

use App\Enums\Locale;
use App\Settings\FeatureSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The newsletter sign-up (Phase 3 contract §8.2, Law 18-07): an e-mail address, the newsletter language, the explicit
 * consent and the form placement (`source`, for the funnel). Answers 404 while the `newsletter` module is off.
 *
 * A filled honeypot (HONEYPOT_FIELD) skips validation (isSpam()) so the controller answers a bot exactly as it answers
 * a person, without storing or sending anything.
 */
class SubscribeNewsletterRequest extends FormRequest
{
    public const string HONEYPOT_FIELD = 'hp_field';

    public const string SOURCE_PATTERN = '/^[a-z0-9_:]{1,40}$/';

    /**
     * Whether the newsletter sign-up is open (`newsletter` module of FeatureSettings).
     */
    public static function isOpen(): bool
    {
        return (bool) FeatureSettings::valueOrDefault('newsletter');
    }

    public function authorize(): bool
    {
        return self::isOpen();
    }

    /**
     * A closed module does not exist for visitors.
     */
    protected function failedAuthorization(): void
    {
        throw new NotFoundHttpException;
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
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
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
            'email' => ['required', 'string', 'max:255', 'email:rfc'],
            'locale' => ['nullable', 'string', Rule::enum(Locale::class)],
            'consent' => ['accepted'],
            'source' => ['nullable', 'string', 'max:40', 'regex:'.self::SOURCE_PATTERN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => __('engagement.newsletter.validation.email'),
            'email.email' => __('engagement.newsletter.validation.email'),
            'consent.accepted' => __('engagement.newsletter.validation.consent'),
        ];
    }

    /**
     * The newsletter language: the one chosen in the form, else the page's.
     */
    public function newsletterLocale(): Locale
    {
        return Locale::tryFrom((string) $this->input('locale')) ?? Locale::tryFrom(app()->getLocale()) ?? Locale::default();
    }
}
