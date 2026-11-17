<?php

use App\Enums\PublicPageKey;
use App\Enums\Role;
use App\Enums\SectionType;
use App\Models\AppRelease;
use App\Models\ContactMessage;
use App\Models\FaqItem;
use App\Models\MediaMention;
use App\Models\NewsletterSubscriber;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Models\SiteImage;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/*
 * Role × permission matrix of the public site (contract §9.5, §9.6): public content, contact messages and subscribers
 * are platform-level. Institution administrators and partners hold no Phase 3 permission; the media cell edits the
 * public content but never APK releases, consent documents, contact messages or the mailing list.
 */

/**
 * The Phase 3 permissions of the config (website, engagement, reports and the two new settings pages).
 *
 * @return list<string>
 */
function phase3Permissions(): array
{
    $groups = config('asr-permissions.groups');

    return [
        ...$groups['website'],
        ...$groups['engagement'],
        // The Phase 9 insights and Reports permissions joined the `reports` group later (institution-scoped).
        ...array_diff($groups['reports'], ['View:Insights', 'View:Reports']),
        'View:ManageCompanyProfileSettings',
        'View:ManagePublicSiteSettings',
    ];
}

test('the website, engagement and reports groups list the contract permissions', function (): void {
    $groups = config('asr-permissions.groups');

    expect($groups['website'])->toHaveCount(41)
        ->and($groups['website'])->toContain('Approve:Testimonial', 'ViewConsent:Testimonial', 'Update:PublicPage', 'Update:SiteImage', 'Delete:AppRelease')
        ->and($groups['website'])->not->toContain('Create:PublicPage', 'Delete:PublicPage', 'Create:SiteImage', 'Delete:SiteImage')
        ->and($groups['engagement'])->toBe([
            'ViewAny:ContactMessage', 'View:ContactMessage', 'Update:ContactMessage', 'Delete:ContactMessage', 'Restore:ContactMessage',
            'ForceDelete:ContactMessage', 'DeleteAny:ContactMessage', 'RestoreAny:ContactMessage', 'ForceDeleteAny:ContactMessage',
            'ViewAny:NewsletterSubscriber', 'View:NewsletterSubscriber', 'Delete:NewsletterSubscriber', 'DeleteAny:NewsletterSubscriber',
            'Export:NewsletterSubscriber',
        ])
        ->and($groups['reports'])->toBe(['View:ConversionFunnel', 'View:Insights', 'View:Reports'])
        ->and($groups['settings'])->toContain('View:ManageCompanyProfileSettings', 'View:ManagePublicSiteSettings')
        ->and($groups['settings'])->not->toContain('View:ManageHomepageSettings');
});

test('institution administrators, partners, teachers and students hold no Phase 3 permission', function (Role $role): void {
    expect(array_intersect(config("asr-permissions.roles.{$role->value}"), phase3Permissions()))->toBe([]);

    $user = createUser($role);

    foreach (phase3Permissions() as $permission) {
        expect($user->checkPermissionTo($permission))->toBeFalse("{$role->value} holds {$permission}");
    }
})->with([Role::InstitutionAdmin, Role::Partner, Role::Teacher, Role::Student]);

test('the media cell holds the website group except releases, permanent deletion and consent documents', function (): void {
    $mediaCell = config('asr-permissions.roles.media_cell');
    $excluded = ['ViewAny:AppRelease', 'View:AppRelease', 'Create:AppRelease', 'Update:AppRelease', 'Delete:AppRelease', 'ForceDelete:Testimonial', 'ForceDeleteAny:Testimonial', 'ViewConsent:Testimonial'];

    expect($mediaCell)->toEqualCanonicalizing([
        'Access:AdminPanel',
        ...array_values(array_diff(config('asr-permissions.groups.website'), $excluded)),
        'View:ManageCompanyProfileSettings',
        'View:ConversionFunnel',
        // Phase 8: news articles without permanent deletion, never the newsletter.
        ...array_values(array_diff(config('asr-permissions.groups.news'), ['ForceDelete:NewsPost', 'ViewAny:NewsletterIssue', 'View:NewsletterIssue', 'Create:NewsletterIssue', 'Update:NewsletterIssue', 'Delete:NewsletterIssue', 'Send:NewsletterIssue'])),
    ])
        ->and(array_intersect($mediaCell, config('asr-permissions.groups.engagement')))->toBe([])
        ->and($mediaCell)->not->toContain('View:ManagePublicSiteSettings');
});

test('the admin role holds every Phase 3 permission', function (): void {
    $admin = createUser(Role::Admin);

    foreach (phase3Permissions() as $permission) {
        expect($admin->checkPermissionTo($permission))->toBeTrue($permission);
    }
});

test('Shield mirrors the Phase 3 custom permissions, resources and widget exclusion', function (): void {
    expect(config('filament-shield.custom_permissions'))->toHaveKeys(['Approve:Testimonial', 'ViewConsent:Testimonial', 'Export:NewsletterSubscriber'])
        ->and(config('filament-shield.resources.manage'))->toMatchArray([
            'App\\Filament\\Admin\\Resources\\PublicPages\\PublicPageResource' => ['viewAny', 'view', 'update'],
            'App\\Filament\\Admin\\Resources\\SiteImages\\SiteImageResource' => ['viewAny', 'view', 'update'],
            'App\\Filament\\Admin\\Resources\\FaqItems\\FaqItemResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\TeamMembers\\TeamMemberResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\MediaMentions\\MediaMentionResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\Testimonials\\TestimonialResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny', 'restoreAny', 'forceDeleteAny'],
            'App\\Filament\\Admin\\Resources\\AppReleases\\AppReleaseResource' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'App\\Filament\\Admin\\Resources\\ContactMessages\\ContactMessageResource' => ['viewAny', 'view', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny', 'restoreAny', 'forceDeleteAny'],
            'App\\Filament\\Admin\\Resources\\NewsletterSubscribers\\NewsletterSubscriberResource' => ['viewAny', 'view', 'delete', 'deleteAny'],
        ])
        ->and(config('filament-shield.widgets.exclude'))->toContain('App\\Filament\\Admin\\Widgets\\ContentToFillWidget');

    $permissions = config('asr-permissions.permissions');

    foreach (config('filament-shield.resources.manage') as $resource => $methods) {
        if (! str_contains($resource, 'PublicPages') && ! in_array(class_basename($resource), ['SiteImageResource', 'FaqItemResource', 'TeamMemberResource', 'MediaMentionResource', 'TestimonialResource', 'AppReleaseResource', 'ContactMessageResource', 'NewsletterSubscriberResource'], true)) {
            continue;
        }

        $subject = str_replace('Resource', '', class_basename($resource));

        foreach ($methods as $method) {
            expect($permissions)->toContain(ucfirst($method).':'.$subject);
        }
    }
});

test('every new permission has a translated label for the role editor', function (): void {
    foreach (['ar', 'fr', 'en'] as $locale) {
        $labels = (require lang_path("{$locale}/asr.php"))['permission_labels'];

        foreach (['approve_testimonial', 'view_consent_testimonial', 'export_newsletter_subscriber', 'view_manage_company_profile_settings', 'view_manage_public_site_settings', 'view_conversion_funnel'] as $key) {
            expect($labels)->toHaveKey($key);
        }

        expect($labels)->not->toHaveKey('view_manage_homepage_settings');
    }
});

/**
 * Policy abilities per role: each row is [ability, arguments factory, roles allowed]. Records are in a state where the
 * business rules allow the action, so only the permissions decide.
 *
 * @return array<string, array{0: string, 1: Closure(): mixed, 2: list<Role>}>
 */
function phase3Abilities(): array
{
    $content = [Role::Admin, Role::MediaCell];
    $adminOnly = [Role::Admin];
    $nobody = [];

    $page = fn (): PublicPage => PublicPage::query()->firstWhere('key', PublicPageKey::Impact->value) ?? PublicPage::factory()->forKey(PublicPageKey::Impact)->create();
    $section = fn (): PageSection => PageSection::factory()->for($page(), 'page')->create();
    $testimonial = fn (): Testimonial => Testimonial::factory()->withConsent()->create();
    $release = function (): AppRelease {
        Storage::fake('local');

        return AppRelease::factory()->withApk()->create();
    };

    return [
        'page viewAny' => ['viewAny', fn () => PublicPage::class, $content],
        'page view' => ['view', $page, $content],
        'page update' => ['update', $page, $content],
        'page create' => ['create', fn () => PublicPage::class, $nobody],
        'page delete' => ['delete', $page, $nobody],
        'section viewAny' => ['viewAny', fn () => PageSection::class, $content],
        'section view' => ['view', $section, $content],
        'section create' => ['create', fn () => PageSection::class, $content],
        'section create of type' => ['createOfType', fn () => [PageSection::class, $page(), SectionType::RichText], $content],
        'section update' => ['update', $section, $content],
        'section reorder' => ['reorder', fn () => PageSection::class, $content],
        'section toggle visibility' => ['toggleVisibility', $section, $content],
        'section delete' => ['delete', $section, $content],
        'site image viewAny' => ['viewAny', fn () => SiteImage::class, $content],
        'site image update' => ['update', fn () => SiteImage::factory()->create(), $content],
        'site image create' => ['create', fn () => SiteImage::class, $nobody],
        'site image delete' => ['delete', fn () => SiteImage::factory()->create(), $nobody],
        'faq viewAny' => ['viewAny', fn () => FaqItem::class, $content],
        'faq create' => ['create', fn () => FaqItem::class, $content],
        'faq update' => ['update', fn () => FaqItem::factory()->create(), $content],
        'faq delete' => ['delete', fn () => FaqItem::factory()->create(), $content],
        'faq deleteAny' => ['deleteAny', fn () => FaqItem::class, $content],
        'testimonial viewAny' => ['viewAny', fn () => Testimonial::class, $content],
        'testimonial create' => ['create', fn () => Testimonial::class, $content],
        'testimonial update' => ['update', $testimonial, $content],
        'testimonial approve' => ['approve', $testimonial, $content],
        'testimonial reject' => ['reject', $testimonial, $content],
        'testimonial withdraw consent' => ['withdrawConsent', $testimonial, $content],
        'testimonial delete' => ['delete', $testimonial, $content],
        'testimonial restore' => ['restore', $testimonial, $content],
        'testimonial force delete' => ['forceDelete', $testimonial, $adminOnly],
        'testimonial force delete any' => ['forceDeleteAny', fn () => Testimonial::class, $adminOnly],
        'testimonial consent document' => ['viewConsent', $testimonial, $adminOnly],
        'team viewAny' => ['viewAny', fn () => TeamMember::class, $content],
        'team create' => ['create', fn () => TeamMember::class, $content],
        'team update' => ['update', fn () => TeamMember::factory()->create(), $content],
        'team withdraw consent' => ['withdrawConsent', fn () => TeamMember::factory()->create(), $content],
        'team delete' => ['delete', fn () => TeamMember::factory()->create(), $content],
        'media mention viewAny' => ['viewAny', fn () => MediaMention::class, $content],
        'media mention create' => ['create', fn () => MediaMention::class, $content],
        'media mention update' => ['update', fn () => MediaMention::factory()->create(), $content],
        'media mention delete' => ['delete', fn () => MediaMention::factory()->create(), $content],
        'release viewAny' => ['viewAny', fn () => AppRelease::class, $adminOnly],
        'release view' => ['view', $release, $adminOnly],
        'release create' => ['create', fn () => AppRelease::class, $adminOnly],
        'release update' => ['update', $release, $adminOnly],
        'release publish' => ['publish', $release, $adminOnly],
        'release delete' => ['delete', $release, $adminOnly],
        'contact viewAny' => ['viewAny', fn () => ContactMessage::class, $adminOnly],
        'contact view' => ['view', fn () => ContactMessage::factory()->create(), $adminOnly],
        'contact update' => ['update', fn () => ContactMessage::factory()->create(), $adminOnly],
        'contact delete' => ['delete', fn () => ContactMessage::factory()->create(), $adminOnly],
        'contact force delete' => ['forceDelete', fn () => ContactMessage::factory()->create(), $adminOnly],
        'contact create' => ['create', fn () => ContactMessage::class, $nobody],
        'subscriber viewAny' => ['viewAny', fn () => NewsletterSubscriber::class, $adminOnly],
        'subscriber view' => ['view', fn () => NewsletterSubscriber::factory()->create(), $adminOnly],
        'subscriber delete' => ['delete', fn () => NewsletterSubscriber::factory()->create(), $adminOnly],
        'subscriber export' => ['export', fn () => NewsletterSubscriber::class, $adminOnly],
        'subscriber create' => ['create', fn () => NewsletterSubscriber::class, $nobody],
        'subscriber update' => ['update', fn () => NewsletterSubscriber::factory()->create(), $nobody],
    ];
}

test('each role gets exactly the Phase 3 abilities of the matrix', function (string $ability, Closure $arguments, array $allowed): void {
    $roles = [Role::Admin, Role::InstitutionAdmin, Role::MediaCell, Role::Teacher, Role::Student, Role::Partner];
    $users = [];

    foreach ($roles as $role) {
        $users[$role->value] = createUser($role);
    }

    $args = $arguments();

    foreach ($roles as $role) {
        /** @var User $user */
        $user = $users[$role->value];

        expect(Gate::forUser($user)->allows($ability, $args))->toBe(
            in_array($role, $allowed, true),
            "{$role->value} → {$ability}",
        );
    }
})->with(phase3Abilities());

test('a media cell student of another institution has the same platform-level access', function (): void {
    $otherInstitution = createInstitution();
    $mediaCell = createUser(Role::MediaCell, ['institution_id' => $otherInstitution->id]);
    $faq = FaqItem::factory()->create();
    $this->actingAs($mediaCell);

    expect(Gate::forUser($mediaCell)->allows('update', $faq))->toBeTrue()
        ->and(Gate::forUser($mediaCell)->allows('viewAny', ContactMessage::class))->toBeFalse()
        ->and(Gate::forUser($mediaCell)->allows('export', NewsletterSubscriber::class))->toBeFalse();
});
