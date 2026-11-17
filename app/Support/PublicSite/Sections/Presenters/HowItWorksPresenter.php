<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\SafeUrl;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * "How it works" (contract §3.2 `how_it_works`): numbered steps and, when `options.show_video` is on, the explainer
 * video of the company profile (`explainer_video_url`). The video is rendered only through `VideoFacade` (click to
 * load, P3-G) from a URL rebuilt from its YouTube id, so no other host can be injected.
 */
final class HowItWorksPresenter implements SectionPresenter
{
    /**
     * @return SectionPayload|null `data`: array{steps: list<array{key: string, icon: string, title: string, text: string|null, text_lang?: string}>, video: array{heading: string|null, url: string, poster: array<string, mixed>}|null, video_pending: bool}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $steps = [];

        foreach ((array) $section->contentValue('steps', []) as $index => $step) {
            if (! is_array($step)) {
                continue;
            }

            $title = $context->text($step['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $text = $context->localized($step['text'] ?? null);
            $built = [
                'key' => is_string($step['key'] ?? null) && $step['key'] !== '' ? $step['key'] : 'step_'.($index + 1),
                'icon' => is_string($step['icon'] ?? null) && $step['icon'] !== '' ? $step['icon'] : 'circle-help',
                'title' => $title,
                'text' => $text['text'] ?? null,
            ];

            if (($text['lang'] ?? null) !== null) {
                $built['text_lang'] = $text['lang'];
            }

            $steps[] = $built;
        }

        if ($steps === []) {
            return null;
        }

        $showVideo = (bool) $section->option('show_video', false);
        $video = $showVideo ? $this->video($section, $context) : null;

        return SectionPayload::static([
            'steps' => $steps,
            'video' => $video,
            'video_pending' => $showVideo && $video === null,
        ]);
    }

    /**
     * @return array{heading: string|null, url: string, poster: array<string, mixed>}|null
     */
    private function video(PageSection $section, SectionContext $context): ?array
    {
        $url = CompanyProfile::value('explainer_video_url');
        $id = SafeUrl::youtubeId(is_string($url) ? $url : null);

        if ($id === null) {
            return null;
        }

        return [
            'heading' => $context->text($section->contentValue('video_heading')),
            'url' => 'https://www.youtube.com/watch?v='.$id,
            'poster' => $context->image('how_it_works.video_poster'),
        ];
    }
}
