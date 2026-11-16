<script setup lang="ts">
import { Check, CircleAlert } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { cn } from '@/lib/utils';

export interface StepperStep {
    title: string;
    description?: string;
    invalid?: boolean;
}

/**
 * Progress of a multi-step form. Completed steps can be revisited; later steps unlock in order.
 * `current` is zero-based.
 */
const props = defineProps<{
    steps: StepperStep[];
    current: number;
    label: string;
    class?: string;
}>();

const emit = defineEmits<{
    select: [index: number];
}>();

const { t } = useI18n();

function stateOf(index: number): 'done' | 'current' | 'upcoming' {
    if (index < props.current) {
        return 'done';
    }

    return index === props.current ? 'current' : 'upcoming';
}
</script>

<template>
    <nav :aria-label="label" :class="cn('w-full', props.class)">
        <ol class="grid gap-2" :style="{ gridTemplateColumns: `repeat(${steps.length}, minmax(0, 1fr))` }">
            <li v-for="(step, index) in steps" :key="index" :aria-current="index === current ? 'step' : undefined">
                <button
                    type="button"
                    class="group flex w-full flex-col gap-2 rounded-lg text-start focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-600 disabled:cursor-default"
                    :disabled="index > current"
                    @click="emit('select', index)"
                >
                    <span
                        class="h-1.5 w-full rounded-full transition-colors"
                        :class="[
                            step.invalid
                                ? 'bg-red-600 dark:bg-red-400'
                                : index <= current
                                  ? 'bg-primary-600 dark:bg-primary-400'
                                  : 'bg-sand-200 dark:bg-ink-800',
                        ]"
                        aria-hidden="true"
                    />
                    <span class="flex items-center gap-2">
                        <span
                            class="flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                            :class="[
                                step.invalid
                                    ? 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200'
                                    : stateOf(index) === 'upcoming'
                                      ? 'bg-sand-100 text-ink-600 dark:bg-ink-800 dark:text-ink-300'
                                      : 'bg-primary-600 text-white',
                            ]"
                            aria-hidden="true"
                        >
                            <CircleAlert v-if="step.invalid" class="size-4" />
                            <Check v-else-if="stateOf(index) === 'done'" class="size-4" :stroke-width="3" />
                            <template v-else>{{ index + 1 }}</template>
                        </span>
                        <span
                            class="hidden text-sm font-semibold sm:block"
                            :class="
                                stateOf(index) === 'upcoming'
                                    ? 'text-ink-600 dark:text-ink-300'
                                    : 'text-ink-900 dark:text-sand-50'
                            "
                        >
                            {{ step.title }}
                        </span>
                        <span class="sr-only sm:hidden">{{ step.title }}</span>
                        <span class="sr-only">
                            ({{
                                step.invalid
                                    ? t('auth.register.step_errors')
                                    : stateOf(index) === 'done'
                                      ? t('auth.register.step_done')
                                      : stateOf(index) === 'current'
                                        ? t('auth.register.step_current')
                                        : t('auth.register.step_status', { current: index + 1, total: steps.length })
                            }})
                        </span>
                    </span>
                </button>
            </li>
        </ol>
    </nav>
</template>
