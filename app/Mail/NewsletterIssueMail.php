<?php

namespace App\Mail;

use App\Models\NewsletterIssue;
use App\Models\NewsletterSubscriber;
use App\Support\Community\ContentSanitizer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\HtmlString;

/**
 * One newsletter issue for one confirmed subscriber (Phase 8 contract §6, ADR P8-G), in the issue's language: the
 * sanitized body, the subscriber's signed unsubscribe link in the body, and the `List-Unsubscribe` /
 * `List-Unsubscribe-Post: List-Unsubscribe=One-Click` headers (RFC 8058, as NewsletterConfirmation; the signed POST
 * route is CSRF-exempt). Without a subscriber it is the administrator's test copy: marked as a test, no unsubscribe
 * link or headers.
 */
class NewsletterIssueMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public NewsletterIssue $issue,
        public ?NewsletterSubscriber $subscriber = null,
    ) {
        $this->locale($issue->locale->value);
    }

    public function isTest(): bool
    {
        return $this->subscriber === null;
    }

    public function envelope(): Envelope
    {
        $subject = $this->isTest()
            ? (string) __('newsletter.mail.test_subject', ['subject' => $this->issue->subject], $this->issue->locale->value)
            : $this->issue->subject;

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.newsletter.issue',
            with: [
                'body' => new HtmlString(app(ContentSanitizer::class)->sanitize($this->issue->body)),
                'isTest' => $this->isTest(),
                'unsubscribeUrl' => $this->subscriber?->unsubscribeUrl(),
            ],
        );
    }

    public function headers(): Headers
    {
        if ($this->subscriber === null) {
            return new Headers;
        }

        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }
}
