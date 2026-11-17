<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * First-party funnel events (contract §7). Only page views, hero impressions and CTA clicks may be reported by the
 * browser; the other events are recorded by the server.
 */
enum ConversionEventType: string implements HasLabel
{
    use HasTranslatedLabel;

    case PageView = 'page_view';
    case HeroImpression = 'hero_impression';
    case CtaJoin = 'cta_join';
    case CtaDownloadApp = 'cta_download_app';
    case CtaBecomePartner = 'cta_become_partner';
    case CtaContact = 'cta_contact';
    case CtaNewsletter = 'cta_newsletter';
    case ApkDownload = 'apk_download';
    case SignUp = 'sign_up';
    case NewsletterSubscribed = 'newsletter_subscribed';
    case NewsletterConfirmed = 'newsletter_confirmed';
    case ContactSubmitted = 'contact_submitted';
    case PartnerApplicationSubmitted = 'partner_application_submitted';
    case AppLogin = 'app_login';

    public function isClientReportable(): bool
    {
        return match ($this) {
            self::PageView, self::HeroImpression, self::CtaJoin, self::CtaDownloadApp, self::CtaBecomePartner,
            self::CtaContact, self::CtaNewsletter => true,
            default => false,
        };
    }
}
