{{--
    "Coming next" cards of the partner dashboard (App\Filament\Partner\Pages\Dashboard::COMING_NEXT): platform features
    planned for partners, without dates or numbers (contract §7.7).
    Variables: $items (list of ['key', 'icon', 'color']).
--}}
<section aria-labelledby="asr-partner-coming-next" class="flex flex-col gap-4">
    <div class="flex flex-col gap-1">
        <h2 id="asr-partner-coming-next" class="text-base font-semibold text-gray-950 dark:text-white">
            {{ __('partners.dashboard.coming_next.heading') }}
        </h2>

        <p class="text-sm text-gray-600 dark:text-gray-400">
            {{ __('partners.dashboard.coming_next.description') }}
        </p>
    </div>

    <ul role="list" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($items as $item)
            <li>
                <x-asr.empty-state
                    :icon="$item['icon']"
                    :color="$item['color']"
                    :badge="__('partners.dashboard.coming_next.badge')"
                    :heading="__('partners.dashboard.coming_next.items.'.$item['key'].'.title')"
                    :description="__('partners.dashboard.coming_next.items.'.$item['key'].'.description')"
                />
            </li>
        @endforeach
    </ul>
</section>
