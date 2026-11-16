<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useTheme } from '@/composables/useTheme';
import { cn } from '@/lib/utils';

/**
 * Cycles light → dark → system. The preference is shared with the Filament panels.
 */
const props = defineProps<{
    class?: string;
}>();

const { t } = useI18n();
const { preference, nextTheme, cycleTheme } = useTheme();

const icon = computed(() => ({ light: Sun, dark: Moon, system: Monitor })[preference.value]);

const label = computed(() =>
    t('theme.switch', {
        current: t(`theme.${preference.value}`),
        next: t(`theme.${nextTheme()}`),
    }),
);
</script>

<template>
    <button
        type="button"
        :aria-label="label"
        :title="label"
        :class="
            cn(
                'inline-flex size-9 shrink-0 items-center justify-center rounded-full border border-sand-200 bg-white/80 text-ink-700 transition-colors hover:bg-sand-100',
                'focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary-600',
                'dark:border-ink-700 dark:bg-ink-900/80 dark:text-sand-200 dark:hover:bg-ink-800',
                props.class,
            )
        "
        @click="cycleTheme"
    >
        <component :is="icon" class="size-4.5" aria-hidden="true" />
    </button>
</template>
