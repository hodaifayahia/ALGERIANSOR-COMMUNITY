<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { useLocale } from '@/composables/useLocale';
import { cn } from '@/lib/utils';

/**
 * Language switcher (ع / FR / EN). Plain links to `/locale/{code}`: the server stores the choice and reloads the
 * page, so the root view gets the new `lang` and `dir`.
 */
const props = defineProps<{
    class?: string;
}>();

const { t } = useI18n();
const { locale, locales } = useLocale();
</script>

<template>
    <nav :aria-label="t('locale.label')" :class="cn('shrink-0', props.class)">
        <ul
            class="flex items-center gap-0.5 rounded-full border border-sand-200 bg-white/80 p-0.5 dark:border-ink-700 dark:bg-ink-900/80"
        >
            <li v-for="option in locales" :key="option.code">
                <a
                    :href="option.url"
                    :lang="option.code"
                    :hreflang="option.code"
                    :title="option.native_name"
                    :aria-current="option.code === locale ? 'true' : undefined"
                    class="inline-flex h-8 min-w-9 items-center justify-center rounded-full px-2 text-sm font-semibold text-ink-700 transition-colors hover:bg-sand-100 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary-600 aria-[current=true]:bg-primary-600 aria-[current=true]:text-white dark:text-sand-200 dark:hover:bg-ink-800 dark:aria-[current=true]:bg-primary-600"
                >
                    <span aria-hidden="true">{{ t(`locale.short.${option.code}`) }}</span>
                    <span class="sr-only">{{ option.native_name }}</span>
                </a>
            </li>
        </ul>
    </nav>
</template>
