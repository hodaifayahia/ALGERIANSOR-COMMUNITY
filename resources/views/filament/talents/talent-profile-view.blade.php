{{--
    App\Filament\Shared\Pages\Talents\TalentProfileView (Phase 8 contract §8.1, ADR P8-B). Owner: p8-talents.
    One profile: identity, headline, categories, skills, bio, links and portfolio files (authorised route).
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $profile = $this->getProfile();
    $owner = $profile->user;
    $faculty = $owner?->profile?->faculty?->name;
    $institution = $profile->institution?->name;
    $files = $this->portfolioFiles();
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6" data-talent="{{ $profile->uuid }}">
        <x-asr.card>
            <div class="flex flex-col gap-4">
                <div class="flex items-center gap-4">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-primary-50 text-xl font-bold text-primary-700 dark:bg-primary-400/10 dark:text-primary-300" aria-hidden="true">{{ $owner?->initials }}</span>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <h2 class="text-xl font-bold text-gray-950 dark:text-white">{{ $owner?->display_name }}</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ collect([$faculty, $institution])->filter()->implode(' · ') }}</p>
                    </div>
                </div>

                @if (filled($profile->headline))
                    <p class="text-base font-semibold text-primary-700 dark:text-primary-300">{{ $profile->headline }}</p>
                @endif

                <div class="flex flex-wrap gap-1.5">
                    @if ($profile->is_open_to_opportunities)
                        <x-filament::badge color="success" :icon="Heroicon::OutlinedBriefcase">{{ __('talents.directory.open') }}</x-filament::badge>
                    @endif
                    @if ($profile->isHidden())
                        <x-filament::badge color="danger" :icon="Heroicon::OutlinedEyeSlash">{{ __('talents.directory.hidden') }}</x-filament::badge>
                    @endif
                    @foreach ($profile->categoryCases() as $category)
                        <x-filament::badge color="gray" :icon="$category->getIcon()">{{ $category->getLabel() }}</x-filament::badge>
                    @endforeach
                </div>

                @if (filled($profile->bio))
                    <p class="whitespace-pre-line text-sm leading-relaxed text-gray-700 dark:text-gray-300">{{ $profile->bio }}</p>
                @endif
            </div>
        </x-asr.card>

        @if (! empty($profile->skills))
            <x-asr.card :heading="__('talents.view.skills')" :icon="Heroicon::OutlinedSparkles">
                <ul role="list" class="flex flex-wrap gap-2">
                    @foreach ($profile->skills as $skill)
                        <li class="rounded-md px-2 py-1 text-sm text-gray-700 ring-1 ring-gray-950/10 dark:text-gray-200 dark:ring-white/15">{{ $skill }}</li>
                    @endforeach
                </ul>
            </x-asr.card>
        @endif

        @if (! empty($profile->links) || $files !== [])
            <x-asr.card :heading="__('talents.view.portfolio')" :icon="Heroicon::OutlinedBriefcase">
                <ul role="list" class="flex flex-col gap-2">
                    @foreach ($profile->links ?? [] as $link)
                        <li class="flex items-center gap-2 text-sm">
                            <x-filament::icon :icon="Heroicon::OutlinedLink" class="size-4 shrink-0 text-gray-400" />
                            <a href="{{ $link['url'] }}" target="_blank" rel="noopener nofollow ugc" class="text-primary-600 hover:underline dark:text-primary-400">{{ $link['label'] }}</a>
                        </li>
                    @endforeach
                    @foreach ($files as $file)
                        <li class="flex items-center gap-2 text-sm">
                            <x-filament::icon :icon="Heroicon::OutlinedPaperClip" class="size-4 shrink-0 text-gray-400" />
                            <a href="{{ $file['url'] }}" target="_blank" rel="noopener" class="text-primary-600 hover:underline dark:text-primary-400" data-portfolio-file>{{ $file['name'] }}</a>
                            <span class="text-xs text-gray-500 dark:text-gray-400">({{ $file['size'] }})</span>
                        </li>
                    @endforeach
                </ul>
            </x-asr.card>
        @endif
    </div>
</x-filament-panels::page>
