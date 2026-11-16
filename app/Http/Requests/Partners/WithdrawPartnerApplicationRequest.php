<?php

namespace App\Http\Requests\Partners;

use App\Models\PartnerApplication;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Confirmation of the signed withdrawal link of a partner application (Law 18-07 right, D22).
 *
 * The temporary signature (route middleware `signed`) is the authorisation: the applicant has no account. Only a
 * pending application can be withdrawn. The application is looked up with its trashed rows, so a second click on the
 * link is answered with a validation error instead of a 404.
 */
class WithdrawPartnerApplicationRequest extends FormRequest
{
    private ?PartnerApplication $partnerApplication = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $application = $this->application();

                if ($application->trashed() || ! $application->isPending()) {
                    $validator->errors()->add('application', __('become-partner.validation.not_pending'));
                }
            },
        ];
    }

    /**
     * The application of the link (route parameter `application` = its public UUID), trashed rows included.
     */
    public function application(): PartnerApplication
    {
        return $this->partnerApplication ??= PartnerApplication::withTrashed()
            ->where('uuid', (string) $this->route('application'))
            ->firstOrFail();
    }
}
