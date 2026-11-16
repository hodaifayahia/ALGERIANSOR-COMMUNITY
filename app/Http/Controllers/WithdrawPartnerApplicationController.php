<?php

namespace App\Http\Controllers;

use App\Enums\PartnerApplicationStatus;
use App\Http\Requests\Partners\WithdrawPartnerApplicationRequest;
use App\Models\PartnerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Signed withdrawal link of a partner application (Law 18-07 right, D22), e-mailed with the acknowledgment.
 *
 * The temporary signature is the authorisation (route middleware `signed`; tampered or expired links get 403). The
 * application is looked up by its public UUID with its trashed rows, so that a link opened again after the
 * withdrawal explains what happened instead of answering 404. A pending application shows a confirmation form that
 * posts to the same signed URL; approved, rejected and withdrawn applications show an explanation.
 *
 * Withdrawing soft-deletes the application (the retention command erases it after the trash period) and writes one
 * `withdrawn` audit entry without causer, whoever is signed in on the browser: the applicant acts through the link,
 * not through an account.
 */
class WithdrawPartnerApplicationController extends Controller
{
    public const string WITHDRAWN_EVENT = 'withdrawn';

    public function show(Request $request, string $application): Response
    {
        $record = PartnerApplication::withTrashed()->where('uuid', $application)->firstOrFail();

        return Inertia::render('partners/Withdraw', [
            'state' => self::state($record),
            'organizationName' => $record->organization_name,
            'actionUrl' => $request->fullUrl(),
            'rejectedRetentionDays' => (int) config('asr.partners.rejected_retention_days'),
            'privacyUrl' => Route::has('filament.partner.pages.privacy') ? route('filament.partner.pages.privacy') : null,
        ]);
    }

    public function store(WithdrawPartnerApplicationRequest $request): RedirectResponse
    {
        $application = $request->application();

        DB::transaction(function () use ($application): void {
            activity()->withoutLogging(fn (): ?bool => $application->delete());

            activity()
                ->performedOn($application)
                ->causedByAnonymous()
                ->event(self::WITHDRAWN_EVENT)
                ->log(self::WITHDRAWN_EVENT);
        });

        return redirect()->to($request->fullUrl())->with('success', __('become-partner.flash.withdrawn'));
    }

    /**
     * @return 'pending'|'approved'|'rejected'|'withdrawn'
     */
    public static function state(PartnerApplication $application): string
    {
        if ($application->trashed()) {
            return 'withdrawn';
        }

        return match ($application->status) {
            PartnerApplicationStatus::Pending => 'pending',
            PartnerApplicationStatus::Approved => 'approved',
            PartnerApplicationStatus::Rejected => 'rejected',
        };
    }
}
