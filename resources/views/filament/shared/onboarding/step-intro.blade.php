{{-- Heading and short explanation at the top of an onboarding step. Data: $heading, $text. --}}
<div class="flex flex-col gap-1.5">
    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
        {{ $heading }}
    </h2>

    <p class="max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-300">
        {{ $text }}
    </p>
</div>
