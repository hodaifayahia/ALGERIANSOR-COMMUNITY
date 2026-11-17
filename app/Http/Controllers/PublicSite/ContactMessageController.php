<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\ContactMessageStatus;
use App\Enums\ConversionEventType;
use App\Enums\PublicPageKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicSite\StoreContactMessageRequest;
use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\PublicSite\NewContactMessage;
use App\Support\PublicSite\Tracking\ConversionRecorder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * `POST /contact` (`contact.store`, throttle:contact; Phase 3 contract §8.1): stores the message with the consent
 * version and the page's language (no IP address, no user agent), tells the members who read the inbox, records the
 * `contact_submitted` conversion, and goes back with the translated confirmation.
 */
class ContactMessageController extends Controller
{
    public function store(StoreContactMessageRequest $request, ConversionRecorder $recorder): RedirectResponse
    {
        if ($request->isSpam()) {
            return $this->submitted();
        }

        /** @var array{name: string, email: string, phone?: string|null, organization?: string|null, category: string, subject: string, message: string} $data */
        $data = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($data, $user): void {
            $message = ContactMessage::create([
                'category' => $data['category'],
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'organization' => $data['organization'] ?? null,
                'subject' => $data['subject'],
                'message' => $data['message'],
                'locale' => app()->getLocale(),
                'status' => ContactMessageStatus::New,
                'user_id' => $user instanceof User ? $user->getKey() : null,
                'consent_version' => (string) config('asr.privacy.contact_consent_version'),
                'consented_at' => now(),
            ]);

            Notification::send(self::recipients(), new NewContactMessage($message));
        });

        $recorder->record(ConversionEventType::ContactSubmitted, $request, ['page' => PublicPageKey::Contact->value]);

        return $this->submitted();
    }

    /**
     * Active members who may read contact messages. Unscoped on purpose (Phase 2 §7 "platform-wide invariants use
     * unscoped queries"): a signed-in member of institution B who writes would otherwise only reach B's members and
     * miss the national administrators. Contact messages are platform-level, so institution administrators hold no
     * contact permission and never receive the entry.
     *
     * @return Collection<int, User>
     */
    public static function recipients(): Collection
    {
        return User::withoutInstitutionScope()
            ->permission('ViewAny:ContactMessage')
            ->active()
            ->get();
    }

    /**
     * The same answer for a stored message and for a dropped bot submission.
     */
    protected function submitted(): RedirectResponse
    {
        return back()->with('success', __('engagement.contact.success'));
    }
}
