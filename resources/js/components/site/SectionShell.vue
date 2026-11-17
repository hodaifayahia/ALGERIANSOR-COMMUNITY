<script setup lang="ts">
import { FlaskConical } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { vReveal } from '@/composables/useMotion';
import { cn } from '@/lib/utils';
import type { LocaleCode, PublicSection } from '@/types';

/**
 * Root of every section component (contract §10.2, §10.3): `<section>` with its anchor, labelled by its heading;
 * eyebrow, heading (`h2`, or `h1` for the page hero) and intro; the demo badge and notice when the content comes
 * from the showcase datasets; uniform spacing and four background tones.
 *
 * Texts that fell back to another locale carry `lang` and `dir` (WCAG 3.1.2). The header fades in on scroll when
 * motion is allowed (`v-reveal`, never hidden without JavaScript).
 */
const props = withDefaults(
    defineProps<{
        section: PublicSection<unknown>;
        tone?: 'plain' | 'sand' | 'primary' | 'ink';
        width?: 'narrow' | 'default' | 'wide';
        centered?: boolean;
        headingLevel?: 1 | 2;
    }>(),
    {
        tone: 'plain',
        width: 'default',
        centered: false,
        headingLevel: 2,
    },
);

defineSlots<{
    default?(): unknown;
    actions?(): unknown;
}>();

const { t } = useI18n();

const headingId = computed(() => `${props.section.anchor ?? props.section.id}-heading`);
const isShowcase = computed(() => props.section.source === 'showcase');
const isDark = computed(() => props.tone === 'primary' || props.tone === 'ink');

function direction(lang: LocaleCode | undefined): 'rtl' | 'ltr' | undefined {
    if (lang === undefined) {
        return undefined;
    }

    return lang === 'ar' ? 'rtl' : 'ltr';
}

const toneClass = computed(
    () =>
        ({
            plain: 'text-ink-900 dark:text-sand-50',
            sand: 'bg-sand-100 text-ink-900 dark:bg-ink-900 dark:text-sand-50',
            primary: 'bg-primary-800 bg-zellige-inverse text-white dark:bg-primary-950',
            ink: 'bg-ink-900 text-sand-50 dark:bg-ink-800',
        })[props.tone],
);

const widthClass = computed(
    () => ({ narrow: 'max-w-3xl', default: 'max-w-7xl', wide: 'max-w-screen-2xl' })[props.width],
);

const eyebrowClass = computed(() => (isDark.value ? 'text-primary-100' : 'text-primary-700 dark:text-primary-300'));
const introClass = computed(() => (isDark.value ? 'text-white/85' : 'text-ink-600 dark:text-ink-300'));
const badgeClass = computed(() =>
    isDark.value
        ? 'border-white/30 bg-white/10 text-white'
        : 'border-accent-300 bg-accent-50 text-accent-900 dark:border-accent-700 dark:bg-accent-950 dark:text-accent-100',
);
</script>

<template>
    <section
        :id="section.anchor ?? undefined"
        :aria-labelledby="section.heading ? headingId : undefined"
        :data-tone="tone"
        :data-source="section.source"
        :class="cn('py-14 sm:py-20', toneClass)"
    >
        <div :class="cn('mx-auto px-4 sm:px-6 lg:px-8', widthClass)">
            <div
                v-if="section.eyebrow || section.heading || section.intro || isShowcase"
                v-reveal
                :class="cn('mb-8 flex flex-col gap-3 sm:mb-10', centered ? 'items-center text-center' : 'items-start')"
            >
                <p v-if="section.eyebrow" :class="cn('text-sm font-semibold', eyebrowClass)">
                    {{ section.eyebrow }}
                </p>
                <component
                    :is="headingLevel === 1 ? 'h1' : 'h2'"
                    v-if="section.heading"
                    :id="headingId"
                    :lang="section.heading_lang"
                    :dir="direction(section.heading_lang)"
                    :class="
                        cn(
                            'max-w-4xl font-bold',
                            headingLevel === 1
                                ? 'text-3xl sm:text-4xl lg:text-5xl'
                                : 'text-2xl sm:text-3xl lg:text-4xl',
                        )
                    "
                >
                    {{ section.heading }}
                </component>
                <p
                    v-if="section.intro"
                    :lang="section.intro_lang"
                    :dir="direction(section.intro_lang)"
                    :class="cn('max-w-3xl text-base sm:text-lg', introClass)"
                >
                    {{ section.intro }}
                </p>
                <div
                    v-if="isShowcase"
                    :class="cn('flex max-w-3xl flex-col gap-1.5', centered ? 'items-center' : 'items-start')"
                >
                    <span
                        :class="
                            cn(
                                'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold',
                                badgeClass,
                            )
                        "
                    >
                        <FlaskConical class="size-3.5" aria-hidden="true" />
                        {{ t('ui.demo_badge') }}
                    </span>
                    <p :class="cn('text-sm', introClass)">{{ t('ui.demo_notice') }}</p>
                </div>
            </div>
            <slot />
            <div v-if="$slots.actions" :class="cn('mt-8 flex flex-wrap gap-3', centered ? 'justify-center' : '')">
                <slot name="actions" />
            </div>
        </div>
    </section>
</template>
