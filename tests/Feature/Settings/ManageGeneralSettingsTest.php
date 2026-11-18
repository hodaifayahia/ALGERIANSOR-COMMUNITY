<?php

use App\Enums\Locale;
use App\Filament\Admin\Pages\Settings\ManageGeneralSettings;
use App\Models\User;
use App\Settings\GeneralSettings;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('saves the names, contact details and social links', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->fillForm([
            'site_name' => ['ar' => '  منصة المسؤولية الاجتماعية بغرداية  ', 'fr' => 'Plateforme RSE de Ghardaïa', 'en' => ''],
            'site_short_name' => ['ar' => 'م.م.ج', 'fr' => null, 'en' => 'ASR'],
            'tagline' => ['ar' => 'تعلَّمها، عِشها، أثبِتها', 'fr' => 'Apprendre, vivre, prouver', 'en' => 'Learn it, live it, prove it'],
            'address' => ['ar' => 'جامعة غرداية، الجزائر', 'fr' => 'Université de Ghardaïa', 'en' => ''],
            'contact_email' => 'asr@univ-ghardaia.dz',
            'contact_phone' => '+213 29 88 00 00',
            'social_links' => [
                'email' => 'media@univ-ghardaia.dz',
                'youtube' => 'https://www.youtube.com/@asr-ghardaia',
                'facebook' => 'https://m.facebook.com/asr.ghardaia',
                'x' => '',
                'instagram' => 'https://www.instagram.com/asr.ghardaia',
                'tiktok' => null,
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified(__('settings.notifications.saved'));

    $settings = app(GeneralSettings::class)->refresh();

    expect($settings->site_name)->toEqual(['ar' => 'منصة المسؤولية الاجتماعية بغرداية', 'fr' => 'Plateforme RSE de Ghardaïa', 'en' => null])
        ->and($settings->site_short_name)->toEqual(['ar' => 'م.م.ج', 'fr' => null, 'en' => 'ASR'])
        ->and($settings->address)->toEqual(['ar' => 'جامعة غرداية، الجزائر', 'fr' => 'Université de Ghardaïa', 'en' => null])
        ->and($settings->contact_email)->toBe('asr@univ-ghardaia.dz')
        ->and($settings->contact_phone)->toBe('+213 29 88 00 00')
        ->and($settings->social_links)->toEqual([
            'email' => 'media@univ-ghardaia.dz',
            'youtube' => 'https://www.youtube.com/@asr-ghardaia',
            'facebook' => 'https://m.facebook.com/asr.ghardaia',
            'x' => null,
            'instagram' => 'https://www.instagram.com/asr.ghardaia',
            'tiktok' => null,
        ]);
});

it('writes the Arabic texts right to left and the French and English texts left to right', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $html = (string) $this->actingAs($admin)->get('/admin/settings/general')->assertOk()->getContent();

    foreach (['ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr'] as $locale => $direction) {
        expect(preg_match('/<input[^>]*wire:model="data\.site_name\.'.$locale.'"[^>]*>/', $html, $input))->toBe(1);
        expect($input[0])->toContain("dir=\"{$direction}\"")->toContain("lang=\"{$locale}\"");
    }
});

it('requires the Arabic version of the translated texts', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $component = Livewire::test(ManageGeneralSettings::class)
        ->fillForm([
            'site_name' => ['ar' => '', 'fr' => 'Plateforme', 'en' => 'Platform'],
            'tagline' => ['ar' => null, 'fr' => 'Slogan', 'en' => 'Tagline'],
        ])
        ->call('save')
        ->assertHasFormErrors(['site_name.ar' => 'required', 'tagline.ar' => 'required'])
        ->assertHasNoFormErrors(['site_name.fr', 'site_name.en', 'tagline.fr', 'tagline.en']);

    expect($component->errors()->first('data.site_name.ar'))->toContain(__('settings.common.translation_attribute', [
        'field' => __('settings.general.fields.site_name'),
        'locale' => Locale::Ar->getLabel(),
    ]))
        ->and(app(GeneralSettings::class)->refresh()->site_name)->toEqual(GeneralSettings::defaults()['site_name']);
});

it('rejects social links that are not secure links to the network', function (string $network, string $url): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->fillForm(['social_links' => [$network => $url]])
        ->call('save')
        ->assertHasFormErrors(["social_links.{$network}"]);

    // The refused link is not stored: the shipped value (the owner's account, QA-006) stays.
    expect(app(GeneralSettings::class)->refresh()->social_links[$network])->toBe(GeneralSettings::OWNER_SOCIAL_LINKS[$network]);
})->with([
    'plain http' => ['youtube', 'http://www.youtube.com/@asr-ghardaia'],
    'another site' => ['facebook', 'https://facebook.example.com/asr'],
    'look-alike host' => ['instagram', 'https://instagram.com.example.net/asr'],
    'credentials in the URL' => ['x', 'https://x.com@example.net/asr'],
    'script URL' => ['tiktok', 'javascript:alert(1)'],
]);

it('explains which site a social link must point to', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $component = Livewire::test(ManageGeneralSettings::class)
        ->fillForm(['social_links' => ['youtube' => 'https://vimeo.com/asr']])
        ->call('save');

    expect($component->errors()->get('data.social_links.youtube'))->toContain(__('settings.general.validation.social_host', [
        'network' => __('settings.general.social.youtube'),
    ]));
});

it('rejects a contact e-mail that is not an address', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->fillForm(['contact_email' => 'asr at univ-ghardaia'])
        ->call('save')
        ->assertHasFormErrors(['contact_email' => 'email']);

    // The refused address is not stored: the shipped one (QA-006) stays.
    expect(app(GeneralSettings::class)->refresh()->contact_email)->toBe(GeneralSettings::OWNER_CONTACT_EMAIL);
});

it('stores uploaded logos and the favicon on the public disk under brand/', function (): void {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->fillForm([
            'logo_light_path' => UploadedFile::fake()->image('logo-light.png', 640, 200),
            'logo_dark_path' => UploadedFile::fake()->image('logo-dark.webp', 640, 200),
            'favicon_path' => UploadedFile::fake()->image('favicon.png', 64, 64),
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(GeneralSettings::class)->refresh();

    expect($settings->logo_light_path)->toStartWith('brand/')->toEndWith('.png')
        ->and($settings->logo_dark_path)->toStartWith('brand/')->toEndWith('.webp')
        ->and($settings->favicon_path)->toStartWith('brand/')->toEndWith('.png');

    Storage::disk('public')->assertExists([$settings->logo_light_path, $settings->logo_dark_path, $settings->favicon_path]);
});

it('refuses SVG logos and favicons that are not square PNG images', function (string $field, Closure $makeFile): void {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->fillForm([$field => $makeFile()])
        ->call('save')
        ->assertHasFormErrors([$field]);

    expect(app(GeneralSettings::class)->refresh()->{$field})->toBeNull()
        ->and(Storage::disk('public')->allFiles(ManageGeneralSettings::ASSET_DIRECTORY))->toBeEmpty();
})->with([
    'SVG logo' => ['logo_light_path', fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'logo.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><script>alert(1)</script></svg>',
    )],
    'JPEG favicon' => ['favicon_path', fn (): UploadedFile => UploadedFile::fake()->image('favicon.jpg', 64, 64)],
    'rectangular favicon' => ['favicon_path', fn (): UploadedFile => UploadedFile::fake()->image('favicon.png', 64, 32)],
    'favicon under 32 pixels' => ['favicon_path', fn (): UploadedFile => UploadedFile::fake()->image('favicon.png', 16, 16)],
]);

it('deletes a replaced logo from the disk once the change is saved', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('brand/previous-logo.png', UploadedFile::fake()->image('previous.png', 300, 100)->getContent());
    $general = app(GeneralSettings::class);
    $general->logo_light_path = 'brand/previous-logo.png';
    $general->save();
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    // Like FilePond in the browser: remove the stored file, then upload its replacement.
    Livewire::test(ManageGeneralSettings::class)
        ->set('data.logo_light_path', [])
        ->fillForm(['logo_light_path' => UploadedFile::fake()->image('new-logo.png', 300, 100)])
        ->call('save')
        ->assertHasNoFormErrors();

    $newPath = app(GeneralSettings::class)->refresh()->logo_light_path;

    expect($newPath)->toStartWith('brand/')->not->toBe('brand/previous-logo.png');
    Storage::disk('public')->assertMissing('brand/previous-logo.png');
    Storage::disk('public')->assertExists($newPath);
});

it('keeps files outside the brand directory when a logo is removed', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('avatars/thumb.webp', 'image');
    $general = app(GeneralSettings::class);
    $general->logo_dark_path = 'avatars/thumb.webp';
    $general->save();
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->set('data.logo_dark_path', [])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(GeneralSettings::class)->refresh()->logo_dark_path)->toBeNull();
    Storage::disk('public')->assertExists('avatars/thumb.webp');
});

it('refuses a submitted file path that is not the stored logo', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('avatars/someone.webp', 'image');
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $component = Livewire::test(ManageGeneralSettings::class)
        ->set('data.logo_light_path', ['tampered' => 'avatars/someone.webp'])
        ->call('save')
        ->assertHasFormErrors(['logo_light_path']);

    expect($component->errors()->get('data.logo_light_path'))->toContain(__('settings.general.validation.asset_path'))
        ->and(app(GeneralSettings::class)->refresh()->logo_light_path)->toBeNull();
});
