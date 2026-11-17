<?php

use Symfony\Component\Finder\Finder;

/**
 * Static checks of the Capacitor Android shell in mobile/ (no build; the build gate is scripts/build.sh).
 */
function mobilePath(string $path = ''): string
{
    return base_path('mobile'.($path === '' ? '' : '/'.$path));
}

it('keeps the mobile project separate from the root front-end build', function (): void {
    $package = json_decode((string) file_get_contents(mobilePath('package.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($package['name'])->toBe('asr-mobile')
        ->and($package['private'])->toBeTrue()
        ->and($package['dependencies'])->toHaveKeys([
            '@capacitor/core', '@capacitor/android', '@capacitor/app', '@capacitor/push-notifications',
            '@capacitor/splash-screen', '@capacitor/status-bar',
        ])
        ->and(file_exists(mobilePath('package-lock.json')))->toBeTrue();

    $rootPackage = (string) file_get_contents(base_path('package.json'));
    $viteConfig = implode('', array_map(
        fn (string $file): string => (string) file_get_contents($file),
        glob(base_path('vite.config.*')) ?: [],
    ));

    expect($rootPackage)->not->toContain('mobile/')->not->toContain('@capacitor/')
        ->and($viteConfig)->not->toContain('mobile/');
});

it('configures the Capacitor shell around the platform URL', function (): void {
    $config = (string) file_get_contents(mobilePath('capacitor.config.ts'));

    expect($config)
        ->toContain("'dz.univghardaia.asr'")
        ->toContain("webDir: 'www'")
        ->toContain("errorPath: 'offline.html'")
        ->toContain('process.env.ASR_SERVER_URL')
        ->toContain('ASRApp/${version} (push=')
        ->toContain("appName: 'المسؤولية الاجتماعية'");
});

it('declares the expected Android permissions, App Links and launch mode', function (): void {
    $manifest = (string) file_get_contents(mobilePath('android/app/src/main/AndroidManifest.xml'));

    expect($manifest)
        ->toContain('android.permission.INTERNET')
        ->toContain('android.permission.CAMERA')
        ->toContain('android.permission.POST_NOTIFICATIONS')
        ->toMatch('/android\.hardware\.camera"\s+android:required="false"/')
        ->toContain('android:autoVerify="true"')
        ->toContain('android:host="${asrHost}"')
        ->toContain('android:launchMode="singleTask"')
        ->not->toContain('READ_EXTERNAL_STORAGE')
        ->not->toContain('WRITE_EXTERNAL_STORAGE')
        ->not->toContain('usesCleartextTraffic');

    $gradle = (string) file_get_contents(mobilePath('android/app/build.gradle'));

    expect($gradle)
        ->toContain('ASR_KEYSTORE_PROPERTIES')
        ->toContain('if (asrKeystoreProperties.exists())')
        ->toContain('manifestPlaceholders = [asrHost: asrHost]')
        ->toContain("apply plugin: 'com.google.gms.google-services'")
        ->and((string) file_get_contents(mobilePath('android/variables.gradle')))->toContain('minSdkVersion = 26');
});

it('names the app in Arabic by default with French and English variants', function (): void {
    expect((string) file_get_contents(mobilePath('android/app/src/main/res/values/strings.xml')))
        ->toContain('<string name="app_name">المسؤولية الاجتماعية</string>');

    foreach (['fr', 'en'] as $locale) {
        expect((string) file_get_contents(mobilePath("android/app/src/main/res/values-{$locale}/strings.xml")))
            ->toContain('<string name="app_name">ASR</string>')
            ->toContain('name="download_started"');
    }
});

it('ships a self-contained offline screen in the three languages', function (): void {
    $offline = (string) file_get_contents(mobilePath('www/offline.html'));

    expect($offline)
        ->toContain('تعذّر الاتصال بالمنصة')
        ->toContain('إعادة المحاولة')
        ->toContain('Connexion impossible')
        ->toContain('Réessayer')
        ->toContain("Can't reach the platform")
        ->toContain('Try again')
        ->toContain('__ASR_SERVER_URL__')
        ->toContain('dir="rtl"')
        ->not->toMatch('#(?:https?:)?//[a-z0-9.-]+\.[a-z]{2,}#i');
});

it('ignores Firebase config and signing material', function (): void {
    $ignore = (string) file_get_contents(mobilePath('.gitignore'));

    expect($ignore)
        ->toContain('android/app/google-services.json')
        ->toContain('*.jks')
        ->toContain('*.keystore')
        ->toContain('keystore.properties')
        ->toContain('node_modules/')
        ->toContain('dist/');
});

it('keeps no keystore or Firebase credentials inside the repository', function (): void {
    $secrets = Finder::create()
        ->files()
        ->ignoreDotFiles(false)
        ->in(mobilePath())
        ->exclude(['node_modules', 'dist', 'android/.gradle', 'android/build', 'android/app/build'])
        ->name(['*.jks', '*.keystore', '*.p12', 'keystore.properties', 'asr-upload.properties', 'google-services.json']);

    expect(iterator_to_array($secrets, false))->toBeEmpty();
});

it('ships the generated launcher icon and splash sources', function (): void {
    foreach (['icon.png', 'icon-foreground.png', 'icon-background.png', 'splash.png', 'splash-dark.png'] as $file) {
        expect(file_exists(mobilePath("resources/{$file}")))->toBeTrue();
    }

    [$width, $height] = getimagesize(mobilePath('resources/icon.png')) ?: [0, 0];

    expect(file_exists(mobilePath('android/app/src/main/res/mipmap-xxxhdpi/ic_launcher_foreground.png')))->toBeTrue()
        ->and([$width, $height])->toBe([1024, 1024]);
});
