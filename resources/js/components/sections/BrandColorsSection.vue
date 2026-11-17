<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import CopyButton from '@/components/pages/CopyButton.vue';
import type { BrandColorsData } from '@/components/pages/types';
import SectionShell from '@/components/site/SectionShell.vue';
import type { SectionComponentProps } from '@/types';

/**
 * `brand_colors` (/media-kit): the official colours with their hexadecimal and RGB codes, each copyable.
 */
const props = defineProps<SectionComponentProps<BrandColorsData>>();
const { t, te } = useI18n();

const colors = computed(() => props.section.data.colors);

function colorName(color: { token: string; name: string | null }): string {
    if (color.name) {
        return color.name;
    }

    const key = `pages.colors.tokens.${color.token}`;

    return te(key) ? t(key) : color.token;
}
</script>

<template>
    <SectionShell :section="section">
        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-5">
            <li
                v-for="color in colors"
                :key="color.token"
                class="flex flex-col overflow-hidden rounded-2xl border border-sand-200 dark:border-ink-700"
            >
                <span class="h-24" :style="{ backgroundColor: color.hex }" aria-hidden="true" />
                <div class="flex flex-col gap-2 p-4">
                    <span class="font-semibold text-ink-900 dark:text-sand-50">{{ colorName(color) }}</span>
                    <dl class="flex flex-col gap-0.5 text-sm" dir="ltr">
                        <div class="flex gap-1.5">
                            <dt class="text-ink-500 dark:text-ink-400">{{ t('pages.colors.hex') }}</dt>
                            <dd class="font-mono text-ink-800 dark:text-sand-100">{{ color.hex }}</dd>
                        </div>
                        <div class="flex gap-1.5">
                            <dt class="text-ink-500 dark:text-ink-400">{{ t('pages.colors.rgb') }}</dt>
                            <dd class="font-mono text-ink-800 dark:text-sand-100">{{ color.rgb }}</dd>
                        </div>
                    </dl>
                    <CopyButton
                        :text="color.hex"
                        :label="t('pages.colors.copy')"
                        :copied-label="t('pages.common.copied')"
                    />
                </div>
            </li>
        </ul>
    </SectionShell>
</template>
