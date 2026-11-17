<?php

namespace App\Http\Requests\Partners;

use App\Enums\Locale;
use App\Enums\OrganizationType;
use App\Enums\PartnershipInterest;
use App\Enums\PublicPageKey;
use App\Models\PartnerApplication;
use App\Settings\FeatureSettings;
use App\Support\PublicSite\LocalizedUrl;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * A public "Become a partner" application (ADR-044, Phase 2 contract §7.5). Guests and signed-in visitors may apply
 * while the `partners` module is on (FeatureSettings).
 *
 * Anti-spam without third parties (D16): an accessible honeypot field (HONEYPOT_FIELD) and success-only rate limits
 * counted by the controller. A filled honeypot skips validation (isSpam()), so that the controller answers a bot
 * exactly as it answers a person, without storing anything.
 *
 * Phone numbers accept international and landline formats (D16, exception to ADR-038): organisations use
 * switchboards and foreign numbers.
 */
class StorePartnerApplicationRequest extends FormRequest
{
    /** Hidden field that people never fill (off-screen, aria-hidden, out of the tab order). */
    public const string HONEYPOT_FIELD = 'homepage';

    /** Optional return address of the embedded form (allowlisted, see redirectTarget()). */
    public const string REDIRECT_FIELD = 'redirect_to';

    public const string CONTACT_NAME_AR_PATTERN = '/^[\p{Arabic}\s\'.\-]+$/u';

    public const string PHONE_PATTERN = '/^\+?[0-9\s().\-]{6,30}$/';

    public const int MESSAGE_MAX_LENGTH = 2000;

    /**
     * Whether the public form accepts applications (`partners` module of FeatureSettings, on by default).
     */
    public static function applicationsOpen(): bool
    {
        return (bool) FeatureSettings::valueOrDefault('partners');
    }

    public function authorize(): bool
    {
        return self::applicationsOpen();
    }

    /**
     * Whether the honeypot was filled: the submission comes from a bot and is dropped silently.
     */
    public function isSpam(): bool
    {
        return filled($this->input(self::HONEYPOT_FIELD));
    }

    /**
     * Where to go after a submission made from the form embedded in `/for-partners` (Phase 3 contract §8.3): the
     * optional `redirect_to` field is honoured only when it is that page's URL in one of the three locales, so it can
     * never be used as an open redirect. Null = back to the form page.
     */
    public function redirectTarget(): ?string
    {
        $target = $this->input(self::REDIRECT_FIELD);

        if (! is_string($target) || $target === '') {
            return null;
        }

        foreach (Locale::cases() as $locale) {
            if (hash_equals(LocalizedUrl::page(PublicPageKey::ForPartners, $locale), $target)) {
                return $target;
            }
        }

        return null;
    }

    protected function prepareForValidation(): void
    {
        $input = [];

        foreach (['organization_name', 'website', 'city', 'contact_name', 'contact_name_ar', 'contact_role', 'contact_phone'] as $field) {
            if (is_string($this->input($field))) {
                $input[$field] = Str::squish($this->input($field));
            }
        }

        if (is_string($this->input('contact_email'))) {
            $input['contact_email'] = Str::lower(trim($this->input('contact_email')));
        }

        if (is_string($this->input('message'))) {
            $input['message'] = trim($this->input('message'));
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
            'organization_name' => ['required', 'string', 'min:2', 'max:200'],
            'organization_type' => ['required', 'string', Rule::enum(OrganizationType::class)],
            'website' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'city' => ['nullable', 'string', 'max:120'],
            'contact_name' => ['required', 'string', 'min:3', 'max:150'],
            'contact_name_ar' => ['nullable', 'string', 'min:3', 'max:150', 'regex:'.self::CONTACT_NAME_AR_PATTERN],
            'contact_role' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['required', 'string', 'max:255', 'email:rfc', $this->noOtherPendingApplication(...)],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:'.self::PHONE_PATTERN],
            'interests' => ['required', 'array', 'min:1', 'max:'.count(PartnershipInterest::cases())],
            'interests.*' => ['required', 'string', 'distinct', Rule::enum(PartnershipInterest::class)],
            'message' => ['nullable', 'string', 'max:'.self::MESSAGE_MAX_LENGTH],
            'privacy_consent' => ['accepted'],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact_name_ar.regex' => __('become-partner.validation.contact_name_ar_script'),
            'contact_phone.regex' => __('become-partner.validation.contact_phone_format'),
            'interests.required' => __('become-partner.validation.interests_required'),
            'interests.min' => __('become-partner.validation.interests_required'),
            'interests.array' => __('become-partner.validation.interests_invalid'),
            'interests.max' => __('become-partner.validation.interests_invalid'),
            'interests.*.required' => __('become-partner.validation.interests_invalid'),
            'interests.*.string' => __('become-partner.validation.interests_invalid'),
            'interests.*.distinct' => __('become-partner.validation.interests_invalid'),
            'interests.*.enum' => __('become-partner.validation.interests_invalid'),
            'privacy_consent.accepted' => __('become-partner.validation.privacy_consent'),
            'terms.accepted' => __('become-partner.validation.terms'),
        ];
    }

    /**
     * One pending application per e-mail address (D16). Withdrawn (soft-deleted), approved and rejected applications
     * do not count, so an applicant can apply again once the previous application is closed. The comparison ignores
     * case, whatever collation the database uses.
     */
    protected function noOtherPendingApplication(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $exists = PartnerApplication::query()
            ->pending()
            ->whereRaw('lower(contact_email) = ?', [Str::lower($value)])
            ->exists();

        if ($exists) {
            $fail(__('become-partner.validation.contact_email_pending'));
        }
    }
}
