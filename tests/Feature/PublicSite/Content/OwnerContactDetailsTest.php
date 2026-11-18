<?php

use App\Settings\GeneralSettings;
use App\Support\PublicSite\CompanyProfileManifest;

/*
 * The contact e-mail and social accounts the owner provided (QA plan §8, bug QA-006): recorded in the company-profile
 * manifest as known facts, shipped as GeneralSettings defaults and filled on existing installations by a settings
 * migration that never overwrites what an administrator already entered.
 */

const OWNER_EMAIL = 'algeriansorcommunity@gmail.com';

/**
 * @return array<string, string>
 */
function ownerSocialLinks(): array
{
    return [
        'email' => OWNER_EMAIL,
        'youtube' => 'https://www.youtube.com/@ALGERIANSORCOMMUNITY',
        'facebook' => 'https://www.facebook.com/profile.php?id=61591025387076',
        'x' => 'https://x.com/ALGERIANSOR',
        'instagram' => 'https://www.instagram.com/algeriansor_community/',
        'tiktok' => 'https://www.tiktok.com/@algeriansor_community',
    ];
}

function ownerContactMigration(): object
{
    $files = glob(database_path('settings/*_fill_owner_contact_details.php')) ?: [];

    expect($files)->toHaveCount(1);

    return require $files[0];
}

it('ships the owner contact e-mail and social accounts in the settings', function (): void {
    $settings = app(GeneralSettings::class);

    expect($settings->contact_email)->toBe(OWNER_EMAIL)
        ->and($settings->social_links)->toBe(ownerSocialLinks())
        ->and(GeneralSettings::defaults()['contact_email'])->toBe(OWNER_EMAIL)
        ->and(GeneralSettings::defaults()['social_links'])->toBe(ownerSocialLinks());
});

it('records them as known facts in the company-profile manifest', function (): void {
    expect(CompanyProfileManifest::field('contact.email')?->value)->toBe(OWNER_EMAIL)
        ->and(CompanyProfileManifest::field('contact.email')?->status)->toBe('known');

    foreach (ownerSocialLinks() as $network => $value) {
        $field = CompanyProfileManifest::field('social_links.'.$network);

        expect($field?->value)->toBe($value)
            ->and($field?->status)->toBe('known');
    }
});

it('never overwrites contact details an administrator already entered', function (): void {
    $settings = app(GeneralSettings::class);
    $settings->contact_email = 'contact@univ-ghardaia.dz';
    $settings->social_links = array_replace(ownerSocialLinks(), ['facebook' => 'https://www.facebook.com/univghardaia', 'tiktok' => null]);
    $settings->save();

    ownerContactMigration()->up();

    $fresh = app(GeneralSettings::class)->refresh();

    expect($fresh->contact_email)->toBe('contact@univ-ghardaia.dz')
        ->and($fresh->social_links['facebook'])->toBe('https://www.facebook.com/univghardaia')
        ->and($fresh->social_links['tiktok'])->toBe(ownerSocialLinks()['tiktok']);
});
