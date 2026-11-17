{{--
    Hits of the search page (Phase 9 contract §8.1). @var list<\App\Support\Search\SearchHit> $hits
--}}
<ul class="divide-y divide-gray-100 dark:divide-white/10">
    @foreach ($hits as $hit)
        <li class="py-3 first:pt-0 last:pb-0">
            <a href="{{ $hit->url }}" class="group flex min-w-0 flex-col gap-1" data-search-hit="{{ $hit->type->value }}">
                <span class="break-words text-sm font-semibold text-gray-950 group-hover:text-primary-600 dark:text-white dark:group-hover:text-primary-400" @if ($hit->titleLang) lang="{{ $hit->titleLang }}" dir="auto" @endif>{{ $hit->title }}</span>
                @if ($hit->excerpt)
                    <span class="line-clamp-2 break-words text-sm text-gray-600 dark:text-gray-400">{{ $hit->excerpt }}</span>
                @endif
                @if ($hit->date)
                    <time datetime="{{ $hit->date->toIso8601String() }}" class="text-xs text-gray-500 dark:text-gray-400">{{ $hit->date->translatedFormat('j F Y') }}</time>
                @endif
            </a>
        </li>
    @endforeach
</ul>
