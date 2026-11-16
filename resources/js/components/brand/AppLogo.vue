<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { cn } from '@/lib/utils';

/**
 * The ALGERIANSOR / ASR logo (public/images/brand, or the custom logos of GeneralSettings).
 * In dark mode the light logo sits on a light plate (its dark parts lack contrast on dark backgrounds), unless a
 * dedicated dark logo exists. If the image cannot load, the site's short name is shown instead.
 */
const props = withDefaults(
    defineProps<{
        size?: 'sm' | 'md' | 'lg';
        withName?: boolean;
        /** Always show the light plate (e.g. on a coloured panel). */
        plate?: boolean;
        class?: string;
    }>(),
    {
        size: 'md',
        withName: false,
        plate: false,
    },
);

const page = usePage();
const { t } = useI18n();
const failed = ref(false);

const logo = computed(() => page.props.branding.logo);
const name = computed(() => page.props.app.name);
const shortName = computed(() => page.props.app.short_name);

const heightClass = computed(() => ({ sm: 'h-8', md: 'h-10', lg: 'h-14' })[props.size]);
const alt = computed(() => t('brand.logo_alt', { name: name.value }));
</script>

<template>
    <span :class="cn('inline-flex items-center gap-3', props.class)">
        <span
            v-if="!failed"
            :class="
                cn(
                    'inline-flex shrink-0 items-center justify-center rounded-xl',
                    plate ? 'bg-white p-1.5 shadow-soft' : logo.dark ? '' : 'dark:bg-white dark:p-1 dark:shadow-soft',
                )
            "
        >
            <template v-if="logo.dark && !plate">
                <img :src="logo.src" :alt="alt" :class="cn(heightClass, 'w-auto dark:hidden')" @error="failed = true" />
                <img :src="logo.dark" alt="" :class="cn(heightClass, 'hidden w-auto dark:block')" aria-hidden="true" />
            </template>
            <picture v-else>
                <source v-if="logo.webp" :srcset="logo.webp" type="image/webp" />
                <img :src="logo.src" :alt="alt" :class="cn(heightClass, 'w-auto')" @error="failed = true" />
            </picture>
        </span>
        <span
            v-if="withName || failed"
            class="text-lg font-bold tracking-tight text-ink-900 dark:text-sand-50"
            :aria-hidden="!failed || undefined"
        >
            {{ shortName }}
        </span>
    </span>
</template>
