<?php

namespace App\Console\Commands;

use App\Enums\LegalPageKey;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Seo\OgImageRenderer;
use App\Support\PublicSite\Seo\PageSeoBuilder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Pre-renders the Open Graph image of every public page in the three locales (contract §5.4), so the first crawler of a
 * page never waits for a render. With `--default`, (re)generates the bundled fallback public/images/site/og-default.png
 * instead (no text, so it needs no Pango).
 */
#[Signature('asr:og-images {--default : Regenerate the bundled fallback image public/images/site/og-default.png}')]
#[Description('Render the Open Graph images of the public pages (or the bundled default image)')]
class GenerateOgImagesCommand extends Command
{
    public function handle(OgImageRenderer $renderer, PageSeoBuilder $seo): int
    {
        if ($this->option('default')) {
            $path = public_path(OgImageRenderer::FALLBACK_ASSET);

            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }

            if (! $renderer->renderDefault($path)) {
                $this->components->error('The default Open Graph image could not be generated.');

                return self::FAILURE;
            }

            $this->components->info('Generated '.OgImageRenderer::FALLBACK_ASSET.'.');

            return self::SUCCESS;
        }

        if (! $renderer->canRender()) {
            $this->components->warn('Open Graph images cannot be rendered here (Pango missing or Arabic glyphs unavailable): pages use the default image.');

            return self::SUCCESS;
        }

        $rendered = 0;
        $failed = 0;

        CurrentInstitution::instance()->runUnrestricted(function () use ($renderer, $seo, &$rendered, &$failed): void {
            foreach (Locale::cases() as $locale) {
                $siteName = $seo->siteName($locale);
                $titles = [];

                foreach (PublicPageKey::cases() as $key) {
                    $titles[$key->value] = $seo->titleFor($key, $locale);
                }

                foreach (LegalPageKey::cases() as $key) {
                    $titles[$key->value] = $seo->legalTitle($key, $locale);
                }

                foreach ($titles as $page => $title) {
                    $url = $renderer->cachedUrl($page, $locale, $title, $siteName) ?? $renderer->render($page, $locale, $title, $siteName);
                    $url === null ? $failed++ : $rendered++;
                }
            }
        });

        $this->components->info("Open Graph images ready: {$rendered}, failed: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
